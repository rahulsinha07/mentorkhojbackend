@php
    $brandColor = $company['brand_color'] ?? '#107980';
    $fmt = fn($n) => \App\CentralLogics\Helpers::set_symbol((float) $n);
    $mentorkhojUrl = $mentorkhoj_url ?? ($company['website'] ?? 'https://www.mentorkhoj.com/');
    $mentorName = $mentor->display_name ?? ('Mentor #'.$mentor->id);
    $mentorPhone = $mentor->user->phone ?? null;
@endphp
<style>
    .stm-wrap { font-family: DejaVu Sans, Arial, sans-serif; color:#1a1a1a; font-size:12px; line-height:1.45; }
    .stm-header { border-bottom:3px solid {{ $brandColor }}; padding-bottom:14px; margin-bottom:18px; }
    .stm-brand { font-size:22px; font-weight:700; color:{{ $brandColor }}; margin:0; }
    .stm-legal { font-size:11px; color:#444; margin-top:4px; }
    .stm-title { font-size:24px; font-weight:700; letter-spacing:1.5px; color:#222; text-align:right; }
    .stm-meta { text-align:right; font-size:11px; }
    .stm-grid { width:100%; margin-bottom:16px; }
    .stm-grid td { vertical-align:top; width:33.33%; padding:0 8px 0 0; }
    .stm-box { background:#f8fafb; border:1px solid #e5ecef; border-radius:4px; padding:10px 12px; }
    .stm-box h4 { margin:0 0 6px; font-size:10px; text-transform:uppercase; color:{{ $brandColor }}; }
    .stm-box .amt { font-size:18px; font-weight:700; }
    .stm-table { width:100%; border-collapse:collapse; margin:10px 0 16px; }
    .stm-table thead th { background:{{ $brandColor }}; color:#fff; padding:7px 6px; font-size:10px; text-align:left; }
    .stm-table tbody td { border-bottom:1px solid #e8e8e8; padding:6px; font-size:9.5px; }
    .stm-table .num { text-align:right; white-space:nowrap; }
    .stm-section-title { font-size:13px; font-weight:700; color:{{ $brandColor }}; margin:16px 0 6px; }
    .stm-footer { margin-top:16px; padding-top:12px; border-top:1px solid #ddd; font-size:10px; color:#555; }
    .badge-paid { color:#1a7d3c; font-weight:600; }
    .badge-pending { color:#a66a00; font-weight:600; }
</style>

<div class="stm-wrap">
    <table class="stm-header" style="width:100%;border:0;">
        <tr>
            <td style="width:55%;border:0;">
                @if(!empty($logo_path))
                    <img src="{{ $logo_path }}" alt="Logo" style="max-height:52px;max-width:160px;margin-bottom:8px;">
                @elseif(!empty($logo_url))
                    <img src="{{ $logo_url }}" alt="Logo" style="max-height:52px;max-width:160px;margin-bottom:8px;">
                @endif
                <p class="stm-brand">{{ $company['brand_name'] ?? 'Mentorkhoj' }}</p>
                <p class="stm-legal" style="margin:0;">{{ $company['tagline'] ?? '' }}</p>
                <p class="stm-legal" style="margin-top:8px;"><strong>{{ $company['legal_name'] ?? '' }}</strong></p>
                <p class="stm-legal">{{ $company['address'] ?? '' }}</p>
                <p class="stm-legal">GSTIN: <strong>{{ $company['gstin'] ?? '' }}</strong> | PAN: {{ $company['pan'] ?? '' }}</p>
                <p class="stm-legal">Phone: {{ $company['phone'] ?? '' }} | {{ $company['email'] ?? '' }}</p>
                <p class="stm-legal">{{ $company['website'] ?? '' }}</p>
            </td>
            <td style="width:45%;border:0;" class="stm-meta">
                <div class="stm-title">PAYOUT STATEMENT</div>
                <p style="margin:10px 0 0;"><strong>Mentor:</strong> {{ $mentorName }}</p>
                @if($mentorPhone)<p style="margin:2px 0;"><strong>Phone:</strong> {{ $mentorPhone }}</p>@endif
                <p style="margin:2px 0;"><strong>Statement Date:</strong> {{ $statement_date->format('d M Y, h:i A') }}</p>
                <p style="margin:2px 0;"><strong>Period:</strong> All time (to date)</p>
            </td>
        </tr>
    </table>

    <table class="stm-grid" style="border:0;">
        <tr>
            <td style="border:0;">
                <div class="stm-box">
                    <h4>Total Earned (All Time)</h4>
                    <table style="width:100%;border:0;border-collapse:collapse;">
                        <tr><td class="amt" style="border:0;padding:0;">{{ $fmt($totalEarned) }}</td></tr>
                        <tr><td style="border:0;padding:0;color:#777;font-size:9px;">{{ $bookings->count() }} completed session(s)</td></tr>
                    </table>
                </div>
            </td>
            <td style="border:0;">
                <div class="stm-box" style="border-color:#bfe3cc;">
                    <h4>Paid Out So Far</h4>
                    <div class="amt" style="color:#1a7d3c;">{{ $fmt($totalPaid) }}</div>
                </div>
            </td>
            <td style="border:0;padding-right:0;">
                <div class="stm-box" style="{{ $totalPending > 0 ? 'border-color:#f0c6a0;' : '' }}">
                    <h4>Still Pending</h4>
                    <div class="amt" style="{{ $totalPending > 0 ? 'color:#a66a00;' : '' }}">{{ $fmt($totalPending) }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="stm-section-title">Month-wise Earnings (Last 12 Months)</div>
    <table class="stm-table">
        <thead>
        <tr>
            <th style="width:13%;">Month</th>
            <th class="num" style="width:15%;">Earned</th>
            <th class="num" style="width:15%;">Paid Out</th>
            <th>Why they differ (auto-generated from this mentor's own records)</th>
        </tr>
        </thead>
        <tbody>
        @foreach($months as $i => $m)
            @php
                $monthHasActivity = (($earnedSeries[$i] ?? 0) > 0) || (($paidSeries[$i] ?? 0) > 0);
            @endphp
            <tr>
                <td>{{ $m }}</td>
                <td class="num">{{ $fmt($earnedSeries[$i] ?? 0) }}</td>
                <td class="num">{{ $fmt($paidSeries[$i] ?? 0) }}</td>
                <td>{{ $monthHasActivity ? ($monthlyNotes[$i] ?? '—') : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p style="font-size:9px;color:#777;margin:-8px 0 14px;">
        "Earned" totals sessions by the month they were completed. "Paid Out" totals payments by the month they were actually processed. The "Why they differ" column
        is computed fresh from this mentor's own booking records every time this statement is generated — it is not a fixed note, so it always reflects whatever has
        actually been paid or is still pending as of today. The Session-by-Session Ledger below gives each session's own completion date and, once paid, its exact
        payment date, so every rupee here traces back to a specific session and a specific payment.
    </p>

    <div class="stm-section-title">Session-by-Session Ledger</div>
    <table class="stm-table">
        <thead>
        <tr>
            <th>Mentee</th>
            <th>Session Date</th>
            <th>Progress</th>
            <th class="num">Amount</th>
            <th>Status</th>
            <th>Paid On</th>
            <th>Method / Ref.</th>
            <th>Marked By</th>
        </tr>
        </thead>
        <tbody>
        @forelse($bookings as $booking)
            @php
                $menteeName = $booking->mentee ? trim(($booking->mentee->f_name ?? '').' '.($booking->mentee->l_name ?? '')) : null;
                $isPaid = $booking->mentor_payout_status === 'paid';
            @endphp
            <tr>
                <td>{{ $menteeName ?: ('Mentee #'.$booking->mentee_user_id) }}</td>
                <td>{{ $booking->completed_at ? $booking->completed_at->format('d M Y') : '—' }}</td>
                <td>
                    @if($booking->session_number)
                        Session {{ $booking->session_number }}@if($booking->total_sessions)/{{ $booking->total_sessions }}@endif
                    @else
                        —
                    @endif
                </td>
                <td class="num">{{ $fmt($booking->mentor_net) }}</td>
                <td>
                    @if($isPaid)
                        <span class="badge-paid">Paid</span>
                    @else
                        <span class="badge-pending">Pending</span>
                    @endif
                </td>
                <td>{{ $booking->mentor_paid_at ? $booking->mentor_paid_at->format('d M Y, h:i A') : '—' }}</td>
                <td>
                    @if($isPaid)
                        {{ ucfirst(str_replace('_', ' ', $booking->mentor_payout_method ?: 'upi')) }}
                        @if($booking->mentor_payout_reference)
                            <br><span style="color:#777;">Ref: {{ $booking->mentor_payout_reference }}</span>
                        @endif
                    @else
                        —
                    @endif
                </td>
                <td>{{ $booking->mentor_paid_by_admin_id ? ($adminNames[$booking->mentor_paid_by_admin_id] ?? ('Admin #'.$booking->mentor_paid_by_admin_id)) : '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="color:#777;">No completed sessions with a payout amount yet for this mentor.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="stm-footer">
        {{ $company['footer_text'] ?? ($company['brand_name'].' — '.$company['legal_name']) }}<br>
        This statement is generated directly from MentorKhoj's live payout records and reflects the exact date each session happened and the exact date each payment was recorded, for end-to-end reconciliation between platform and mentor.<br>
        Visit <a href="{{ $mentorkhojUrl }}/" style="color:{{ $brandColor }};font-weight:600;">{{ $mentorkhojUrl }}/</a><br>
        GSTIN: {{ $company['gstin'] ?? '' }} | {{ $company['phone'] ?? '' }} | {{ $company['email'] ?? '' }}
    </div>
</div>
