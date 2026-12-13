@include('email-templates.form._header')

<h1 style="margin:0 0 8px;font-size:26px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;line-height:1.2;">Demo booked — {{ $label }}</h1>
<p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#475569;">
    Hi {{ $booking->name }}, your free demo for <strong>{{ $label }}</strong> is confirmed.
</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:24px;">
    <tr>
        <td style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px;">
            <p style="margin:0 0 8px;font-size:14px;color:#334155;"><strong style="color:#0f172a;">Booking reference</strong><br>{{ $booking->booking_ref }}</p>
            <p style="margin:0 0 8px;font-size:14px;color:#334155;"><strong style="color:#0f172a;">Program</strong><br>{{ $label }} Free Demo</p>
            <p style="margin:0 0 8px;font-size:14px;color:#334155;"><strong style="color:#0f172a;">Mobile</strong><br>{{ $booking->phone }}</p>
            @if($booking->email)
            <p style="margin:0 0 8px;font-size:14px;color:#334155;"><strong style="color:#0f172a;">Email</strong><br>{{ $booking->email }}</p>
            @endif
            @if($booking->stage)
            <p style="margin:0;font-size:14px;color:#334155;"><strong style="color:#0f172a;">Stage</strong><br>{{ $booking->stage }}</p>
            @endif
        </td>
    </tr>
</table>

<p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#059669;font-weight:700;">100% FREE — no payment required.</p>
<p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">We'll contact you on WhatsApp shortly to schedule your demo call.</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:8px;">
    <tr>
        <td style="background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:16px 18px;">
            <p style="margin:0;font-size:14px;line-height:1.65;color:#334155;">
                <strong style="color:#1e40af;">Need help now?</strong><br>
                Call <a href="tel:{{ $brand['support_call_tel'] ?? '+919102695888' }}" style="color:#006161;text-decoration:none;font-weight:600;">{{ $brand['support_call_display'] ?? '+91 91026 95888' }}</a>
                &middot; WhatsApp <a href="{{ $brand['support_whatsapp_url'] ?? 'https://wa.me/917366939888' }}" style="color:#006161;text-decoration:none;font-weight:600;">{{ $brand['support_whatsapp_display'] ?? '+91 73669 39888' }}</a>
            </p>
        </td>
    </tr>
</table>

@include('email-templates.form._footer')
