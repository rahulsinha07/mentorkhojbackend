@extends('layouts.admin.app')

@section('title', 'Mentor Payouts')

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/order.png') }}" class="w--24" alt="">
                </span>
                <span>Mentor Payouts</span>
            </h1>
            <div>
                <a href="{{ route('admin.session-packs.index') }}" class="btn btn-sm btn-outline-secondary">
                    Session Packs
                </a>
                <a href="{{ route('admin.earnings.index') }}" class="btn btn-sm btn-outline-secondary">
                    Earnings
                </a>
            </div>
        </div>

        <p class="text-muted small mb-3">
            Every completed session whose mentor hasn't been paid yet, grouped by mentor and then by mentee so you can clear a whole combination in one click. Once you mark a session paid here it drops off this page for good — nothing left to track week to week.
        </p>

        {{-- Grand total --}}
        <div class="row">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Pending sessions</small>
                        <h4 class="mb-0">{{ $grandTotal['count'] }}</h4>
                        <small class="text-muted">{{ $mentorsPendingCount }} mentor(s)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Student paid, incl. GST</small>
                        <h4 class="mb-0">{{ Helpers::set_symbol($grandTotal['student_paid']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Platform fee — already yours</small>
                        <h4 class="mb-0">{{ Helpers::set_symbol($grandTotal['platform_fee']) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card h-100 border-danger">
                    <div class="card-body">
                        <small class="text-muted">Owed to mentors — not yet paid</small>
                        <h4 class="mb-0 text-danger">{{ Helpers::set_symbol($grandTotal['mentor_net']) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <form method="get" class="form-inline mb-3">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm mr-2"
                   placeholder="Search mentor or mentee name / phone" style="min-width: 280px;">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.mentor-payouts.index') }}" class="btn btn-sm btn-outline-secondary ml-2">Clear</a>
            @endif
        </form>

        @if(empty($mentors))
            <div class="card">
                <div class="card-body text-center p-5">
                    <h5 class="mb-1">All caught up</h5>
                    <p class="text-muted mb-0">No completed session has an unpaid mentor payout right now.</p>
                </div>
            </div>
        @else
            @foreach($mentors as $mentorId => $m)
                @php
                    $allIdsForMentor = collect($m['combos'])->flatMap(fn ($c) => collect($c['bookings'])->pluck('booking.id'))->implode(',');
                @endphp
                <details class="card mb-3" open>
                    <summary class="card-header d-flex flex-wrap align-items-center justify-content-between" style="cursor: pointer;">
                        <div>
                            <strong>
                                @if($m['mentor'])
                                    <a href="{{ route('admin.mentor.edit', $mentorId) }}">{{ $m['mentor']->display_name ?? ('#' . $mentorId) }}</a>
                                @else
                                    Mentor #{{ $mentorId }}
                                @endif
                            </strong>
                            <span class="badge badge-soft-warning badge-pill ml-2">{{ $m['count'] }} session(s)</span>
                            <a href="{{ route('admin.mentor-payouts.history', $mentorId) }}" class="btn btn-sm btn-outline-info ml-2" title="Full payout history &amp; earnings trend for this mentor">
                                <i class="tio-chart-bar-1-outlined"></i> Payment history
                            </a>
                        </div>
                        <div class="text-right">
                            <span class="text-muted small d-block">Owed</span>
                            <span class="h5 mb-0 text-danger">{{ Helpers::set_symbol($m['mentor_net']) }}</span>
                            @if(optional(optional($m['mentor'])->user)->phone)
                                @include('admin-views.partials._whatsapp-web-btn', [
                                    'url' => route('admin.mentor-payouts.whatsapp-all', ['mentor_id' => $mentorId]),
                                    'class' => 'mt-1',
                                    'title' => 'Send one consolidated WhatsApp message covering every mentee this mentor is owed for',
                                    'label' => 'WhatsApp all',
                                ])
                            @endif
                        </div>
                    </summary>
                    <div class="card-body">
                        <form method="post" action="{{ route('admin.mentor-payouts.mark-paid') }}" class="form-inline mb-3"
                              onsubmit="return confirm('Mark ALL {{ $m['count'] }} pending session(s) for this mentor as paid?');">
                            @csrf
                            <input type="hidden" name="booking_ids" value="{{ $allIdsForMentor }}">
                            <input type="text" name="reference" class="form-control form-control-sm mr-2" placeholder="Reference (optional)">
                            <select name="method" class="form-control form-control-sm mr-2">
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="cash">Cash</option>
                                <option value="other">Other</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-success">
                                Mark all {{ $m['count'] }} paid for this mentor
                            </button>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                <tr>
                                    <th>Mentee</th>
                                    <th class="text-center">Sessions</th>
                                    <th class="text-right">Student paid</th>
                                    <th class="text-right">GST</th>
                                    <th class="text-right">Platform fee</th>
                                    <th class="text-right">Owed to mentor</th>
                                    <th>Dates</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($m['combos'] as $menteeId => $c)
                                    @php
                                        $comboIds = collect($c['bookings'])->pluck('booking.id')->implode(',');
                                        $menteeName = $c['mentee'] ? trim(($c['mentee']->f_name ?? '') . ' ' . ($c['mentee']->l_name ?? '')) : ('#' . $menteeId);
                                    @endphp
                                    <tr>
                                        <td>
                                            @if($c['mentee'])
                                                <a href="{{ route('admin.customer.view', $menteeId) }}">{{ $menteeName ?: ('#' . $menteeId) }}</a>
                                            @else
                                                Mentee #{{ $menteeId }}
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $c['count'] }}</td>
                                        <td class="text-right">{{ Helpers::set_symbol($c['student_paid']) }}</td>
                                        <td class="text-right">{{ Helpers::set_symbol($c['tax']) }}</td>
                                        <td class="text-right">{{ Helpers::set_symbol($c['platform_fee']) }}</td>
                                        <td class="text-right font-weight-bold text-danger">{{ Helpers::set_symbol($c['mentor_net']) }}</td>
                                        <td>
                                            <details>
                                                <summary class="text-muted small" style="cursor: pointer;">View</summary>
                                                <ul class="list-unstyled small mb-0 mt-1">
                                                    @foreach($c['bookings'] as $row)
                                                        <li>
                                                            #{{ $row['booking']->id }} —
                                                            {{ $row['booking']->completed_at ? $row['booking']->completed_at->format('d M Y') : '—' }}
                                                            ({{ Helpers::set_symbol($row['mentor_net']) }})
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap align-items-center">
                                                @if($c['mentee'] && optional(optional($m['mentor'])->user)->phone)
                                                    @include('admin-views.partials._whatsapp-web-btn', [
                                                        'url' => route('admin.mentor-payouts.whatsapp', ['mentor_id' => $mentorId, 'mentee_id' => $menteeId]),
                                                        'class' => 'mr-1',
                                                        'title' => 'Send payout breakdown to mentor on WhatsApp',
                                                        'label' => 'WhatsApp',
                                                    ])
                                                @endif
                                                <form method="post" action="{{ route('admin.mentor-payouts.mark-paid') }}" class="form-inline"
                                                      onsubmit="return confirm('Mark {{ $c['count'] }} session(s) with this mentee as paid?');">
                                                    @csrf
                                                    <input type="hidden" name="booking_ids" value="{{ $comboIds }}">
                                                    <input type="hidden" name="method" value="upi">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                                        Mark paid
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>
            @endforeach
        @endif

        @if($needsCompletion->isNotEmpty())
            <div class="card mt-4">
                <div class="card-header border-0">
                    <h5 class="mb-0">Sessions past their scheduled time, not yet marked complete</h5>
                    <small class="text-muted">If one of these already happened (and you may have already paid the mentor outside the app), mark it complete here — it will then show up above for payout tracking if still unpaid.</small>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead>
                        <tr>
                            <th>Mentor</th>
                            <th>Mentee</th>
                            <th>Service</th>
                            <th>Scheduled</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($needsCompletion as $booking)
                            <tr>
                                <td>{{ $booking->mentor->display_name ?? '—' }}</td>
                                <td>{{ $booking->mentee ? trim(($booking->mentee->f_name ?? '') . ' ' . ($booking->mentee->l_name ?? '')) : '—' }}</td>
                                <td>{{ $booking->service->title ?? '—' }}</td>
                                <td>
                                    @if($booking->scheduled_at)
                                        {{ $booking->scheduled_at->format('d M Y, h:i A') }}
                                    @elseif($booking->preferred_date)
                                        {{ \Carbon\Carbon::parse($booking->preferred_date)->format('d M Y') }} {{ $booking->preferred_time }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><span class="badge badge-soft-info">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span></td>
                                <td>
                                    <form method="post" action="{{ route('admin.session-packs.toggle-complete', $booking->id) }}" class="d-inline"
                                          onsubmit="return confirm('Mark this session complete?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Mark complete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
