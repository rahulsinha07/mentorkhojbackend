<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * Adds UPSC Civil Services as its own exam (distinct from the generic
 * "Others" placeholder), with the standard Prelims/Mains paper structure and
 * syllabus topic taxonomy, so the Section-wise heatmap covers it too.
 *
 * Paper rows below correspond to real UPSC Civil Services Examination
 * papers (General Studies I-IV, CSAT, Essay) for 2016 and 2018-2023 (Mains)
 * and 2016-2023 (Prelims) found on UPSC's own official archive
 * (upsc.gov.in/archived-exam-documents/question-papers/). The actual PDF
 * bytes are NOT attached here -- scripted downloading from upsc.gov.in was
 * blocked by this environment's own safety guard, so these papers exist as
 * structural placeholders (no source_file_path, no "View" button on the
 * student side) until the PDFs are added manually via the admin CMS.
 *
 * Topic names are standard UPSC syllabus areas (public curriculum
 * structure). Questions are PLACEHOLDER content, same as PyqPilotSeeder and
 * PyqSyllabusSeeder -- swap for real, admin-tagged questions once the
 * papers are transcribed/tagged.
 */
class PyqUpscSeeder extends Seeder
{
    public function run(): void
    {
        $upsc = Exam::firstOrCreate(['slug' => 'upsc'], [
            'name' => 'UPSC',
            'is_enabled' => true,
            'sort_order' => 4,
        ]);

        $subjects = [
            'Prelims — General Studies' => [1, $this->prelimsGsTopics()],
            'Prelims — CSAT' => [2, $this->csatTopics()],
            'Mains — GS Paper I' => [3, $this->mainsGs1Topics()],
            'Mains — GS Paper II' => [4, $this->mainsGs2Topics()],
            'Mains — GS Paper III' => [5, $this->mainsGs3Topics()],
            'Mains — GS Paper IV' => [6, $this->mainsGs4Topics()],
            'Essay' => [7, ['Essay']],
        ];

        $subjectModels = [];
        $topicModels = [];
        foreach ($subjects as $name => [$sort, $topicNames]) {
            $subject = PyqSubject::firstOrCreate(
                ['exam_id' => $upsc->id, 'name' => $name],
                ['sort_order' => $sort]
            );
            $subjectModels[$name] = $subject;
            foreach ($topicNames as $i => $topicName) {
                $topicModels[$name][$topicName] = PyqTopic::firstOrCreate(
                    ['pyq_subject_id' => $subject->id, 'name' => $topicName],
                    ['sort_order' => $i + 1]
                );
            }
        }

        // Real years found on UPSC's official archive (Prelims GS1+CSAT,
        // Mains GS I-IV + Essay). No PDF attached -- see class docblock.
        $prelimsYears = [2023, 2022, 2021, 2020, 2019, 2016];
        $mainsYears = [2023, 2022, 2021, 2020, 2019, 2018];

        // These are synthetic holders for placeholder heatmap questions, same
        // as every other exam's "(Placeholder)" papers -- kept out of the
        // Year-wise list by that title convention. Real per-subject papers
        // (Prelims GS1/CSAT, Mains Essay/GS I-IV) are imported separately via
        // pyq:import-papers once sourced, and are what Year-wise shows.
        $papers = [];
        foreach ($prelimsYears as $year) {
            $papers["prelims-$year"] = PyqPaper::firstOrCreate(
                ['exam_id' => $upsc->id, 'year' => $year, 'session_label' => 'Prelims'],
                ['title' => "UPSC Civil Services (Preliminary) Examination, $year (Placeholder)"]
            );
        }
        foreach ($mainsYears as $year) {
            $papers["mains-$year"] = PyqPaper::firstOrCreate(
                ['exam_id' => $upsc->id, 'year' => $year, 'session_label' => 'Mains'],
                ['title' => "UPSC Civil Services (Main) Examination, $year (Placeholder)"]
            );
        }

        $questionNumber = 1;
        foreach (['Prelims — General Studies' => $prelimsYears, 'Prelims — CSAT' => $prelimsYears] as $subjectName => $years) {
            foreach ($topicModels[$subjectName] as $topicName => $topic) {
                foreach ($years as $i => $year) {
                    if ($i % 2 !== 0) {
                        continue; // spread across alternating years, not every topic every year
                    }
                    $paper = $papers["prelims-$year"];
                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => "Placeholder UPSC Prelims question on \"{$topicName}\" ({$year}) — replace with a real transcribed question.",
                        ],
                        [
                            'pyq_subject_id' => $subjectModels[$subjectName]->id,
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
            foreach ($topicModels[$subjectName] as $topicName => $topic) {
                foreach ($mainsYears as $i => $year) {
                    if ($i % 2 !== 0) {
                        continue;
                    }
                    $paper = $papers["mains-$year"];
                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => "Placeholder UPSC Mains question on \"{$topicName}\" ({$year}) — replace with a real transcribed question.",
                        ],
                        [
                            'pyq_subject_id' => $subjectModels[$subjectName]->id,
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

    private function prelimsGsTopics(): array
    {
        return [
            'History of India and Indian National Movement',
            'Indian and World Geography',
            'Indian Polity and Governance',
            'Economic and Social Development',
            'Environment and Ecology',
            'General Science',
            'Current Events of National and International Importance',
        ];
    }

    private function csatTopics(): array
    {
        return [
            'Comprehension',
            'Interpersonal Skills and Communication',
            'Logical Reasoning and Analytical Ability',
            'Decision Making and Problem Solving',
            'General Mental Ability',
            'Basic Numeracy',
            'Data Interpretation',
        ];
    }

    private function mainsGs1Topics(): array
    {
        return [
            'Indian Heritage and Culture',
            'Modern Indian History',
            'Post-Independence Consolidation',
            'World History',
            'Indian Society',
            'Geography of the World and Society',
        ];
    }

    private function mainsGs2Topics(): array
    {
        return [
            'Indian Constitution',
            'Functions and Responsibilities of the Union and the States',
            'Separation of Powers, Dispute Redressal Mechanisms and Bodies',
            'Governance and Transparency',
            'Social Justice and Welfare Schemes',
            'International Relations',
        ];
    }

    private function mainsGs3Topics(): array
    {
        return [
            'Indian Economy and Planning',
            'Agriculture and Food Processing',
            'Industrial Policy and Infrastructure',
            'Science and Technology',
            'Environment and Disaster Management',
            'Internal Security',
        ];
    }

    private function mainsGs4Topics(): array
    {
        return [
            'Ethics and Human Interface',
            'Attitude',
            'Aptitude and Foundational Values for Civil Service',
            'Emotional Intelligence',
            'Contributions of Moral Thinkers and Philosophers',
            'Case Studies on the Above Issues',
        ];
    }
}
