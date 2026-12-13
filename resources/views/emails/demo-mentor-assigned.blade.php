@include('email-templates.form._header')

<h1 style="margin:0 0 16px;font-size:26px;font-weight:800;color:#0f172a;letter-spacing:-0.02em;line-height:1.2;">Hi {{ $booking->name }},</h1>
<p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#475569;">
    @if($mentorName)
        <strong>{{ $mentorName }}</strong> is ready for your free 1:1 session.
    @else
        A mentor is ready for your free 1:1 session.
    @endif
</p>
<p style="margin:0 0 24px;font-size:15px;line-height:1.65;color:#475569;">
    @if($hasAccount)
        Sign in to your student profile to see them.
    @else
        Create your student profile to see them.
    @endif
</p>

<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom:24px;">
    <tr>
        <td align="center">
            <a href="{{ $ctaUrl }}" style="display:inline-block;background:linear-gradient(135deg,#006161,#0d9488);color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:14px 32px;border-radius:999px;box-shadow:0 4px 14px rgba(0,97,97,0.35);">
                @if($hasAccount)
                    Open student profile
                @else
                    Create student profile
                @endif
            </a>
        </td>
    </tr>
</table>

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
