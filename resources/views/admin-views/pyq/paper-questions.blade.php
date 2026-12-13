@extends('layouts.admin.app')

@section('title', 'Paper questions')

@section('content')
    <div class="content container-fluid">
        <div class="d-print-none pb-2">
            <div class="page-header border-bottom">
                <h1 class="page-header-title">{{ $paper->exam->name }} — {{ $paper->year }}{{ $paper->session_label ? ' · '.$paper->session_label : '' }}</h1>
                <a href="{{ route('admin.pyq.index') }}">&larr; Back to PYQ content</a>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Add question</h5></div>
            <div class="card-body">
                <form method="post" action="{{ route('admin.pyq.papers.questions.store', $paper->id) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Subject</label>
                                <select name="pyq_subject_id" id="questionSubjectSelect" class="form-control" required>
                                    <option value="">Select subject</option>
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject->id }}" data-topics="{{ $subject->topics->map(fn($t) => ['id' => $t->id, 'name' => $t->name])->toJson() }}">{{ $subject->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Topic</label>
                                <select name="pyq_topic_id" id="questionTopicSelect" class="form-control" required>
                                    <option value="">Select subject first</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Q. number</label>
                                <input type="number" name="question_number" class="form-control" min="1">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Marks</label>
                                <input type="number" step="0.5" name="marks" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Question text</label>
                        <textarea name="question_text" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-3"><input type="text" name="options[]" class="form-control mb-2" placeholder="Option A"></div>
                        <div class="col-md-3"><input type="text" name="options[]" class="form-control mb-2" placeholder="Option B"></div>
                        <div class="col-md-3"><input type="text" name="options[]" class="form-control mb-2" placeholder="Option C"></div>
                        <div class="col-md-3"><input type="text" name="options[]" class="form-control mb-2" placeholder="Option D"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Correct answer</label>
                                <input type="text" name="correct_answer" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Difficulty</label>
                                <select name="difficulty" class="form-control">
                                    <option value="">—</option>
                                    <option value="easy">Easy</option>
                                    <option value="medium">Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Explanation (optional)</label>
                        <textarea name="explanation" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn--primary">Add question</button>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title mb-0">Bulk import questions (CSV)</h5></div>
            <div class="card-body">
                <p class="text-muted mb-2">
                    Columns: <code>subject, topic, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks, difficulty, explanation</code>.
                    Subject/topic must match names already set up for this exam. Re-uploading the same file is safe — duplicate rows are skipped.
                </p>
                <a href="{{ route('admin.pyq.papers.questions.bulk-template', $paper->id) }}" class="d-inline-block mb-3">Download CSV template</a>
                @if (session('pyq_import_errors') && count(session('pyq_import_errors')) > 0)
                    <div class="alert alert-soft-warning">
                        <strong>{{ count(session('pyq_import_errors')) }} row(s) skipped:</strong>
                        <ul class="mb-0">
                            @foreach(session('pyq_import_errors') as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form method="post" action="{{ route('admin.pyq.papers.questions.bulk-import', $paper->id) }}" enctype="multipart/form-data" class="form-inline">
                    @csrf
                    <input type="file" name="csv_file" accept=".csv,text/csv" class="form-control mr-2" required>
                    <button type="submit" class="btn btn--primary">Import</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">Questions <span class="badge badge-soft-secondary">{{ $questions->count() }}</span></h5></div>
            <div class="table-responsive">
                <table class="table table-borderless table-thead-bordered table-nowrap card-table mb-0">
                    <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Subject / Topic</th>
                        <th>Question</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($questions as $question)
                        <tr>
                            <td>{{ $question->question_number ?? '—' }}</td>
                            <td>{{ $question->subject?->name }} / {{ $question->topic?->name }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($question->question_text, 120) }}</td>
                            <td class="text-center">
                                <form method="post" action="{{ route('admin.pyq.papers.questions.destroy', [$paper->id, $question->id]) }}" onsubmit="return confirm('Remove this question?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-soft-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center p-3 text-muted">No questions added yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('questionSubjectSelect').addEventListener('change', function () {
            var topics = JSON.parse(this.selectedOptions[0]?.dataset.topics || '[]');
            var topicSelect = document.getElementById('questionTopicSelect');
            topicSelect.innerHTML = '<option value="">Select topic</option>';
            topics.forEach(function (t) {
                var opt = document.createElement('option');
                opt.value = t.id;
                opt.textContent = t.name;
                topicSelect.appendChild(opt);
            });
        });
    </script>
@endsection
