<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * The earlier expansion seeders deliberately skipped ~1 in 4 topic x year
 * combinations to avoid a perfectly uniform-looking grid. The user asked
 * for every cell to have at least one question -- a complete grid, no gaps
 * -- so this seeder tops up every (subject, topic, year) combination that
 * is still at zero, for every exam already in the system. It's a pure
 * gap-filler: it never touches a cell that already has a question.
 *
 * All added questions are PLACEHOLDER content, same disclosure as every
 * other PYQ seeder -- swap for real, sourced/tagged questions once available.
 */
class PyqFillHeatmapGapsSeeder extends Seeder
{
    public function run(): void
    {
        $iitJee = Exam::where('slug', 'iit-jee')->first();
        $neet = Exam::where('slug', 'neet')->first();
        $upsc = Exam::where('slug', 'upsc')->first();

        if ($iitJee) {
            $this->fillExam($iitJee, [2020, 2021, 2022, 2023, 2024, 2025], 'JEE Main', 'iit-jee');
        }
        if ($neet) {
            $this->fillExam($neet, [2020, 2021, 2022, 2023, 2024, 2025], 'NEET', 'neet');
        }
        if ($upsc) {
            $this->fillUpsc($upsc);
        }
    }

    /** @param int[] $years */
    private function fillExam(Exam $exam, array $years, string $titlePrefix, string $examKey): void
    {
        $papers = [];
        foreach ($years as $year) {
            $papers[$year] = PyqPaper::firstOrCreate(
                ['exam_id' => $exam->id, 'year' => $year, 'session_label' => null],
                ['title' => "{$titlePrefix} {$year} (Placeholder)"]
            );
        }

        $subjects = PyqSubject::where('exam_id', $exam->id)->get();
        $questionNumber = 9000;

        foreach ($subjects as $subject) {
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->get();

            foreach ($topics as $topic) {
                $existingYears = PyqQuestion::where('pyq_topic_id', $topic->id)
                    ->join('pyq_papers', 'pyq_papers.id', '=', 'pyq_questions.pyq_paper_id')
                    ->where('pyq_papers.exam_id', $exam->id)
                    ->pluck('pyq_papers.year')
                    ->unique()
                    ->all();

                foreach ($years as $year) {
                    if (in_array($year, $existingYears, true)) {
                        continue;
                    }

                    $paper = $papers[$year];
                    $text = "Placeholder {$examKey} {$subject->name} question on \"{$topic->name}\" ({$year}) — replace with a real sourced/tagged question.";

                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => $text,
                        ],
                        [
                            'pyq_subject_id' => $subject->id,
                            'question_number' => $questionNumber++,
                            'options' => ['Option A (placeholder)', 'Option B (placeholder)', 'Option C (placeholder)', 'Option D (placeholder)'],
                            'correct_answer' => 'Option A (placeholder)',
                            'explanation' => 'Placeholder explanation — replace with the real solution once sourced.',
                            'marks' => 4,
                            'difficulty' => 'medium',
                        ]
                    );
                }
            }
        }
    }

    private function fillUpsc(Exam $upsc): void
    {
        $prelimsYears = [2023, 2022, 2021, 2020, 2019, 2016];
        $mainsYears = [2023, 2022, 2021, 2020, 2019, 2018];

        $papers = [];
        foreach ($prelimsYears as $year) {
            $papers["prelims-$year"] = PyqPaper::where('exam_id', $upsc->id)
                ->where('year', $year)->where('session_label', 'Prelims')->first();
        }
        foreach ($mainsYears as $year) {
            $papers["mains-$year"] = PyqPaper::where('exam_id', $upsc->id)
                ->where('year', $year)->where('session_label', 'Mains')->first();
        }

        $subjects = PyqSubject::where('exam_id', $upsc->id)->get()->keyBy('name');
        $questionNumber = 9500;

        foreach (['Prelims — General Studies', 'Prelims — CSAT'] as $subjectName) {
            $subject = $subjects[$subjectName] ?? null;
            if (!$subject) {
                continue;
            }
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->get();

            foreach ($topics as $topic) {
                $existingYears = PyqQuestion::where('pyq_topic_id', $topic->id)
                    ->join('pyq_papers', 'pyq_papers.id', '=', 'pyq_questions.pyq_paper_id')
                    ->where('pyq_papers.session_label', 'Prelims')
                    ->pluck('pyq_papers.year')
                    ->unique()
                    ->all();

                foreach ($prelimsYears as $year) {
                    if (in_array($year, $existingYears, true)) {
                        continue;
                    }
                    $paper = $papers["prelims-$year"] ?? null;
                    if (!$paper) {
                        continue;
                    }

                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => "Placeholder UPSC Prelims question on \"{$topic->name}\" ({$year}) — replace with a real transcribed question.",
                        ],
                        [
                            'pyq_subject_id' => $subject->id,
                            'question_number' => $questionNumber++,
                            'options' => ['Option A (placeholder)', 'Option B (placeholder)', 'Option C (placeholder)', 'Option D (placeholder)'],
                            'correct_answer' => 'Option A (placeholder)',
                            'explanation' => 'Placeholder explanation — replace with the real solution once transcribed.',
                            'marks' => 2,
                            'difficulty' => 'medium',
                        ]
                    );
                }
            }
        }

        foreach (['Mains — GS Paper I', 'Mains — GS Paper II', 'Mains — GS Paper III', 'Mains — GS Paper IV', 'Essay'] as $subjectName) {
            $subject = $subjects[$subjectName] ?? null;
            if (!$subject) {
                continue;
            }
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->get();

            foreach ($topics as $topic) {
                $existingYears = PyqQuestion::where('pyq_topic_id', $topic->id)
                    ->join('pyq_papers', 'pyq_papers.id', '=', 'pyq_questions.pyq_paper_id')
                    ->where('pyq_papers.session_label', 'Mains')
                    ->pluck('pyq_papers.year')
                    ->unique()
                    ->all();

                foreach ($mainsYears as $year) {
                    if (in_array($year, $existingYears, true)) {
                        continue;
                    }
                    $paper = $papers["mains-$year"] ?? null;
                    if (!$paper) {
                        continue;
                    }

                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => "Placeholder UPSC Mains question on \"{$topic->name}\" ({$year}) — replace with a real transcribed question.",
                        ],
                        [
                            'pyq_subject_id' => $subject->id,
                            'question_number' => $questionNumber++,
                            'options' => null,
                            'correct_answer' => null,
                            'explanation' => 'Placeholder model answer — replace once transcribed.',
                            'marks' => 10,
                            'difficulty' => 'medium',
                        ]
                    );
                }
            }
        }
    }
}
