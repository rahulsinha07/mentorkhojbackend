<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqQuestionFlag;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Minimal content CMS for PYQ: exams -> subjects -> topics -> papers ->
 * questions. Built for manual pilot-content entry (a handful of papers),
 * not bulk import -- that comes later once the data shape is proven.
 */
class PyqAdminController extends Controller
{
    public function index(): View
    {
        $exams = Exam::query()
            ->orderBy('sort_order')
            ->with(['subjects' => function ($q) {
                $q->orderBy('sort_order')->with(['topics' => function ($t) {
                    $t->orderBy('sort_order');
                }]);
            }])
            ->with(['papers' => function ($q) {
                $q->orderByDesc('year');
            }])
            ->withCount('papers')
            ->get();

        $flags = PyqQuestionFlag::query()
            ->with(['question', 'mentor'])
            ->where('status', 'open')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('admin-views.pyq.index', compact('exams', 'flags'));
    }

    public function storeExam(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'slug' => 'required|string|max:64|alpha_dash|unique:exams,slug',
        ]);

        Exam::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'is_enabled' => true,
            'sort_order' => Exam::query()->max('sort_order') + 1,
        ]);

        Toastr::success(translate('Exam added'));

        return back();
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'name' => 'required|string|max:64',
        ]);

        PyqSubject::create([
            'exam_id' => $validated['exam_id'],
            'name' => $validated['name'],
            'sort_order' => PyqSubject::where('exam_id', $validated['exam_id'])->max('sort_order') + 1,
        ]);

        Toastr::success(translate('Subject added'));

        return back();
    }

    public function storeTopic(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pyq_subject_id' => 'required|integer|exists:pyq_subjects,id',
            'name' => 'required|string|max:128',
        ]);

        PyqTopic::create([
            'pyq_subject_id' => $validated['pyq_subject_id'],
            'name' => $validated['name'],
            'sort_order' => PyqTopic::where('pyq_subject_id', $validated['pyq_subject_id'])->max('sort_order') + 1,
        ]);

        Toastr::success(translate('Topic added'));

        return back();
    }

    public function storePaper(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'year' => 'required|integer|min:1990|max:2100',
            'session_label' => 'nullable|string|max:64',
            'title' => 'required|string|max:191',
            'source_pdf' => 'nullable|file|mimes:pdf|max:51200',
        ]);

        $paper = PyqPaper::create([
            'exam_id' => $validated['exam_id'],
            'year' => $validated['year'],
            'session_label' => $validated['session_label'] ?? null,
            'title' => $validated['title'],
        ]);

        if ($request->hasFile('source_pdf')) {
            $path = $request->file('source_pdf')->storeAs(
                "pyq_papers/{$validated['exam_id']}",
                "paper-{$paper->id}-" . Str::random(8) . '.pdf',
                'local'
            );
            $paper->update(['source_file_path' => $path]);
        }

        Toastr::success(translate('Paper added'));

        return back();
    }

    public function paperQuestions(int $paperId): View
    {
        $paper = PyqPaper::with('exam')->findOrFail($paperId);
        $subjects = PyqSubject::where('exam_id', $paper->exam_id)->orderBy('sort_order')->with('topics')->get();
        $questions = PyqQuestion::where('pyq_paper_id', $paperId)
            ->with(['subject', 'topic'])
            ->orderBy('question_number')
            ->get();

        return view('admin-views.pyq.paper-questions', compact('paper', 'subjects', 'questions'));
    }

    public function storeQuestion(Request $request, int $paperId): RedirectResponse
    {
        $paper = PyqPaper::findOrFail($paperId);

        $validated = $request->validate([
            'pyq_subject_id' => 'required|integer|exists:pyq_subjects,id',
            'pyq_topic_id' => 'required|integer|exists:pyq_topics,id',
            'question_number' => 'nullable|integer|min:1',
            'question_text' => 'required|string',
            'options' => 'nullable|array',
            'options.*' => 'nullable|string|max:1000',
            'correct_answer' => 'nullable|string|max:255',
            'explanation' => 'nullable|string',
            'marks' => 'nullable|numeric|min:0|max:100',
            'difficulty' => 'nullable|in:easy,medium,hard',
        ]);

        $options = array_values(array_filter($validated['options'] ?? [], fn ($o) => trim((string) $o) !== ''));

        PyqQuestion::create([
            'pyq_paper_id' => $paper->id,
            'pyq_subject_id' => $validated['pyq_subject_id'],
            'pyq_topic_id' => $validated['pyq_topic_id'],
            'question_number' => $validated['question_number'] ?? null,
            'question_text' => $validated['question_text'],
            'options' => empty($options) ? null : $options,
            'correct_answer' => $validated['correct_answer'] ?? null,
            'explanation' => $validated['explanation'] ?? null,
            'marks' => $validated['marks'] ?? null,
            'difficulty' => $validated['difficulty'] ?? null,
        ]);

        Toastr::success(translate('Question added'));

        return back();
    }

    public function destroyQuestion(int $paperId, int $questionId): RedirectResponse
    {
        PyqQuestion::where('pyq_paper_id', $paperId)->where('id', $questionId)->delete();

        Toastr::success(translate('Question removed'));

        return back();
    }

    /**
     * CSV columns: subject, topic, question_number, question_text, option_a,
     * option_b, option_c, option_d, correct_answer, marks, difficulty,
     * explanation. subject/topic are matched by name (case/whitespace
     * insensitive) against the paper's exam -- they must already exist in
     * the taxonomy; rows that don't match are reported as errors rather than
     * silently creating new topics. Re-uploading the same CSV is safe: rows
     * are firstOrCreate'd on (paper, topic, question_text), same as the
     * content seeders.
     */
    public function bulkImportQuestions(Request $request, int $paperId): RedirectResponse
    {
        $paper = PyqPaper::findOrFail($paperId);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            Toastr::error(translate('CSV file is empty'));
            return back();
        }

        $columns = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $index = array_flip($columns);

        $required = ['subject', 'topic', 'question_text'];
        $missing = array_diff($required, array_keys($index));
        if (!empty($missing)) {
            fclose($handle);
            Toastr::error(translate('Missing required CSV column(s): ') . implode(', ', $missing));
            return back();
        }

        $subjectCache = [];
        $topicCache = [];
        $imported = 0;
        $duplicates = 0;
        $errors = [];
        $rowNumber = 1; // header was row 1

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // skip blank lines
            }

            $get = fn (string $col) => isset($index[$col], $row[$index[$col]]) ? trim((string) $row[$index[$col]]) : '';

            $subjectName = $get('subject');
            $topicName = $get('topic');
            $questionText = $get('question_text');

            if ($subjectName === '' || $topicName === '' || $questionText === '') {
                $errors[] = "Row {$rowNumber}: subject, topic, and question_text are required";
                continue;
            }

            $subjectKey = strtolower($subjectName);
            if (!isset($subjectCache[$subjectKey])) {
                $subjectCache[$subjectKey] = PyqSubject::where('exam_id', $paper->exam_id)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$subjectKey])
                    ->first();
            }
            $subject = $subjectCache[$subjectKey];
            if (!$subject) {
                $errors[] = "Row {$rowNumber}: subject \"{$subjectName}\" not found for this exam";
                continue;
            }

            $topicKey = $subject->id . '|' . strtolower($topicName);
            if (!isset($topicCache[$topicKey])) {
                $topicCache[$topicKey] = PyqTopic::where('pyq_subject_id', $subject->id)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($topicName)])
                    ->first();
            }
            $topic = $topicCache[$topicKey];
            if (!$topic) {
                $errors[] = "Row {$rowNumber}: topic \"{$topicName}\" not found under subject \"{$subjectName}\"";
                continue;
            }

            $options = array_values(array_filter(
                [$get('option_a'), $get('option_b'), $get('option_c'), $get('option_d')],
                fn ($o) => $o !== ''
            ));

            $difficulty = strtolower($get('difficulty'));
            if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
                $difficulty = null;
            }

            $marksRaw = $get('marks');
            $questionNumberRaw = $get('question_number');

            $question = PyqQuestion::firstOrCreate(
                [
                    'pyq_paper_id' => $paper->id,
                    'pyq_topic_id' => $topic->id,
                    'question_text' => $questionText,
                ],
                [
                    'pyq_subject_id' => $subject->id,
                    'question_number' => $questionNumberRaw !== '' ? (int) $questionNumberRaw : null,
                    'options' => empty($options) ? null : $options,
                    'correct_answer' => $get('correct_answer') ?: null,
                    'explanation' => $get('explanation') ?: null,
                    'marks' => $marksRaw !== '' ? (float) $marksRaw : null,
                    'difficulty' => $difficulty,
                ]
            );

            if ($question->wasRecentlyCreated) {
                $imported++;
            } else {
                $duplicates++;
            }
        }
        fclose($handle);

        $summary = "{$imported} question(s) imported";
        if ($duplicates > 0) {
            $summary .= ", {$duplicates} already existed (skipped)";
        }
        if (!empty($errors)) {
            $summary .= ', ' . count($errors) . ' row(s) had errors';
        }
        $errors ? Toastr::warning($summary) : Toastr::success($summary);

        return back()->with('pyq_import_errors', $errors);
    }

    public function bulkImportTemplate(int $paperId): Response
    {
        $paper = PyqPaper::findOrFail($paperId);
        $subject = PyqSubject::where('exam_id', $paper->exam_id)->orderBy('sort_order')->with('topics')->first();
        $topic = $subject?->topics->first();

        $header = ['subject', 'topic', 'question_number', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'marks', 'difficulty', 'explanation'];
        $example = [
            $subject->name ?? 'Physics',
            $topic->name ?? 'Kinematics',
            '1',
            'Example question text goes here',
            'Option A',
            'Option B',
            'Option C',
            'Option D',
            'Option A',
            '4',
            'medium',
            'Optional explanation',
        ];

        $out = fopen('php://temp', 'r+');
        fputcsv($out, $header);
        fputcsv($out, $example);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="pyq-questions-template.csv"',
        ]);
    }

    public function resolveFlag(int $flagId): RedirectResponse
    {
        $flag = PyqQuestionFlag::findOrFail($flagId);
        $flag->update([
            'status' => 'resolved',
            'resolved_by_admin_id' => auth('admin')->id(),
            'resolved_at' => now(),
        ]);

        Toastr::success(translate('Flag resolved'));

        return back();
    }
}
