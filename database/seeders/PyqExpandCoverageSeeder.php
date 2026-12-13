<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * PyqPilotSeeder/PyqSyllabusSeeder only ever placed placeholder questions in
 * 2 years (2024/2025) per subject, so the Section-wise heatmap looked thin
 * next to the Year-wise tab, which already lists 4-6 real years of papers.
 * This seeder widens coverage to a full ~6-year window for every exam
 * already in the system, reusing whatever subjects/topics exist (it doesn't
 * define its own taxonomy) and reusing the existing "(Placeholder)" synthetic
 * paper per year pattern -- it never touches the real imported papers.
 *
 * All questions added here are PLACEHOLDER content, same disclosure as the
 * seeders above -- swap for real, sourced/tagged questions once available.
 */
class PyqExpandCoverageSeeder extends Seeder
{
    /** Skip roughly 1 in 4 topic x year combinations so the grid isn't a
     *  perfectly uniform block -- closer to how real year-to-year paper
     *  coverage actually looks. */
    private function skip(int $topicIndex, int $yearIndex): bool
    {
        return ($topicIndex + $yearIndex) % 4 === 3;
    }

    public function run(): void
    {
        $iitJee = Exam::where('slug', 'iit-jee')->first();
        $neet = Exam::where('slug', 'neet')->first();
        $upsc = Exam::where('slug', 'upsc')->first();

        if ($iitJee) {
            $this->expandSubjectPlaceholders($iitJee, [2020, 2021, 2022, 2023], 'JEE Main', 'iit-jee');
        }

        if ($neet) {
            $this->expandSubjectPlaceholders($neet, [2020, 2021, 2022, 2023], 'NEET', 'neet');
        }

        if ($upsc) {
            $this->expandUpsc($upsc);
        }
    }

    /** @param int[] $newYears years not yet covered by any placeholder questions for this exam */
    private function expandSubjectPlaceholders(Exam $exam, array $newYears, string $paperTitlePrefix, string $examKey): void
    {
        $papers = [];
        foreach ($newYears as $year) {
            $papers[$year] = PyqPaper::firstOrCreate(
                ['exam_id' => $exam->id, 'year' => $year, 'session_label' => null],
                ['title' => "{$paperTitlePrefix} {$year} (Placeholder)"]
            );
        }

        $subjects = PyqSubject::where('exam_id', $exam->id)->orderBy('sort_order')->get();
        $questionNumber = 500;

        foreach ($subjects as $subject) {
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->orderBy('sort_order')->get();

            foreach ($topics as $topicIndex => $topic) {
                foreach ($newYears as $yearIndex => $year) {
                    if ($this->skip($topicIndex, $yearIndex)) {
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

    private function expandUpsc(Exam $upsc): void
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
        $questionNumber = 6000;

        foreach (['Prelims — General Studies', 'Prelims — CSAT'] as $subjectName) {
            $subject = $subjects[$subjectName] ?? null;
            if (!$subject) {
                continue;
            }
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->orderBy('sort_order')->get();

            foreach ($topics as $topicIndex => $topic) {
                foreach ($prelimsYears as $yearIndex => $year) {
                    if ($this->skip($topicIndex, $yearIndex)) {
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
            $topics = PyqTopic::where('pyq_subject_id', $subject->id)->orderBy('sort_order')->get();

            foreach ($topics as $topicIndex => $topic) {
                foreach ($mainsYears as $yearIndex => $year) {
                    if ($this->skip($topicIndex, $yearIndex)) {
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
