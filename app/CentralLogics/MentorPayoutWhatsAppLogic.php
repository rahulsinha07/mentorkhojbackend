<?php

namespace App\CentralLogics;

use App\Model\Mentor\Mentor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MentorPayoutWhatsAppLogic
{
    /** @param array<string, mixed> $data Output of MentorPayoutsAdminController::buildHistoryData() */
    public static function pdfFilename(Mentor $mentor): string
    {
        return MentorPayoutStatementPdfLogic::filename($mentor);
    }

    /** Public HTTPS URL for WhatsApp document API (Meta must fetch this). */
    public static function publicPdfUrl(Mentor $mentor, array $data): string
    {
        $filename = static::pdfFilename($mentor);
        $relativePath = 'invoice/whatsapp/mentor-payouts/'.$filename;

        Storage::disk('public')->makeDirectory('invoice/whatsapp/mentor-payouts');
        Storage::disk('public')->put($relativePath, MentorPayoutStatementPdfLogic::rawBytes($mentor, $data));

        $url = asset('storage/app/public/'.$relativePath);
        if (str_starts_with($url, 'http://')) {
            $url = 'https://'.substr($url, 7);
        }

        return $url;
    }

    /** @param array<string, mixed> $data */
    public static function shareText(Mentor $mentor, array $data, ?string $pdfUrl = null): string
    {
        $mentorName = $mentor->display_name ?: 'there';
        $earned = Helpers::set_symbol((float) ($data['totalEarned'] ?? 0));
        $paid = Helpers::set_symbol((float) ($data['totalPaid'] ?? 0));
        $pending = Helpers::set_symbol((float) ($data['totalPending'] ?? 0));

        $text = "Hi {$mentorName},\n\n"
            ."Here's your MentorKhoj payout statement:\n\n"
            ."*Total earned:* {$earned}\n"
            ."*Paid out:* {$paid}\n"
            ."*Pending:* {$pending}\n";

        if ($pdfUrl) {
            $text .= "\n*Full statement (PDF):*\n{$pdfUrl}";
        }

        $text .= "\n\nReply here if anything looks off.\n\n— MentorKhoj";

        return $text;
    }

    /** @param array<string, mixed> $data */
    public static function webUrl(Mentor $mentor, array $data, ?string $phone = null): ?string
    {
        $pdfUrl = static::publicPdfUrl($mentor, $data);

        return WhatsAppWebLink::url($phone, static::shareText($mentor, $data, $pdfUrl));
    }

    /**
     * @param array<string, mixed> $data
     * @return array{status:string,message?:string,phone?:string}
     */
    public static function send(Mentor $mentor, array $data, ?string $phone = null): array
    {
        $cfg = WhatsAppDemoBookingModule::messagingConfig();
        $displayPhone = $phone ?: '';

        if (!$cfg['enabled'] || !$phone) {
            return [
                'status' => 'not_configured',
                'message' => 'WhatsApp API not configured — opening WhatsApp Web',
                'phone' => $displayPhone,
            ];
        }

        $pdfUrl = static::publicPdfUrl($mentor, $data);
        $filename = static::pdfFilename($mentor);
        $caption = static::shareText($mentor, $data);
        $textBody = static::shareText($mentor, $data, $pdfUrl);

        $documentResult = WhatsAppCloudApi::send($phone, [
            'type' => 'document',
            'document' => [
                'link' => $pdfUrl,
                'filename' => $filename,
                'caption' => mb_substr($caption, 0, 1024),
            ],
        ], 'mentor-payout-statement', 'Mentor payout statement document', 'document');

        if ($documentResult['status'] === 'success') {
            return ['status' => 'success', 'phone' => $displayPhone];
        }

        Log::warning('WhatsApp mentor payout statement document send failed, trying text', [
            'mentor' => $mentor->id,
            'error' => $documentResult['message'] ?? null,
        ]);

        $textResult = WhatsAppCloudApi::send($phone, [
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => mb_substr($textBody, 0, 4096),
            ],
        ], 'mentor-payout-statement', $textBody, 'text');

        if ($textResult['status'] === 'success') {
            return ['status' => 'success', 'phone' => $displayPhone];
        }

        return [
            'status' => 'fallback',
            'message' => $textResult['message'] ?? $documentResult['message'] ?? 'WhatsApp API unavailable',
            'phone' => $displayPhone,
        ];
    }
}
