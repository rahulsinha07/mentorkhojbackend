<?php

namespace App\Services;

use App\Mail\DemoBooked;
use App\Mail\DemoBookedAdminAlert;
use App\Mail\DemoMentorAssigned;
use App\CentralLogics\DemoBookingClaimLogic;
use App\Model\DemoBooking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Demo booking emails — same stack as seminar booking.
 *
 * Uses Laravel Mail facade + Hostinger SMTP already configured for
 * SeminarBookingConfirmed. Do not add separate mail credentials on Next.js.
 *
 * @see \App\Services\RazorpaySeminarService::sendConfirmationEmail
 */
class DemoBookingMailService
{
    /**
     * Tracks student and admin delivery separately -- a student email that
     * fails while the admin alert succeeds (or vice versa) must stay
     * retryable for that recipient, not get permanently marked "sent"
     * because the other one went through.
     *
     * @return array{email_student: string, email_admin: string}
     */
    public function sendConfirmationEmails(DemoBooking $booking): array
    {
        $result = [
            'email_student' => 'skipped',
            'email_admin' => 'skipped',
        ];

        $hasStudentColumn = Schema::hasColumn('demo_bookings', 'email_student_sent_at');
        $hasAdminColumn = Schema::hasColumn('demo_bookings', 'email_admin_sent_at');

        if (!empty($booking->email)) {
            if ($hasStudentColumn && $booking->email_student_sent_at) {
                $result['email_student'] = 'already_sent';
            } else {
                try {
                    Mail::to($booking->email)->send(new DemoBooked($booking));
                    $result['email_student'] = 'success';
                    if ($hasStudentColumn) {
                        $booking->update(['email_student_sent_at' => now()]);
                    }
                } catch (\Throwable $e) {
                    $result['email_student'] = 'error';
                    Log::error('Demo booking student email failed', [
                        'booking_id' => $booking->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } else {
            $result['email_student'] = 'no_email';
        }

        if ($hasAdminColumn && $booking->email_admin_sent_at) {
            $result['email_admin'] = 'already_sent';
        } else {
            $admin = env('DEMO_BOOKING_ADMIN_EMAIL', env('MAIL_FROM_ADDRESS', 'admin@mentorkhoj.com'));
            $ops = [env('MENTORKHOJ_NOTIFY_EMAIL', 'mentorkhoj@gmail.com')];
            if ($admin && !in_array(strtolower((string) $admin), array_map('strtolower', $ops), true)) {
                array_unshift($ops, $admin);
            }
            $ops = array_values(array_filter(array_unique($ops)));

            try {
                Mail::to($ops)->send(new DemoBookedAdminAlert($booking));
                $result['email_admin'] = 'success';
                if ($hasAdminColumn) {
                    $booking->update(['email_admin_sent_at' => now()]);
                }
            } catch (\Throwable $e) {
                $result['email_admin'] = 'error';
                Log::error('Demo booking admin email failed', [
                    'booking_id' => $booking->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (
            Schema::hasColumn('demo_bookings', 'email_sent_at')
            && !$booking->email_sent_at
            && ($result['email_admin'] === 'success' || $result['email_student'] === 'success')
        ) {
            $booking->update(['email_sent_at' => now()]);
        }

        return $result;
    }

    /**
     * Retry whichever of the student/admin confirmation emails hasn't
     * succeeded yet for this booking (e.g. after a transient SMTP failure).
     */
    public function resendFailedConfirmationEmails(DemoBooking $booking): array
    {
        $hasStudentColumn = Schema::hasColumn('demo_bookings', 'email_student_sent_at');
        $hasAdminColumn = Schema::hasColumn('demo_bookings', 'email_admin_sent_at');

        if ($hasStudentColumn && $booking->email_student_sent_at && $hasAdminColumn && $booking->email_admin_sent_at) {
            return ['email_student' => 'already_sent', 'email_admin' => 'already_sent'];
        }

        return $this->sendConfirmationEmails($booking);
    }

    /**
     * @return string success|no_email|error
     */
    public function sendMentorAssignedEmail(DemoBooking $booking): string
    {
        $email = trim((string) $booking->email);
        if ($email === '') {
            return 'no_email';
        }

        try {
            $hasAccount = DemoBookingClaimLogic::studentHasAccount($booking);
            $cta = DemoBookingClaimLogic::profileCtaUrl($booking);
            Mail::to($email)->send(new DemoMentorAssigned($booking, $cta, $hasAccount));

            return 'success';
        } catch (\Throwable $e) {
            Log::error('Demo mentor assigned email failed', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);

            return 'error';
        }
    }
}
