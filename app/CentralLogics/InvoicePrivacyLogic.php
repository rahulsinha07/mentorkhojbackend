<?php

namespace App\CentralLogics;

class InvoicePrivacyLogic
{
    public static function maskPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) < 4) {
            return '****';
        }

        $last4 = substr($digits, -4);

        return '+91******' . $last4;
    }

    public static function maskEmail(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $email = trim($email);
        if (!str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $first = $local !== '' ? substr($local, 0, 1) : '*';

        return $first . '***@' . $domain;
    }

    public static function maskAadhaar(?string $aadhaar): ?string
    {
        if ($aadhaar === null || trim($aadhaar) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $aadhaar);
        if (strlen($digits) < 4) {
            return 'XXXX XXXX ****';
        }

        return 'XXXX XXXX ' . substr($digits, -4);
    }

    /**
     * Invoices are a customer-facing document: phone numbers and Aadhaar
     * never belong on them, only names (and, when relevant, GSTIN/PAN for
     * tax purposes). $maskPii controls email masking only; phone/Aadhaar
     * are always omitted regardless.
     *
     * @return array<string, mixed>
     */
    public static function customerDisplayForInvoice(object $invoice, bool $maskPii): array
    {
        $email = $invoice->customer_email ?? null;

        return [
            'name' => $invoice->customer_name,
            'phone' => null,
            'email' => $maskPii ? static::maskEmail($email) : $email,
            'aadhaar' => null,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function mentorsDisplayForInvoice(?array $snapshot, bool $maskPii): array
    {
        if (empty($snapshot)) {
            return [];
        }

        $display = [];
        foreach ($snapshot as $mentor) {
            if (!is_array($mentor)) {
                continue;
            }

            $display[] = [
                'id' => $mentor['id'] ?? null,
                'name' => $mentor['name'] ?? null,
                'username' => $mentor['username'] ?? null,
                'profile_url' => $mentor['profile_url'] ?? null,
                'aadhaar' => null,
            ];
        }

        return $display;
    }
}
