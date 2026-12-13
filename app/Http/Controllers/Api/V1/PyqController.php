<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\PyqAccessLogic;
use App\Http\Controllers\Controller;
use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\StudentPyqAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PyqController extends Controller
{
    public function exams(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $exams = Exam::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Exam $exam) use ($userId) {
                return [
                    'id' => $exam->id,
                    'slug' => $exam->slug,
                    'name' => $exam->name,
                    'has_access' => PyqAccessLogic::hasAccess($userId, $exam->id),
                ];
            });

        return response()->json(['exams' => $exams]);
    }

    public function papers(Request $request, string $slug): JsonResponse
    {
        $exam = Exam::where('slug', $slug)->where('is_enabled', true)->firstOrFail();
        $this->authorizeAccess($request, $exam);

        $papers = PyqPaper::where('exam_id', $exam->id)
            // Synthetic "(Placeholder)" papers only exist to hold seeded
            // heatmap-coverage questions -- they aren't real exam papers, so
            // keep them out of the Year-wise list (the heatmap still reads
            // from them regardless of what shows here).
            ->where('title', 'not like', '%(Placeholder)%')
            ->orderByDesc('year')
            ->get(['id', 'year', 'session_label', 'title', 'source_file_path'])
            ->map(fn (PyqPaper $p) => [
                'id' => $p->id,
                'year' => $p->year,
                'session_label' => $p->session_label,
                'title' => $p->title,
                'has_file' => (bool) $p->source_file_path,
            ]);

        return response()->json(['papers' => $papers]);
    }

    /**
     * Streams a paper's PDF inline, never as an attachment, from storage
     * that is never reachable by a public URL -- this and the access check
     * are the real controls; nothing server-side can stop a determined user
     * from saving bytes their browser already received (see the frontend
     * viewer for the view-only UI that discourages it in the common case).
     */
    public function paperFile(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $paper = PyqPaper::with('exam')->findOrFail($id);
        $this->authorizeAccess($request, $paper->exam);

        if (!$paper->source_file_path || !Storage::disk('local')->exists($paper->source_file_path)) {
            return response()->json(['errors' => [['message' => 'File not available for this paper yet']]], 404);
        }

        return Storage::disk('local')->response($paper->source_file_path, 'paper.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="paper.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function heatmap(Request $request, string $slug): JsonResponse
    {
        $exam = Exam::where('slug', $slug)->where('is_enabled', true)->firstOrFail();
        $this->authorizeAccess($request, $exam);

        $subjectId = $request->query('subject_id');
        $subjects = PyqSubject::where('exam_id', $exam->id)->orderBy('sort_order')->get(['id', 'name']);

        $effectiveSubjectId = $subjectId ?: $subjects->first()?->id;

        $cells = [];
        if ($effectiveSubjectId) {
            $cells = PyqQuestion::query()
                ->join('pyq_papers', 'pyq_papers.id', '=', 'pyq_questions.pyq_paper_id')
                ->join('pyq_topics', 'pyq_topics.id', '=', 'pyq_questions.pyq_topic_id')
                ->where('pyq_questions.pyq_subject_id', $effectiveSubjectId)
                ->selectRaw('pyq_questions.pyq_topic_id as topic_id, pyq_topics.name as topic_name, pyq_papers.year as year, count(*) as question_count')
                ->groupBy('pyq_questions.pyq_topic_id', 'pyq_topics.name', 'pyq_papers.year')
                ->orderBy('pyq_topics.sort_order')
                ->get();
        }

        return response()->json([
            'subjects' => $subjects,
            'subject_id' => $effectiveSubjectId,
            'cells' => $cells,
        ]);
    }

    public function questions(Request $request, string $slug): JsonResponse
    {
        $exam = Exam::where('slug', $slug)->where('is_enabled', true)->firstOrFail();
        $this->authorizeAccess($request, $exam);

        $validated = $request->validate([
            'topic_id' => 'required|integer|exists:pyq_topics,id',
            'year' => 'required|integer',
        ]);

        $questions = PyqQuestion::query()
            ->join('pyq_papers', 'pyq_papers.id', '=', 'pyq_questions.pyq_paper_id')
            ->where('pyq_questions.pyq_topic_id', $validated['topic_id'])
            ->where('pyq_papers.year', $validated['year'])
            ->where('pyq_papers.exam_id', $exam->id)
            ->orderBy('pyq_questions.question_number')
            ->select('pyq_questions.id', 'pyq_questions.question_number', 'pyq_questions.question_text', 'pyq_questions.marks', 'pyq_questions.difficulty')
            ->get();

        return response()->json(['questions' => $questions]);
    }

    public function questionDetail(Request $request, int $id): JsonResponse
    {
        $question = PyqQuestion::with(['paper.exam', 'subject', 'topic'])->findOrFail($id);
        $this->authorizeAccess($request, $question->paper->exam);

        return response()->json([
            'question' => [
                'id' => $question->id,
                'question_number' => $question->question_number,
                'question_text' => $question->question_text,
                'question_image_path' => $question->question_image_path,
                'options' => $question->options,
                'correct_answer' => $question->correct_answer,
                'explanation' => $question->explanation,
                'marks' => $question->marks,
                'difficulty' => $question->difficulty,
                'subject' => $question->subject?->name,
                'topic' => $question->topic?->name,
                'year' => $question->paper?->year,
            ],
        ]);
    }

    private function authorizeAccess(Request $request, Exam $exam): void
    {
        $userId = (int) $request->user()->id;
        if (!PyqAccessLogic::hasAccess($userId, $exam->id)) {
            abort(403, 'PYQ access required for this exam.');
        }
    }
}
