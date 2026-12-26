<?php

namespace App\CentralLogics;

class WhatsAppWebLink
{
    public static function digits(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        return $digits;
    }

    /**
     * Cross-device WhatsApp deep link.
     * Uses wa.me so phones open the WhatsApp app; desktops open WhatsApp Web/Desktop.
     * (web.whatsapp.com/send often fails or is unusable on mobile browsers.)
     */
    public static function url(?string $phone, string $text): ?string
    {
        $digits = self::digits($phone);
        if ($digits === null) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    public static function studentWelcome(string $name, ?string $program = null, ?string $ref = null, ?string $profileUrl = null): string
    {
        $greeting = trim($name) !== '' ? trim($name) : 'there';
        if ($program) {
            $refBit = $ref ? " ({$ref})" : '';
            $nameLine = trim($name) !== '' ? trim($name) : '';

            $text = "Hi {$greeting},\n\n"
                ."This is MentorKhoj. Thanks for booking your *{$program}* demo{$refBit}.\n\n"
                ."We'd love to walk you through how 1:1 mentorship can help with {$program}, and lock a demo slot that works for you.\n\n"
                ."To match you with the right mentor, could you share a few details when you reply?\n\n"
                ."Name : {$nameLine}\n"
                ."Class : \n"
                ."Place : \n"
                .'Reason for mentorship : ';

            if ($profileUrl) {
                $text .= "\n\nCreate your student profile here:\n{$profileUrl}";
            }

            return $text;
        }

        return "Hi {$greeting},\n\n"
            ."Welcome to MentorKhoj! You're set up as a student. We can help you find the right mentor and book a session.\n\n"
            .'Reply here anytime — happy to help.';
    }

    /**
     * Second-touch nudge for a demo-booking lead who hasn't replied to the welcome message.
     */
    public static function studentFollowUp(string $name, ?string $program = null, ?string $ref = null): string
    {
        $greeting = trim($name) !== '' ? trim($name) : 'there';
        $refBit = $ref ? " ({$ref})" : '';
        $programBit = $program ? " *{$program}*" : '';

        return "Hi {$greeting},\n\n"
            ."Just following up on your{$programBit} demo{$refBit} — did you get a chance to see our last message?\n\n"
            ."Let us know a time that works and we'll lock in your free session. Reply here anytime!";
    }

    public static function studentCheckIn(string $studentName, ?string $mentorName = null): string
    {
        $greeting = trim($studentName) !== '' ? trim($studentName) : 'there';
        $withMentor = $mentorName ? " with {$mentorName}" : '';

        return "Hi {$greeting},\n\n"
            ."Quick check-in from MentorKhoj on your mentorship{$withMentor}:\n\n"
            ."1. How would you rate your mentor so far (1-5)?\n"
            ."2. How is your study/prep improving?\n"
            ."3. Any concerns about your mentorship you'd like us to know?\n\n"
            .'Reply here anytime — happy to help!';
    }

    public static function renewalReminder(string $studentName, ?string $mentorName = null): string
    {
        $greeting = trim($studentName) !== '' ? trim($studentName) : 'there';
        $withMentor = $mentorName ? " with {$mentorName}" : '';

        return "Hi {$greeting},\n\n"
            ."This is a reminder from MentorKhoj to renew your mentorship pack{$withMentor} for next month.\n\n"
            ."Your mentor keeps limited slots for each student, so confirming and completing the renewal payment soon helps us hold your regular session slots.\n\n"
            .'Reply here to renew, or let us know if you have any questions!';
    }

    public static function mentorWelcome(string $name, ?string $sessionNote = null): string
    {
        $greeting = trim($name) !== '' ? trim($name) : 'there';
        $tail = $sessionNote
            ? "\n\n{$sessionNote}"
            : "\n\nReply here if you need help with your profile, sessions, or payouts.";

        return "Hi {$greeting},\n\n"
            ."Welcome to MentorKhoj! Thanks for joining as a mentor. We're glad to have you on the platform."
            .$tail;
    }

    /**
     * Payout breakdown for a mentor covering one or more completed, unpaid
     * sessions with one mentee — so the mentor can match what they're being
     * paid against which session. $sessionLines are pre-formatted strings,
     * one per session (date, pack progress, amount); no GST/platform-fee
     * figures belong here, only what the mentor actually receives.
     */
    public static function mentorPayoutNotice(string $mentorName, string $menteeName, array $sessionLines, string $total): string
    {
        $greeting = trim($mentorName) !== '' ? trim($mentorName) : 'there';
        $lines = implode("\n", $sessionLines);

        return "Hi {$greeting},\n\n"
            ."Payout update for your session(s) with *{$menteeName}*:\n\n"
            ."{$lines}\n\n"
            ."Total: {$total}\n\n"
            .'Reply here if anything looks off.';
    }

    /**
     * One consolidated payout breakdown covering every mentee with a
     * pending payout for this mentor, in a single message — so the mentor
     * gets the whole picture (every mentee, every session, every amount) at
     * once instead of one WhatsApp message per mentee.
     *
     * @param list<array{menteeName: string, sessionLines: list<string>, subtotal: string}> $menteeGroups
     */
    public static function mentorPayoutNoticeAll(string $mentorName, array $menteeGroups, string $grandTotal): string
    {
        $greeting = trim($mentorName) !== '' ? trim($mentorName) : 'there';

        $blocks = array_map(static function (array $group): string {
            $lines = implode("\n", $group['sessionLines']);

            return "*{$group['menteeName']}* (Subtotal: {$group['subtotal']})\n{$lines}";
        }, $menteeGroups);

        $body = implode("\n\n", $blocks);

        return "Hi {$greeting},\n\n"
            ."Here's your complete pending payout breakdown, across all students:\n\n"
            ."{$body}\n\n"
            ."Grand Total: {$grandTotal}\n\n"
            .'Reply here if anything looks off.';
    }
}
