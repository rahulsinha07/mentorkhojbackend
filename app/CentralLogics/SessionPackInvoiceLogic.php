<?php

namespace App\CentralLogics;

use App\Model\Invoice\Invoice;
use App\Model\Invoice\InvoiceSetting;
use App\Model\Mentor\MentorSessionCredit;
use Illuminate\Support\Facades\DB;

/**
 * Keeps one invoice per paid session-credit pack (mentor + mentee combo),
 * created the first time a pack is granted and updated on every top-up —
 * so admins never have to manually create an invoice for a session pack.
 */
class SessionPackInvoiceLogic
{
    public const SOURCE_TYPE = 'session_credit';

    public static function syncForCredit(MentorSessionCredit $credit, ?int $adminId = null): ?Invoice
    {
        if ($credit->packType() !== 'paid' || (float) $credit->fund_total <= 0) {
            return null;
        }

        return DB::transaction(function () use ($credit, $adminId) {
            $credit = $credit->fresh(['mentor', 'mentee']);
            $mentee = $credit->mentee;
            $mentor = $credit->mentor;

            if (!$mentee || !$mentor) {
                return null;
            }

            $settings = InvoiceSetting::instance();
            $defaultTaxRate = (float) ($settings->default_tax_rate ?? 18);
            $placeOfSupply = (string) InvoiceCompanyProfile::get('default_place_of_supply', InvoiceCompanyProfile::get('state', 'Bihar'));
            $taxMode = $settings->default_tax_mode ?? InvoiceCalculationLogic::suggestTaxMode($placeOfSupply);

            $credits = max(1, (int) $credit->credits_total);
            $unitPrice = round((float) $credit->fund_total / $credits, 2);

            $items = [[
                'sort_order' => 0,
                'service_name' => $mentor->display_name,
                'description' => 'Session pack — ' . $credits . ' session(s) with ' . $mentor->display_name,
                'sku' => (string) $mentor->id,
                'quantity' => $credits,
                'unit' => 'Session',
                'unit_price' => $unitPrice,
                'discount' => 0,
                'discount_type' => 'fixed',
                'tax_rate' => $defaultTaxRate,
                'tax_type' => 'gst',
            ]];

            $isPaid = $credit->isPaymentConfirmed();

            $totals = InvoiceCalculationLogic::calculate($items, [
                'tax_mode' => $taxMode,
                'place_of_supply' => $placeOfSupply,
                'additional_charges' => 0,
                'amount_paid' => 0,
            ]);
            $amountPaid = $isPaid ? $totals['total_amount'] : 0.0;
            $totals['amount_paid'] = $amountPaid;
            $totals['balance_due'] = round(max(0, $totals['total_amount'] - $amountPaid), 2);

            $invoice = Invoice::where('source_type', self::SOURCE_TYPE)
                ->where('source_id', $credit->id)
                ->first();
            $isNew = !$invoice;
            $invoice = $invoice ?: new Invoice();

            $menteeName = trim(($mentee->f_name ?? '') . ' ' . ($mentee->l_name ?? ''));
            $siteUrl = rtrim((string) InvoiceCompanyProfile::get('website', 'https://www.mentorkhoj.com'), '/');

            if ($isNew) {
                $invoice->invoice_number = InvoiceNumberLogic::assign();
                $invoice->source_type = self::SOURCE_TYPE;
                $invoice->source_id = $credit->id;
                $invoice->created_by_admin_id = $adminId;
                $invoice->invoice_date = $credit->last_granted_at
                    ? $credit->last_granted_at->toDateString()
                    : now()->toDateString();
                $invoice->currency = $settings->default_currency ?? 'INR';
                $invoice->customer_notes = $settings->default_notes;
                $invoice->terms = $settings->default_terms;
            }

            $invoice->status = $isPaid ? 'paid' : 'generated';
            $invoice->payment_status = $isPaid ? 'paid' : 'pending';
            $invoice->payment_date = $isPaid
                ? ($credit->payment_confirmed_at ? $credit->payment_confirmed_at->toDateString() : now()->toDateString())
                : null;
            $invoice->payment_method = $isPaid ? 'offline' : null;
            $invoice->place_of_supply = $placeOfSupply;
            $invoice->tax_mode = $taxMode;
            $invoice->reference_number = 'SP-' . $credit->id;
            $invoice->user_id = $mentee->id;
            $invoice->customer_external_id = (string) $mentee->id;
            $invoice->customer_name = $menteeName !== '' ? $menteeName : ('Student #' . $mentee->id);
            $invoice->customer_type = 'Student';
            $invoice->customer_email = $mentee->email ?? null;
            $invoice->customer_phone = $mentee->phone ?? null;
            $invoice->classes_booked = $credits;
            $invoice->mentor_snapshot = [[
                'id' => $mentor->id,
                'name' => $mentor->display_name,
                'username' => $mentor->username,
                'profile_url' => $mentor->username ? $siteUrl . '/mentor/' . $mentor->username : null,
                'aadhaar' => $mentor->aadhaar ?? null,
            ]];
            $invoice->subtotal = $totals['subtotal'];
            $invoice->discount_total = $totals['discount_total'];
            $invoice->taxable_amount = $totals['taxable_amount'];
            $invoice->cgst = $totals['cgst'];
            $invoice->sgst = $totals['sgst'];
            $invoice->igst = $totals['igst'];
            $invoice->other_tax = $totals['other_tax'];
            $invoice->additional_charges = $totals['additional_charges'];
            $invoice->round_off = $totals['round_off'];
            $invoice->total_amount = $totals['total_amount'];
            $invoice->amount_paid = $totals['amount_paid'];
            $invoice->balance_due = $totals['balance_due'];
            $invoice->updated_by_admin_id = $adminId;
            $invoice->save();

            $invoice->items()->delete();
            foreach ($totals['items'] as $item) {
                $invoice->items()->create([
                    'sort_order' => $item['sort_order'],
                    'service_name' => $item['service_name'],
                    'description' => $item['description'] ?? null,
                    'sku' => $item['sku'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? null,
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'],
                    'discount_type' => $item['discount_type'],
                    'tax_rate' => $item['tax_rate'],
                    'tax_type' => $item['tax_type'] ?? null,
                    'tax_amount' => $item['tax_amount'],
                    'line_total' => $item['line_total'],
                ]);
            }

            return $invoice->fresh(['items']);
        });
    }
}
