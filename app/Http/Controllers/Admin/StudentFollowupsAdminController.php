<?php

namespace App\Http\Controllers\Admin;

use App\CentralLogics\WhatsAppWebLink;
use App\Http\Controllers\Controller;
use App\Model\Mentor\MentorBooking;
use App\Model\Mentor\MentorSessionCredit;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * One place to see every active mentor+mentee relationship and send a
 * quick WhatsApp check-in (rate your mentor / how's your prep going / any
 * concerns) instead of hunting down the student's number elsewhere.
 *
 * "Last followed up" is tracked in a small JSON file rather than a new DB
 * table -- this avoids needing a migration (no SSH/artisan access at
 * deploy time), and storage/app/ is already known-writable by the live
 * app (session chat attachments use the same disk).
 */
class StudentFollowupsAdminController extends Controller
{
    private const LOG_PATH = 'mentor_mentee_followups.json';

    public function index(Request $request): View
    {
        $search = trim((string) $request->get('search', ''));

        $query = MentorBooking::query()
            ->where('status', 'completed')
            ->with(['mentor', 'mentee']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('mentor', fn ($m) => $m->where('display_name', 'like', "%{$search}%"))
                    ->orWhereHas('mentee', function ($u) use ($search) {
                        $u->where('f_name', 'like', "%{$search}%")
                            ->orWhere('l_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $bookings = $query->get();
        $followups = $this->loadFollowups();

        // Most recent pack grant/top-up per mentor+mentee pair, across every
        // pack_type (paid/demo/free) they have — this is "when did we last
        // add a pack for this student", independent of session completion.
        $lastPackAddedAt = MentorSessionCredit::query()
            ->select('mentor_id', 'mentee_user_id', 'last_granted_at')
            ->get()
            ->groupBy(fn ($c) => $c->mentor_id . ':' . $c->mentee_user_id)
            ->map(fn ($group) => $group->max('last_granted_at'));

        $overdueSort = function ($at) {
            // null (never followed up) sorts as "most overdue" -- far in the past.
            return $at ?: \Carbon\Carbon::createFromTimestamp(0);
        };

        $mentors = [];
        foreach ($bookings as $booking) {
            if (!$booking->mentor || !$booking->mentee) {
                continue;
            }

            $mentorId = $booking->mentor_id;
            $menteeId = $booking->mentee_user_id;
            $key = "{$mentorId}:{$menteeId}";

            if (!isset($mentors[$mentorId])) {
                $mentors[$mentorId] = [
                    'mentor' => $booking->mentor,
                    'students' => [],
                ];
            }

            if (!isset($mentors[$mentorId]['students'][$menteeId])) {
                $mentors[$mentorId]['students'][$menteeId] = [
                    'mentee' => $booking->mentee,
                    'sessions_completed' => 0,
                    'last_session_at' => null,
                    'last_pack_added_at' => $lastPackAddedAt->get($key),
                    'followed_up_at' => isset($followups[$key]['at']) ? \Carbon\Carbon::parse($followups[$key]['at']) : null,
                ];
            }

            $mentors[$mentorId]['students'][$menteeId]['sessions_completed']++;
            $lastAt = $mentors[$mentorId]['students'][$menteeId]['last_session_at'];
            if ($booking->completed_at && (!$lastAt || $booking->completed_at->gt($lastAt))) {
                $mentors[$mentorId]['students'][$menteeId]['last_session_at'] = $booking->completed_at;
            }
        }

        // Most overdue for a check-in first, both within a mentor's students and across mentors.
        foreach ($mentors as &$mentorRow) {
            uasort($mentorRow['students'], fn ($a, $b) => $overdueSort($a['followed_up_at']) <=> $overdueSort($b['followed_up_at']));
            $mentorRow['most_overdue'] = collect($mentorRow['students'])->min(fn ($s) => $overdueSort($s['followed_up_at']));
        }
        unset($mentorRow);
        uasort($mentors, fn ($a, $b) => $a['most_overdue'] <=> $b['most_overdue']);

        $allStudents = collect($mentors)->flatMap(fn ($m) => $m['students']);
        $totalPairs = $allStudents->count();
        $neverFollowedUp = $allStudents->whereNull('followed_up_at')->count();
        $overdue = $allStudents->filter(fn ($s) => !$s['followed_up_at'] || $s['followed_up_at']->lt(now()->subDays(7)))->count();

        return view('admin-views.student-followups.index', compact(
            'mentors', 'search', 'totalPairs', 'neverFollowedUp', 'overdue'
        ));
    }

    public function whatsapp(int $mentorId, int $menteeId): RedirectResponse
    {
        $booking = $this->activeBooking($mentorId, $menteeId);

        if (!$booking) {
            Toastr::error('No active mentorship found for this student.');

            return back();
        }

        $studentName = $this->fullName($booking->mentee);
        $text = WhatsAppWebLink::studentCheckIn($studentName, $booking->mentor->display_name ?? null);
        $url = WhatsAppWebLink::url($booking->mentee->phone, $text);

        if (!$url) {
            Toastr::error('This student has no valid phone number saved.');

            return back();
        }

        $this->recordFollowup($mentorId, $menteeId);

        return redirect()->away($url);
    }

    public function whatsappRenewal(int $mentorId, int $menteeId): RedirectResponse
    {
        $booking = $this->activeBooking($mentorId, $menteeId);

        if (!$booking) {
            Toastr::error('No active mentorship found for this student.');

            return back();
        }

        $studentName = $this->fullName($booking->mentee);
        $text = WhatsAppWebLink::renewalReminder($studentName, $booking->mentor->display_name ?? null);
        $url = WhatsAppWebLink::url($booking->mentee->phone, $text);

        if (!$url) {
            Toastr::error('This student has no valid phone number saved.');

            return back();
        }

        $this->recordFollowup($mentorId, $menteeId);

        return redirect()->away($url);
    }

    private function activeBooking(int $mentorId, int $menteeId): ?MentorBooking
    {
        $booking = MentorBooking::query()
            ->where('mentor_id', $mentorId)
            ->where('mentee_user_id', $menteeId)
            ->where('status', 'completed')
            ->with(['mentor', 'mentee'])
            ->first();

        return ($booking && $booking->mentee) ? $booking : null;
    }

    private function fullName($user): string
    {
        return trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? ''));
    }

    private function loadFollowups(): array
    {
        if (!Storage::disk('local')->exists(self::LOG_PATH)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get(self::LOG_PATH), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function recordFollowup(int $mentorId, int $menteeId): void
    {
        $data = $this->loadFollowups();
        $data["{$mentorId}:{$menteeId}"] = [
            'at' => now()->toIso8601String(),
            'admin_id' => auth('admin')->id(),
        ];
        Storage::disk('local')->put(self::LOG_PATH, json_encode($data));
    }
}
