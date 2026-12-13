@extends('layouts.admin.app')

@section('title', 'Student Follow-ups')

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/order.png') }}" class="w--24" alt="">
                </span>
                <span>Student Follow-ups</span>
            </h1>
            <div>
                <a href="{{ route('admin.mentor-payouts.index') }}" class="btn btn-sm btn-outline-secondary">
                    Mentor Payouts
                </a>
                <a href="{{ route('admin.session-packs.index') }}" class="btn btn-sm btn-outline-secondary">
                    Session Packs
                </a>
            </div>
        </div>

        <p class="text-muted small mb-3">
            Every student with at least one completed session, sorted so whoever is most overdue for a check-in is at the top. Click WhatsApp to open a pre-filled check-in message (rate your mentor, how's your prep going, any concerns) — it opens in a new tab and marks this student as followed up today.
        </p>

        <div class="row">
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Active students</small>
                        <h4 class="mb-0">{{ $totalPairs }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <small class="text-muted">Never followed up</small>
                        <h4 class="mb-0">{{ $neverFollowedUp }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card h-100 border-danger">
                    <div class="card-body">
                        <small class="text-muted">Overdue (7+ days / never)</small>
                        <h4 class="mb-0 text-danger">{{ $overdue }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <form method="get" class="form-inline mb-3">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm mr-2"
                   placeholder="Search mentor or student name / phone" style="min-width: 280px;">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.student-followups.index') }}" class="btn btn-sm btn-outline-secondary ml-2">Clear</a>
            @endif
        </form>

        @if(empty($mentors))
            <div class="card">
                <div class="card-body text-center p-5">
                    <h5 class="mb-1">No active students yet</h5>
                    <p class="text-muted mb-0">Students with at least one completed session will show up here.</p>
                </div>
            </div>
        @else
            @foreach($mentors as $mentorId => $m)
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
                            <span class="badge badge-soft-info badge-pill ml-2">{{ count($m['students']) }} student(s)</span>
                        </div>
                    </summary>
                    <div class="card-body table-responsive">
                        <table class="table table-sm">
                            <thead>
                            <tr>
                                <th>Student</th>
                                <th>Phone</th>
                                <th class="text-center">Sessions</th>
                                <th>Last session</th>
                                <th>Last pack added</th>
                                <th>Last followed up</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($m['students'] as $menteeId => $s)
                                @php
                                    $studentName = $s['mentee'] ? trim(($s['mentee']->f_name ?? '') . ' ' . ($s['mentee']->l_name ?? '')) : ('#' . $menteeId);
                                    $followedUp = $s['followed_up_at'];
                                    $isOverdue = !$followedUp || $followedUp->lt(now()->subDays(7));
                                    $hasPhone = !empty($s['mentee']->phone);
                                @endphp
                                <tr>
                                    <td>
                                        @if($s['mentee'])
                                            <a href="{{ route('admin.customer.view', $menteeId) }}">{{ $studentName ?: ('#' . $menteeId) }}</a>
                                        @else
                                            Student #{{ $menteeId }}
                                        @endif
                                    </td>
                                    <td>{{ $s['mentee']->phone ?? '—' }}</td>
                                    <td class="text-center">{{ $s['sessions_completed'] }}</td>
                                    <td>{{ $s['last_session_at'] ? $s['last_session_at']->format('d M Y') : '—' }}</td>
                                    <td>{{ $s['last_pack_added_at'] ? $s['last_pack_added_at']->format('d M Y') : '—' }}</td>
                                    <td>
                                        @if($followedUp)
                                            <span class="badge {{ $isOverdue ? 'badge-soft-warning' : 'badge-soft-success' }}">
                                                {{ $followedUp->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="badge badge-soft-danger">Never</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($hasPhone)
                                            <a href="{{ route('admin.student-followups.whatsapp', [$mentorId, $menteeId]) }}"
                                               target="_blank" rel="noopener"
                                               class="btn btn-sm btn-success">
                                                <i class="tio-chat"></i> WhatsApp
                                            </a>
                                            <a href="{{ route('admin.student-followups.whatsapp-renewal', [$mentorId, $menteeId]) }}"
                                               target="_blank" rel="noopener"
                                               class="btn btn-sm btn-outline-warning"
                                               title="Send a WhatsApp reminder to renew next month's pack">
                                                <i class="tio-renew"></i> Renewal Reminder
                                            </a>
                                        @else
                                            <span class="text-muted small" title="No phone number saved for this student">No phone</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endforeach
        @endif
    </div>
@endsection
