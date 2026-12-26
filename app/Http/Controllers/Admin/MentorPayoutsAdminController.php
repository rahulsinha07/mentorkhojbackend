<?php

namespace App\Http\Controllers\Admin;

use App\CentralLogics\Helpers;
use App\CentralLogics\SessionCreditLogic;
use App\CentralLogics\WhatsAppWebLink;
use App\Http\Controllers\Controller;
use App\Model\Invoice\InvoiceSetting;
use App\Model\Mentor\MentorBooking;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * One place to see, per mentor (and per mentor+mentee combination), every
 * completed session whose mentor payout hasn't been settled yet — instead
 * of opening each session pack individually to find them. Reuses the same
 * MentorBooking.mentor_payout_status flow already wired up on the Session
 * Packs page (SessionCreditLogic::toggleMentorPayout), just aggregated and
 * with a bulk "mark paid" per combination instead of one session at a time.
 */
class MentorPayoutsAdminController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('search', ''));
        $gstRate = (float) (InvoiceSetting::instance()->default_tax_rate ?? 18);

        $pendingQuery = MentorBooking::query()
            ->where('status', 'completed')
            ->where('mentor_payout_status', 'pending')
            ->where('mentor_net', '>', 0)
            ->with(['mentor.user', 'mentee', 'service']);

        if ($search !== '') {
            $pendingQuery->where(function ($q) use ($search) {
                $q->whereHas('mentor', fn ($m) => $m->where('display_name', 'like', "%{$search}%"))
                    ->orWhereHas('mentee', function ($u) use ($search) {
                        $u->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $pendingBookings = $pendingQuery->orderByDesc('completed_at')->get();

        $rowOf = static function (MentorBooking $booking) use ($gstRate): array {
            $amount = (float) $booking->amount;
            // Direct bookings carry a real tax_amount from checkout; session-pack
            // bookings don't store GST per session (see MentorEarningsAdminController),
            // so estimate it at the same admin-configured rate for display here.
            $tax = (float) $booking->tax_amount > 0
                ? (float) $booking->tax_amount
                : round($amount * $gstRate / 100, 2);

            return [
                'amount' => $amount,
                'tax' => $tax,
                'platform_fee' => (float) $booking->platform_fee,
                'mentor_net' => (float) $booking->mentor_net,
                'student_paid' => round($amount + $tax, 2),
            ];
        };

        $mentors = [];
        foreach ($pendingBookings as $booking) {
            if (!$booking->mentor) {
                continue;
            }

            $mentorId = $booking->mentor_id;
            if (!isset($mentors[$mentorId])) {
                $mentors[$mentorId] = [
                    'mentor' => $booking->mentor,
                    'combos' => [],
                    'count' => 0,
                    'student_paid' => 0.0,
                    'tax' => 0.0,
                    'platform_fee' => 0.0,
                    'mentor_net' => 0.0,
                ];
            }

            $menteeId = $booking->mentee_user_id;
            if (!isset($mentors[$mentorId]['combos'][$menteeId])) {
                $mentors[$mentorId]['combos'][$menteeId] = [
                    'mentee' => $booking->mentee,
                    'bookings' => [],
                    'count' => 0,
                    'student_paid' => 0.0,
                    'tax' => 0.0,
                    'platform_fee' => 0.0,
                    'mentor_net' => 0.0,
                ];
            }

            $row = $rowOf($booking);

            $mentors[$mentorId]['combos'][$menteeId]['bookings'][] = ['booking' => $booking] + $row;
            $mentors[$mentorId]['combos'][$menteeId]['count']++;
            $mentors[$mentorId]['combos'][$menteeId]['student_paid'] += $row['student_paid'];
            $mentors[$mentorId]['combos'][$menteeId]['tax'] += $row['tax'];
            $mentors[$mentorId]['combos'][$menteeId]['platform_fee'] += $row['platform_fee'];
            $mentors[$mentorId]['combos'][$menteeId]['mentor_net'] += $row['mentor_net'];

            $mentors[$mentorId]['count']++;
            $mentors[$mentorId]['student_paid'] += $row['student_paid'];
            $mentors[$mentorId]['tax'] += $row['tax'];
            $mentors[$mentorId]['platform_fee'] += $row['platform_fee'];
            $mentors[$mentorId]['mentor_net'] += $row['mentor_net'];
        }

        // Biggest amount owed first -- that's the one the admin most needs to see.
        uasort($mentors, fn ($a, $b) => $b['mentor_net'] <=> $a['mentor_net']);
        foreach ($mentors as &$mentorRow) {
            uasort($mentorRow['combos'], fn ($a, $b) => $b['mentor_net'] <=> $a['mentor_net']);
        }
        unset($mentorRow);

        $grandTotal = [
            'count' => array_sum(array_column($mentors, 'count')),
            'student_paid' => round(array_sum(array_column($mentors, 'student_paid')), 2),
            'tax' => round(array_sum(array_column($mentors, 'tax')), 2),
            'platform_fee' => round(array_sum(array_column($mentors, 'platform_fee')), 2),
            'mentor_net' => round(array_sum(array_column($mentors, 'mentor_net')), 2),
        ];
        $mentorsPendingCount = count($mentors);

        // Separate, supporting list: sessions already past their scheduled time
        // but never marked complete -- these never make the list above even
        // though the mentor may already have been paid outside the app.
        $needsCompletion = MentorBooking::query()
            ->whereIn('status', ['confirmed', 'requested', 'reschedule_requested'])
            ->where(function ($q) {
                $q->where('scheduled_at', '<=', now())
                    ->orWhere(function ($q2) {
                        $q2->whereNull('scheduled_at')->whereDate('preferred_date', '<=', now()->toDateString());
                    });
            })
            ->with(['mentor', 'mentee', 'service'])
            ->orderBy('scheduled_at')
            ->limit(200)
            ->get();

        return view('admin-views.mentor-payouts.index', compact(
            'mentors', 'grandTotal', 'mentorsPendingCount', 'needsCompletion', 'search', 'gstRate'
        ));
    }

    public function markPaid(Request $request): RedirectResponse
    {
        $ids = collect(explode(',', (string) $request->input('booking_ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            Toastr::error('Nothing selected');

            return back();
        }

        $reference = trim((string) $request->input('reference', ''));
        $method = trim((string) $request->input('method', '')) ?: 'upi';
        $adminId = auth('admin')->id();

        $count = 0;
        DB::transaction(function () use ($ids, $reference, $method, $adminId, &$count) {
            $bookings = MentorBooking::whereIn('id', $ids)
                ->where('status', 'completed')
                ->where('mentor_payout_status', 'pending')
                ->lockForUpdate()
                ->get();

            foreach ($bookings as $booking) {
                SessionCreditLogic::toggleMentorPayout($booking, $adminId, $reference ?: null, $method);
                $count++;
            }
        });

        if ($count > 0) {
            Toastr::success($count === 1
                ? '1 session marked paid'
                : "{$count} sessions marked paid");
        } else {
            Toastr::info('Nothing to update — already paid or no longer completed');
        }

        return back();
    }

    /**
     * Send the mentor a WhatsApp breakdown of exactly which still-unpaid
     * sessions with this mentee the payout covers — date, pack progress
     * (e.g. "Session 2/4"), and the amount owed for each, so the mentor can
     * match it against what actually lands in their account. No GST or
     * platform-fee figures here; only what the mentor is being paid.
     */
    public function whatsapp(Request $request): RedirectResponse
    {
        $mentorId = (int) $request->query('mentor_id');
        $menteeId = (int) $request->query('mentee_id');

        $bookings = MentorBooking::query()
            ->where('status', 'completed')
            ->where('mentor_payout_status', 'pending')
            ->where('mentor_net', '>', 0)
            ->where('mentor_id', $mentorId)
            ->where('mentee_user_id', $menteeId)
            ->with(['mentor.user', 'mentee'])
            ->orderBy('completed_at')
            ->get();

        if ($bookings->isEmpty()) {
            Toastr::error('No pending payout sessions found for this mentor/mentee — it may already be marked paid.');

            return back();
        }

        $mentor = $bookings->first()->mentor;
        $mentee = $bookings->first()->mentee;
        $phone = $mentor?->user?->phone;

        if (!$phone) {
            Toastr::error('No phone number on file for this mentor.');

            return back();
        }

        $mentorName = $mentor->display_name ?: ($mentor->user->displayName() ?? 'there');
        $menteeName = $mentee ? trim(($mentee->f_name ?? '').' '.($mentee->l_name ?? '')) : '';
        $menteeName = $menteeName ?: ('Student #'.$menteeId);

        $sessionLines = [];
        $total = 0.0;
        foreach ($bookings as $booking) {
            $date = $booking->completed_at ? $booking->completed_at->format('d M Y') : '—';
            $progress = $booking->session_number
                ? ' (Session '.$booking->session_number.($booking->total_sessions ? '/'.$booking->total_sessions : '').')'
                : '';
            $net = (float) $booking->mentor_net;
            $sessionLines[] = '• '.$date.$progress.' — '.Helpers::set_symbol($net);
            $total += $net;
        }

        $url = WhatsAppWebLink::url(
            (string) $phone,
            WhatsAppWebLink::mentorPayoutNotice($mentorName, $menteeName, $sessionLines, Helpers::set_symbol($total))
        );

        if (!$url) {
            Toastr::error("Could not build a WhatsApp link — check the mentor's phone number.");

            return back();
        }

        return redirect()->away($url);
    }
}
