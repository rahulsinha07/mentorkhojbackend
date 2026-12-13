@extends('layouts.admin.app')

@section('title', 'PYQ content')

@section('content')
    <div class="content container-fluid">
        <div class="d-print-none pb-2">
            <div class="page-header border-bottom">
                <h1 class="page-header-title">PYQ content</h1>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Mentor-flagged questions</h5>
                <span class="badge badge-soft-secondary">{{ $flags->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-borderless table-thead-bordered table-nowrap card-table mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>Question</th>
                        <th>Mentor</th>
                        <th>Reason</th>
                        <th>Note</th>
                        <th>Flagged</th>
                        <th class="text-right">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($flags as $flag)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($flag->question->question_text ?? '—', 80) }}</td>
                            <td>{{ $flag->mentor->display_name ?? '—' }}</td>
                            <td><span class="badge badge-soft-warning">{{ str_replace('_', ' ', $flag->reason) }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($flag->note ?? '', 60) ?: '—' }}</td>
                            <td>{{ $flag->created_at?->format('d M Y') }}</td>
                            <td class="text-right">
                                <form method="post" action="{{ route('admin.pyq.flags.resolve', $flag->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-soft-success">Resolve</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center p-3 text-muted">No open flags</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Add exam</h5></div>
            <div class="card-body">
                <form method="post" action="{{ route('admin.pyq.exams.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-5">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. IIT / JEE" required>
                    </div>
                    <div class="col-md-5">
                        <label>Slug</label>
                        <input type="text" name="slug" class="form-control" placeholder="e.g. iit-jee" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn--primary btn-block">Add</button>
                    </div>
                </form>
            </div>
        </div>

        @forelse($exams as $exam)
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">{{ $exam->name }} <span class="badge badge-soft-secondary">{{ $exam->slug }}</span></h5>
                    <span class="badge badge-soft-info">{{ $exam->papers_count }} paper(s)</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Subjects &amp; topics</h6>
                            @forelse($exam->subjects as $subject)
                                <div class="mb-2">
                                    <strong>{{ $subject->name }}</strong>
                                    <div class="pl-3 small text-muted">
                                        {{ $subject->topics->pluck('name')->implode(', ') ?: 'No topics yet' }}
                                    </div>
                                    <form method="post" action="{{ route('admin.pyq.topics.store') }}" class="d-flex gap-2 mt-1">
                                        @csrf
                                        <input type="hidden" name="pyq_subject_id" value="{{ $subject->id }}">
                                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Add topic">
                                        <button type="submit" class="btn btn-xs btn-soft-info">Add</button>
                                    </form>
                                </div>
                            @empty
                                <p class="text-muted small">No subjects yet.</p>
                            @endforelse
                            <form method="post" action="{{ route('admin.pyq.subjects.store') }}" class="d-flex gap-2 mt-2">
                                @csrf
                                <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                                <input type="text" name="name" class="form-control form-control-sm" placeholder="Add subject (e.g. Physics)">
                                <button type="submit" class="btn btn-xs btn--primary">Add subject</button>
                            </form>
                        </div>

                        <div class="col-md-6">
                            <h6>Papers</h6>
                            <table class="table table-sm table-borderless">
                                <tbody>
                                @forelse($exam->papers as $paper)
                                    <tr>
                                        <td>{{ $paper->year }}{{ $paper->session_label ? ' · '.$paper->session_label : '' }}</td>
                                        <td>
                                            {{ $paper->title }}
                                            @if($paper->source_file_path)
                                                <span class="badge badge-soft-success">PDF</span>
                                            @else
                                                <span class="badge badge-soft-secondary">No PDF</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.pyq.papers.questions', $paper->id) }}" class="btn btn-xs btn-soft-primary">Questions</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted small">No papers yet.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                            <form method="post" action="{{ route('admin.pyq.papers.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-2">
                                @csrf
                                <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                                <div class="col-3">
                                    <input type="number" name="year" class="form-control form-control-sm" placeholder="Year" required>
                                </div>
                                <div class="col-4">
                                    <input type="text" name="session_label" class="form-control form-control-sm" placeholder="Session (optional)">
                                </div>
                                <div class="col-5">
                                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Title" required>
                                </div>
                                <div class="col-12">
                                    <label class="small text-muted mb-1">PDF (optional — can be added later)</label>
                                    <input type="file" name="source_pdf" accept="application/pdf" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-xs btn--primary">Add paper</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">No exams yet. Add one above.</p>
        @endforelse
    </div>
@endsection
