<?php

namespace App\CentralLogics;

use App\Model\Invoice\InvoiceSetting;
use App\Model\Mentor\Mentor;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Mpdf\Mpdf;

class MentorPayoutStatementPdfLogic
{
    /** @param array<string, mixed> $data Output of MentorPayoutsAdminController::buildHistoryData() */
    public static function viewData(Mentor $mentor, array $data, ?InvoiceSetting $settings = null): array
    {
        $settings = $settings ?? InvoiceSetting::instance();
        $company = InvoiceCompanyProfile::mergedWithSettings($settings);
        $logoUrl = InvoiceCompanyProfile::logoUrl($settings->logo);
        $logoPath = InvoiceCompanyProfile::logoPathForPdf($settings->logo);

        return array_merge($data, [
            'mentor' => $mentor,
            'company' => $company,
            'logo_url' => $logoUrl,
            'logo_path' => $logoPath,
            'statement_date' => now(),
            'mentorkhoj_url' => rtrim((string) ($company['website'] ?? 'https://www.mentorkhoj.com/'), '/'),
        ]);
    }

    public static function renderHtml(Mentor $mentor, array $data): string
    {
        return View::make('admin-views.mentor-payouts.pdf.statement-a4', static::viewData($mentor, $data))->render();
    }

    public static function filename(Mentor $mentor): string
    {
        $name = preg_replace('/[^A-Za-z0-9\-]/', '', $mentor->display_name ?? ('Mentor-'.$mentor->id));

        return 'MentorKhoj-Payout-Statement-'.$name.'-'.now()->format('Ymd').'.pdf';
    }

    public static function download(Mentor $mentor, array $data): Response
    {
        $html = static::renderHtml($mentor, $data);
        $mpdf = static::createMpdf();
        $mpdf->WriteHTML($html);

        $filename = static::filename($mentor);

        return response($mpdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** @return string Raw PDF bytes, e.g. for WhatsApp document upload */
    public static function rawBytes(Mentor $mentor, array $data): string
    {
        $html = static::renderHtml($mentor, $data);
        $mpdf = static::createMpdf();
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    private static function createMpdf(): Mpdf
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'default_font' => 'dejavusans',
        ]);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        $mpdf->shrink_tables_to_fit = 1;

        return $mpdf;
    }
}
