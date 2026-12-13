<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('admin-views.pyq.index', compact('exams'));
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
}
