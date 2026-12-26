@extends('layouts.admin.app')

@section('title', 'Payout History — '.($mentor->display_name ?? ('#'.$mentor->id)))

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/order.png') }}" class="w--24" alt="">
                </span>
                <span>{{ $mentor->display_name ?? ('Mentor #'.$mentor->id) }} — Payout History</span>
            </h1>
            <div>
                <a href="{{ route('admin.mentor-payouts.index') }}" class="btn btn-sm btn-outline-secondary">
                    &larr; All mentor payouts
                </a>
                <a href="{{ route('admin.mentor.edit', $mentor->id) }}" class="btn btn-sm btn-outline-secondary">
                    Edit mentor
                </a>
                <a href="{{ route('admin.mentor-payouts.history.pdf', $mentor->id) }}" class="btn btn-sm btn-outline-primary" title="Download this statement as a PDF">
                    <i class="tio-download-to"></i> Download PDF
                </a>
                @if(optional($mentor->user)->phone)
                    <a href="{{ route('admin.mentor-payouts.history.whatsapp', $mentor->id) }}" class="btn btn-sm btn-outline-success" title="Send this statement PDF to the mentor on WhatsApp">
                        <i class="tio-whatsapp"></i> Send PDF on WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <p class="text-muted small mb-3">
            Every completed session that counts toward this mentor's earnings — paid or still pending — one row each, with the exact session date, pack progress, and (once paid) the payment date/time, method, reference and which admin recorded it. Use this to check a "I wasn't paid" claim against a precise record instead of the pending-payouts list alone.
        </p>

        <div class="row">
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Total earned (all time)</small>
                        <h4 class="mb-0">{{ Helpers::set_symbol($totalEarned) }}</h4>
                        <small class="text-muted">{{ $bookings->count() }} completed session(s)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100 border-success">
                    <div class="card-body">
                        <small class="text-muted">Paid out so far</small>
                        <h4 class="mb-0 text-success">{{ Helpers::set_symbol($totalPaid) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100 {{ $totalPending > 0 ? 'border-danger' : '' }}">
                    <div class="card-body">
                        <small class="text-muted">Still pending</small>
                        <h4 class="mb-0 {{ $totalPending > 0 ? 'text-danger' : '' }}">{{ Helpers::set_symbol($totalPending) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header border-0">
                <h5 class="mb-0">Monthly trend (last 12 months)</h5>
                <small class="text-muted">Earned = sessions completed that month. Paid out = payouts actually recorded that month — these can differ in either direction. The "Why they differ" column below is computed fresh from this mentor's own records every time this page loads, so it never goes stale as more payouts are recorded.</small>
            </div>
            <div class="card-body">
                <div id="mentor-payout-history-chart" style="min-height: 320px;"></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless table-thead-bordered table-nowrap card-table">
                    <thead class="thead-light">
                    <tr>
                        <th>Month</th>
                        <th class="text-right">Earned</th>
                        <th class="text-right">Paid out</th>
                        <th>Why they differ</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($months as $i => $m)
                        @php $monthHasActivity = (($earnedSeries[$i] ?? 0) > 0) || (($paidSeries[$i] ?? 0) > 0); @endphp
                        <tr>
                            <td>{{ $m }}</td>
                            <td class="text-right">{{ Helpers::set_symbol($earnedSeries[$i] ?? 0) }}</td>
                            <td class="text-right">{{ Helpers::set_symbol($paidSeries[$i] ?? 0) }}</td>
                            <td class="small text-muted">{{ $monthHasActivity ? ($monthlyNotes[$i] ?? '—') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-0">
                <h5 class="mb-0">Session-by-session ledger</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless table-thead-bordered table-nowrap card-table">
                    <thead class="thead-light">
                    <tr>
                        <th>Mentee</th>
                        <th>Session</th>
                        <th class="text-right">Amount owed</th>
                        <th>Status</th>
                        <th>Paid on</th>
                        <th>Method / Reference</th>
                        <th>Marked by</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $menteeName = $booking->mentee ? trim(($booking->mentee->f_name ?? '').' '.($booking->mentee->l_name ?? '')) : null;
                            $isPaid = $booking->mentor_payout_status === 'paid';
                        @endphp
                        <tr>
                            <td>
                                @if($booking->mentee)
                                    <a href="{{ route('admin.customer.view', $booking->mentee_user_id) }}">{{ $menteeName ?: ('#'.$booking->mentee_user_id) }}</a>
                                @else
                                    Mentee #{{ $booking->mentee_user_id }}
                                @endif
                            </td>
                            <td>
                                {{ $booking->completed_at ? $booking->completed_at->format('d M Y') : '—' }}
                                @if($booking->session_number)
                                    <span class="badge badge-soft-secondary">Session {{ $booking->session_number }}@if($booking->total_sessions)/{{ $booking->total_sessions }}@endif</span>
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">{{ Helpers::set_symbol((float) $booking->mentor_net) }}</td>
                            <td>
                                @if($isPaid)
                                    <span class="badge badge-soft-success">Paid</span>
                                @else
                                    <span class="badge badge-soft-warning">Pending</span>
                                @endif
                            </td>
                            <td class="small">
                                {{ $booking->mentor_paid_at ? $booking->mentor_paid_at->format('d M Y, h:i A') : '—' }}
                            </td>
                            <td class="small">
                                @if($isPaid)
                                    {{ ucfirst(str_replace('_', ' ', $booking->mentor_payout_method ?: 'upi')) }}
                                    @if($booking->mentor_payout_reference)
                                        <div class="text-muted">Ref: {{ $booking->mentor_payout_reference }}</div>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">
                                {{ $booking->mentor_paid_by_admin_id ? ($adminNames[$booking->mentor_paid_by_admin_id] ?? ('Admin #'.$booking->mentor_paid_by_admin_id)) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted">No completed sessions with a payout amount yet for this mentor.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{asset('/public/assets/admin/js/apex-charts/apexcharts.js')}}"></script>
@endpush

@push('script_2')
    <script>
        "use strict";
        var mentorPayoutHistoryChartOptions = {
            series: [
                { name: 'Earned', data: @json($earnedSeries) },
                { name: 'Paid out', data: @json($paidSeries) }
            ],
            chart: {
                height: 320,
                type: 'bar',
                toolbar: { show: false },
            },
            plotOptions: {
                bar: { columnWidth: '55%' }
            },
            dataLabels: { enabled: false },
            colors: ['#2c7be5', '#00b274'],
            xaxis: { categories: @json($months) },
            grid: {
                show: true,
                padding: { bottom: 0 },
                borderColor: "#d9e7ef",
                strokeDashArray: 7,
                xaxis: { lines: { show: true } }
            },
            yaxis: { tickAmount: 4 }
        };
        var mentorPayoutHistoryChart = new ApexCharts(document.querySelector("#mentor-payout-history-chart"), mentorPayoutHistoryChartOptions);
        mentorPayoutHistoryChart.render();
    </script>
@endpush
