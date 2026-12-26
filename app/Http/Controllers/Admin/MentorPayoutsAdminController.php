<?php

namespace App\Http\Controllers\Admin;

use App\CentralLogics\Helpers;
use App\CentralLogics\MentorPayoutStatementPdfLogic;
use App\CentralLogics\MentorPayoutWhatsAppLogic;
use App\CentralLogics\SessionCreditLogic;
use App\CentralLogics\WhatsAppWebLink;
use App\Http\Controllers\Controller;
use App\Model\Admin;
use App\Model\Invoice\InvoiceSetting;
use App\Model\Mentor\Mentor;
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

    /**
     * One consolidated WhatsApp message covering every mentee this mentor
     * has a pending payout for, instead of one message per mentee — the
     * full "what's owed across the board" picture in a single send.
     */
    public function whatsappAll(Request $request): RedirectResponse
    {
        $mentorId = (int) $request->query('mentor_id');

        $bookings = MentorBooking::query()
            ->where('status', 'completed')
            ->where('mentor_payout_status', 'pending')
            ->where('mentor_net', '>', 0)
            ->where('mentor_id', $mentorId)
            ->with(['mentor.user', 'mentee'])
            ->orderBy('mentee_user_id')
            ->orderBy('completed_at')
            ->get();

        if ($bookings->isEmpty()) {
            Toastr::error('No pending payout sessions found for this mentor — it may already be fully paid.');

            return back();
        }

        $mentor = $bookings->first()->mentor;
        $phone = $mentor?->user?->phone;

        if (!$phone) {
            Toastr::error('No phone number on file for this mentor.');

            return back();
        }

        $mentorName = $mentor->display_name ?: ($mentor->user->displayName() ?? 'there');

        $byMentee = $bookings->groupBy('mentee_user_id');
        $menteeGroups = [];
        $grandTotal = 0.0;

        foreach ($byMentee as $menteeId => $menteeBookings) {
            $mentee = $menteeBookings->first()->mentee;
            $menteeName = $mentee ? trim(($mentee->f_name ?? '').' '.($mentee->l_name ?? '')) : '';
            $menteeName = $menteeName ?: ('Student #'.$menteeId);

            $sessionLines = [];
            $subtotal = 0.0;
            foreach ($menteeBookings as $booking) {
                $date = $booking->completed_at ? $booking->completed_at->format('d M Y') : '—';
                $progress = $booking->session_number
                    ? ' (Session '.$booking->session_number.($booking->total_sessions ? '/'.$booking->total_sessions : '').')'
                    : '';
                $net = (float) $booking->mentor_net;
                $sessionLines[] = '• '.$date.$progress.' — '.Helpers::set_symbol($net);
                $subtotal += $net;
            }

            $menteeGroups[] = [
                'menteeName' => $menteeName,
                'sessionLines' => $sessionLines,
                'subtotal' => Helpers::set_symbol($subtotal),
            ];
            $grandTotal += $subtotal;
        }

        $url = WhatsAppWebLink::url(
            (string) $phone,
            WhatsAppWebLink::mentorPayoutNoticeAll($mentorName, $menteeGroups, Helpers::set_symbol($grandTotal))
        );

        if (!$url) {
            Toastr::error("Could not build a WhatsApp link — check the mentor's phone number.");

            return back();
        }

        return redirect()->away($url);
    }

    /**
     * End-to-end payout ledger for one mentor: lifetime earnings, a monthly
     * earned-vs-paid-out trend, and every completed session that counts
     * toward their earnings — paid or still pending — each with its own
     * date, pack progress, and (once paid) exact payment date/time, method,
     * reference and which admin marked it, so a "mentor says they weren't
     * paid" dispute can be checked against a precise, timestamped record
     * instead of just the pending-payouts list.
     */
    public function history(int $mentorId): View
    {
        return view('admin-views.mentor-payouts.history', $this->buildHistoryData($mentorId));
    }

    /**
     * Downloadable MentorKhoj-branded payout statement for one mentor —
     * same ledger as the history page, as a PDF the admin can hand the
     * mentor directly so "what we paid" and "what they received" can be
     * checked against one document end to end.
     */
    public function historyPdf(int $mentorId)
    {
        $mentor = Mentor::with('user')->findOrFail($mentorId);

        return MentorPayoutStatementPdfLogic::download($mentor, $this->buildHistoryData($mentorId));
    }

    /**
     * Opens WhatsApp (Web or the app) with the statement PDF link and a
     * summary pre-filled to this mentor's number — the admin reviews it and
     * clicks send themselves, same manual-click pattern as the other
     * payout WhatsApp buttons. No automated API send.
     */
    public function historyWhatsApp(int $mentorId): RedirectResponse
    {
        $mentor = Mentor::with('user')->findOrFail($mentorId);
        $phone = $mentor->user?->phone;

        if (!$phone) {
            Toastr::error('No phone number on file for this mentor.');

            return back();
        }

        $data = $this->buildHistoryData($mentorId);
        $webUrl = MentorPayoutWhatsAppLogic::webUrl($mentor, $data, $phone);

        if (!$webUrl) {
            Toastr::error('Could not open WhatsApp.');

            return back();
        }

        return redirect()->away($webUrl);
    }

    /** @return array<string, mixed> */
    private function buildHistoryData(int $mentorId): array
    {
        $mentor = Mentor::with('user')->findOrFail($mentorId);

        $bookings = MentorBooking::query()
            ->where('mentor_id', $mentorId)
            ->where('status', 'completed')
            ->where('mentor_net', '>', 0)
            ->with('mentee')
            ->orderByDesc('completed_at')
            ->get();

        $totalEarned = round((float) $bookings->sum('mentor_net'), 2);
        $paidBookings = $bookings->where('mentor_payout_status', 'paid');
        $totalPaid = round((float) $paidBookings->sum('mentor_net'), 2);
        $totalPending = round($totalEarned - $totalPaid, 2);

        $adminNames = Admin::whereIn('id', $bookings->pluck('mentor_paid_by_admin_id')->filter()->unique()->values())
            ->get(['id', 'f_name', 'l_name'])
            ->mapWithKeys(fn ($a) => [$a->id => trim(($a->f_name ?? '').' '.($a->l_name ?? ''))]);

        // Monthly trend over the last 12 months: "earned" buckets by the
        // month the session happened (completed_at), "paid" buckets by the
        // month the payout was actually recorded (mentor_paid_at) — these
        // can differ, which is exactly the gap an admin needs to see.
        //
        // carriedIn/carriedOut track *why* they differ, per month, computed
        // fresh from the same booking rows every time this runs — so the
        // explanation never goes stale as more payouts are recorded:
        //   - carriedIn: money paid out this month for a session that was
        //     actually completed (earned) in an earlier month.
        //   - carriedOut: money earned this month that was NOT paid out in
        //     that same month — either still pending, or settled later.
        $earnedBuckets = [];
        $paidBuckets = [];
        $carriedInBuckets = [];
        $carriedOutBuckets = [];
        foreach ($bookings as $booking) {
            $earnKey = $booking->completed_at?->format('Y-m');
            if ($earnKey) {
                $earnedBuckets[$earnKey] = ($earnedBuckets[$earnKey] ?? 0) + (float) $booking->mentor_net;
            }

            $isPaid = $booking->mentor_payout_status === 'paid' && $booking->mentor_paid_at;
            $payKey = $isPaid ? $booking->mentor_paid_at->format('Y-m') : null;

            if ($payKey) {
                $paidBuckets[$payKey] = ($paidBuckets[$payKey] ?? 0) + (float) $booking->mentor_net;

                if ($earnKey && $earnKey !== $payKey) {
                    $carriedInBuckets[$payKey] = ($carriedInBuckets[$payKey] ?? 0) + (float) $booking->mentor_net;
                }
            }

            if ($earnKey && $payKey !== $earnKey) {
                $carriedOutBuckets[$earnKey] = ($carriedOutBuckets[$earnKey] ?? 0) + (float) $booking->mentor_net;
            }
        }

        $months = [];
        $earnedSeries = [];
        $paidSeries = [];
        $monthlyNotes = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $key = $date->format('Y-m');
            $months[] = $date->format('M Y');
            $earnedSeries[] = round($earnedBuckets[$key] ?? 0, 2);
            $paidSeries[] = round($paidBuckets[$key] ?? 0, 2);
            $monthlyNotes[] = static::describeMonthlyGap(
                round($carriedInBuckets[$key] ?? 0, 2),
                round($carriedOutBuckets[$key] ?? 0, 2)
            );
        }

        return compact(
            'mentor', 'bookings', 'totalEarned', 'totalPaid', 'totalPending',
            'adminNames', 'months', 'earnedSeries', 'paidSeries', 'monthlyNotes'
        );
    }

    /**
     * Plain-language reason for that month's Earned/Paid Out gap, generated
     * fresh from that month's own carry-in/carry-out totals — not a static
     * caption, so it keeps describing whatever the live data says.
     */
    private static function describeMonthlyGap(float $carriedIn, float $carriedOut): string
    {
        $parts = [];
        if ($carriedIn > 0.004) {
            $parts[] = Helpers::set_symbol($carriedIn).' paid this month was earned in an earlier month';
        }
        if ($carriedOut > 0.004) {
            $parts[] = Helpers::set_symbol($carriedOut).' earned this month is still pending or was paid later';
        }

        return $parts ? implode('; ', $parts) : 'Fully settled — paid the same month it was earned';
    }
}
