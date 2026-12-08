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

@include('email-templates.form._footer')
