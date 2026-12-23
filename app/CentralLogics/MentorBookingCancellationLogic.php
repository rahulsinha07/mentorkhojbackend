<?php

namespace App\CentralLogics;

use App\Model\Mentor\Mentor;
use App\Model\Mentor\MentorBooking;
use App\Model\Mentor\MentorBookingCancellation;
use App\Model\Mentor\MentorEarning;
use Illuminate\Support\Facades\DB;

class MentorBookingCancellationLogic
{
    /**
     * Admin-facing cancellation flow: cancel the session first (money/
     * reassignment stays unresolved), then resolve it here as a second step.
     */
    public static function cancelAsAdmin(MentorBooking $booking, string $reason): MentorBooking
    {
        // forceHardCancel: an admin cancel always terminates the booking,
        // even for an untouched pack slot (never silently reopened as a free
        // reschedule) — admin is about to decide refund vs. reassign.
        // silent: no email/notification to the mentor or mentee — admin
        // handles cancellations off-system for now.
        return MentorSessionLifecycleLogic::cancelSession($booking, null, $reason, forceHardCancel: true, silent: true);
    }

    public static function pendingCancellations()
    {
        return MentorBookingCancellation::whereNull('resolved_at')->with('booking');
    }

    /**
     * Reverses whatever MentorEarning row the cancelled booking already has
     * (it may have none — a session-pack booking that was never completed
     * never got one via SessionCreditLogic::consumeOnComplete) and credits
     * the amount back to the student's wallet.
     */
    public static function resolveAsRefund(MentorBookingCancellation $cancellation, ?int $adminId): MentorBookingCancellation
    {
        if ($cancellation->isResolved()) {
            throw new \RuntimeException('This cancellation has already been resolved.');
        }

        return DB::transaction(function () use ($cancellation, $adminId) {
            $cancellation = MentorBookingCancellation::query()->whereKey($cancellation->id)->lockForUpdate()->firstOrFail();
            if ($cancellation->isResolved()) {
                throw new \RuntimeException('This cancellation has already been resolved.');
            }

            $booking = MentorBooking::query()->whereKey($cancellation->mentor_booking_id)->lockForUpdate()->firstOrFail();
            $reversedNet = self::reverseEarning($booking);

            // Refund what the student actually paid, tax included — not
            // just the mentor's pre-tax price.
            $refundAmount = round((float) $booking->amount + (float) $booking->tax_amount, 2);
            $walletTransactionId = null;
            if ($booking->mentee_user_id && $refundAmount > 0) {
                $result = CustomerLogic::create_wallet_transaction(
                    $booking->mentee_user_id,
                    $refundAmount,
                    'refund',
                    'mentor_booking_cancellation:'.$cancellation->id
                );
                $walletTransactionId = ($result instanceof \App\Model\WalletTransaction) ? $result->id : null;
            }

            $cancellation->resolved_as = 'refund';
            $cancellation->resolved_by_admin_id = $adminId;
            $cancellation->refund_wallet_transaction_id = $walletTransactionId;
            $cancellation->reversed_mentor_net = $reversedNet;
            $cancellation->resolution_note = $walletTransactionId
                ? null
                : 'Wallet is disabled or the student has no wallet account — refund the student manually.';
            $cancellation->resolved_at = now();
            $cancellation->save();

            // No email/notification to the student about the cancellation or
            // its amount — admin handles that communication manually for now.

            return $cancellation->fresh('booking');
        });
    }

    /**
     * Moves the cancelled booking's paid amount to a different mentor: a
     * fresh single-session credit/booking is granted to the new mentor
     * (reusing SessionCreditLogic::grant, the same mechanism admin already
     * uses to manually add a paid session), and the old mentor's earning
     * for this booking is reversed so nothing is double counted.
     */
    public static function resolveAsReassign(
        MentorBookingCancellation $cancellation,
        int $newMentorId,
        ?int $adminId,
        ?float $feePercentOverride = null
    ): MentorBookingCancellation {
        if ($cancellation->isResolved()) {
            throw new \RuntimeException('This cancellation has already been resolved.');
        }

        return DB::transaction(function () use ($cancellation, $newMentorId, $adminId, $feePercentOverride) {
            $cancellation = MentorBookingCancellation::query()->whereKey($cancellation->id)->lockForUpdate()->firstOrFail();
            if ($cancellation->isResolved()) {
                throw new \RuntimeException('This cancellation has already been resolved.');
            }

            $booking = MentorBooking::query()->whereKey($cancellation->mentor_booking_id)->lockForUpdate()->firstOrFail();
            $booking->loadMissing('mentee');
            $mentee = $booking->mentee;
            if (!$mentee) {
                throw new \RuntimeException('This booking has no student on record to reassign.');
            }

            // The same mentor is a valid target: that's how admin corrects a
            // wrong platform fee % on a booking without actually moving it
            // to someone else.
            $newMentor = Mentor::query()->findOrFail($newMentorId);

            $amount = (float) $booking->amount;
            if ($amount <= 0) {
                throw new \RuntimeException('This booking has no paid amount to reassign.');
            }

            $reversedNet = self::reverseEarning($booking);

            // forceFeePercent: admin is explicitly setting the fee % right
            // now in the resolve modal — it must take effect even if this
            // mentee+mentor already has an existing pack (e.g. a prior
            // reassignment attempt with the wrong %), unlike a routine
            // "Add Sessions" top-up, which must never silently change an
            // already-funded pack's rate.
            $credit = SessionCreditLogic::grant(
                $mentee,
                $newMentor,
                1,
                $amount,
                $adminId,
                'Reassigned from cancelled booking #'.$booking->id,
                $feePercentOverride,
                'paid',
                forceFeePercent: $feePercentOverride !== null,
                silent: true
            );
            $credit = $credit->fresh(['mentor', 'mentee', 'bookings']);
            $newBooking = $credit->bookings->sortByDesc('id')->first();
            if (!$newBooking) {
                throw new \RuntimeException('Failed to create the reassigned session for the new mentor.');
            }

            // The money was already collected — credit the new mentor's
            // earning immediately rather than waiting for session
            // completion (consumeOnComplete), consistent with how a direct
            // booking's earning is credited at payment time.
            if (!$newBooking->earnings()->exists()) {
                MentorEarningsLogic::creditBooking($newBooking);
            }

            $cancellation->resolved_as = 'reassign';
            $cancellation->resolved_by_admin_id = $adminId;
            $cancellation->reassigned_to_booking_id = $newBooking->id;
            $cancellation->reversed_mentor_net = $reversedNet;
            $cancellation->resolved_at = now();
            $cancellation->save();

            // No email/notification to the student about the reassignment —
            // admin handles that communication manually for now.

            return $cancellation->fresh('booking', 'reassignedToBooking');
        });
    }

    /**
     * Reverses whatever MentorEarning row the booking has (if any) by
     * posting a matching negative 'cancellation' row rather than deleting
     * it outright, so the reversal stays auditable and shows up as its own
     * line in earnings reporting (see MentorEarningsLogic::summary()).
     */
    private static function reverseEarning(MentorBooking $booking): float
    {
        $existing = MentorEarning::query()
            ->where('mentor_booking_id', $booking->id)
            ->where('type', 'booking')
            ->lockForUpdate()
            ->first();

        if (!$existing) {
            return 0.0;
        }

        MentorEarning::create([
            'mentor_id' => $existing->mentor_id,
            'mentor_booking_id' => $booking->id,
            'type' => 'cancellation',
            'gross' => -1 * (float) $existing->gross,
            'fee' => -1 * (float) $existing->fee,
            'net' => -1 * (float) $existing->net,
            'status' => 'completed',
        ]);

        return (float) $existing->net;
    }
}
