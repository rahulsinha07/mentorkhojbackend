<?php

namespace App\Http\Controllers\Api\V1\Mentor;

use App\Http\Controllers\Controller;
use App\Model\Mentor\Mentor;
use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqQuestionFlag;
use App\Model\Pyq\PyqSubject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mentor-side PYQ reading + flagging. Mentors get a single blanket
 * pyq_access_enabled flag (admin-granted on the mentor's edit page) rather
 * than the per-exam, time-limited access students get -- they're reviewing
 * content for accuracy, not studying for one exam.
 */
class MentorPyqController extends Controller
{
    public function exams(Request $request): JsonResponse
    {
        $mentor = $this->currentMentor($request);
        $hasAccess = (bool) ($mentor?->pyq_access_enabled);

        $exams = Exam::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Exam $exam) => [
                'id' => $exam->id,
                'slug' => $exam->slug,
                'name' => $exam->name,
                'has_access' => $hasAccess,
            ]);

        return response()->json(['exams' => $exams]);
    }

    public function papers(Request $request, string $slug): JsonResponse
    {
        $exam = Exam::where('slug', $slug)->where('is_enabled', true)->firstOrFail();
        $this->authorizeAccess($request);

        $papers = PyqPaper::where('exam_id', $exam->id)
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

    public function paperFile(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $paper = PyqPaper::with('exam')->findOrFail($id);
        $this->authorizeAccess($request);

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
        $this->authorizeAccess($request);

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
        $this->authorizeAccess($request);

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
        $this->authorizeAccess($request);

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

    public function flagQuestion(Request $request, int $id): JsonResponse
    {
        $mentor = $this->currentMentor($request);
        if (!$mentor || !$mentor->pyq_access_enabled) {
            abort(403, 'PYQ validator access required.');
        }

        $question = PyqQuestion::findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|in:wrong_answer,typo,wrong_topic,other',
            'note' => 'nullable|string|max:2000',
        ]);

        $flag = PyqQuestionFlag::create([
            'pyq_question_id' => $question->id,
            'mentor_id' => $mentor->id,
            'reason' => $validated['reason'],
            'note' => $validated['note'] ?? null,
            'status' => 'open',
        ]);

        return response()->json(['flag' => ['id' => $flag->id, 'status' => $flag->status]], 201);
    }

    private function currentMentor(Request $request): ?Mentor
    {
        return Mentor::where('user_id', $request->user()->id)->first();
    }

    private function authorizeAccess(Request $request): void
    {
        $mentor = $this->currentMentor($request);
        if (!$mentor || !$mentor->pyq_access_enabled) {
            abort(403, 'PYQ validator access required.');
        }
    }
}
