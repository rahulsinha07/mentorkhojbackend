<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * IIT/JEE Physics was only ever seeded with PyqPilotSeeder's original 5
 * pilot topics (Kinematics, Laws of Motion, Thermodynamics, Electrostatics,
 * Optics) -- Chemistry and Mathematics got the full syllabus from
 * PyqSyllabusSeeder, so Physics looked thin by comparison. This fills in the
 * rest of the standard JEE Main Physics syllabus (also fixing topic
 * ordering to match the real syllabus sequence) and seeds PLACEHOLDER
 * questions across the same 2020-2025 window used everywhere else, for the
 * newly added topics only -- the original 5 already have full-range
 * coverage from PyqPilotSeeder + PyqExpandCoverageSeeder and are left as-is
 * to avoid double-seeding them.
 */
class PyqJeePhysicsSyllabusSeeder extends Seeder
{
    private const ALREADY_COVERED = ['Kinematics', 'Laws of Motion', 'Thermodynamics', 'Electrostatics', 'Optics'];

    private function skip(int $topicIndex, int $yearIndex): bool
    {
        return ($topicIndex + $yearIndex) % 4 === 3;
    }

    public function run(): void
    {
        $iitJee = Exam::where('slug', 'iit-jee')->firstOrFail();
        $subject = PyqSubject::where('exam_id', $iitJee->id)->where('name', 'Physics')->firstOrFail();

        $topicNames = $this->jeePhysicsTopics();
        $topics = [];
        foreach ($topicNames as $i => $name) {
            // updateOrCreate (not firstOrCreate) so the 5 pre-existing
            // topics also get corrected sort_order matching real syllabus order.
            $topics[$name] = PyqTopic::updateOrCreate(
                ['pyq_subject_id' => $subject->id, 'name' => $name],
                ['sort_order' => $i + 1]
            );
        }

        $years = [2020, 2021, 2022, 2023, 2024, 2025];
        $papers = [];
        foreach ($years as $year) {
            $papers[$year] = PyqPaper::firstOrCreate(
                ['exam_id' => $iitJee->id, 'year' => $year, 'session_label' => null],
                ['title' => "JEE Main {$year} (Placeholder)"]
            );
        }

        $questionNumber = 2000;
        foreach ($topicNames as $topicIndex => $topicName) {
            if (in_array($topicName, self::ALREADY_COVERED, true)) {
                continue;
            }

            $topic = $topics[$topicName];
            foreach ($years as $yearIndex => $year) {
                if ($this->skip($topicIndex, $yearIndex)) {
                    continue;
                }

                $paper = $papers[$year];
                $text = "Placeholder iit-jee Physics question on \"{$topicName}\" ({$year}) — replace with a real sourced/tagged question.";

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

    private function jeePhysicsTopics(): array
    {
        return [
            'Physics and Measurement',
            'Kinematics',
            'Laws of Motion',
            'Work, Energy and Power',
            'Rotational Motion',
            'Gravitation',
            'Properties of Solids and Liquids',
            'Thermodynamics',
            'Kinetic Theory of Gases',
            'Oscillations and Waves',
            'Electrostatics',
            'Current Electricity',
            'Magnetic Effects of Current and Magnetism',
            'Electromagnetic Induction and Alternating Currents',
            'Electromagnetic Waves',
            'Optics',
            'Dual Nature of Matter and Radiation',
            'Atoms and Nuclei',
            'Electronic Devices',
            'Experimental Skills',
        ];
    }
}
