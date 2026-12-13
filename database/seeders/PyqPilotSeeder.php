<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * Pilot content for the PYQ feature: one exam (IIT/JEE), one subject
 * (Physics), a handful of topics, two years of papers, and a small set
 * of PLACEHOLDER questions -- enough to exercise the full admin-grant ->
 * student-heatmap pipeline locally before real content is sourced.
 *
 * Every question below is clearly a placeholder, not a real IIT/JEE
 * question -- swap these for real, admin-entered content once sourced.
 */
class PyqPilotSeeder extends Seeder
{
    public function run(): void
    {
        $exams = [
            ['name' => 'IIT / JEE', 'slug' => 'iit-jee', 'sort_order' => 1],
            ['name' => 'NEET', 'slug' => 'neet', 'sort_order' => 2],
            ['name' => 'Others', 'slug' => 'others', 'sort_order' => 3],
        ];
        foreach ($exams as $examData) {
            Exam::firstOrCreate(['slug' => $examData['slug']], [
                'name' => $examData['name'],
                'is_enabled' => true,
                'sort_order' => $examData['sort_order'],
            ]);
        }

        $iitJee = Exam::where('slug', 'iit-jee')->first();

        $physics = PyqSubject::firstOrCreate(
            ['exam_id' => $iitJee->id, 'name' => 'Physics'],
            ['sort_order' => 1]
        );

        $topicNames = ['Kinematics', 'Laws of Motion', 'Thermodynamics', 'Electrostatics', 'Optics'];
        $topics = [];
        foreach ($topicNames as $i => $name) {
            $topics[$name] = PyqTopic::firstOrCreate(
                ['pyq_subject_id' => $physics->id, 'name' => $name],
                ['sort_order' => $i + 1]
            );
        }

        $years = [2025, 2024];
        $papers = [];
        foreach ($years as $year) {
            $papers[$year] = PyqPaper::firstOrCreate(
                ['exam_id' => $iitJee->id, 'year' => $year, 'session_label' => null],
                ['title' => "JEE Main {$year} — Physics (Placeholder)"]
            );
        }

        // [year][topic] => [placeholder question texts]
        $placeholderQuestions = [
            2025 => [
                'Kinematics' => [
                    'A ball is thrown vertically upward with speed v0. Find the placeholder time to reach maximum height.',
                    'A car accelerates uniformly from rest. Placeholder: find distance covered in the first n seconds.',
                ],
                'Laws of Motion' => [
                    'Placeholder: a block on a frictionless incline — find the acceleration.',
                ],
                'Thermodynamics' => [
                    'Placeholder: an ideal gas undergoes an isothermal process — find the work done.',
                    'Placeholder: efficiency of a Carnot engine operating between two given temperatures.',
                ],
                'Electrostatics' => [
                    'Placeholder: two point charges separated by distance r — find the electrostatic force.',
                ],
            ],
            2024 => [
                'Kinematics' => [
                    'Placeholder: projectile motion — find the range for a given launch angle and speed.',
                ],
                'Laws of Motion' => [
                    'Placeholder: two blocks connected by a string over a pulley — find the tension.',
                    'Placeholder: circular motion — find the minimum speed at the top of a vertical loop.',
                ],
                'Optics' => [
                    'Placeholder: a convex lens forms a real image — find the image distance.',
                    'Placeholder: Young\'s double slit experiment — find the fringe width.',
                    'Placeholder: total internal reflection — find the critical angle for a given refractive index.',
                ],
                'Electrostatics' => [
                    'Placeholder: electric field due to a uniformly charged sphere at an external point.',
                ],
            ],
        ];

        foreach ($placeholderQuestions as $year => $byTopic) {
            $paper = $papers[$year];
            $questionNumber = 1;
            foreach ($byTopic as $topicName => $texts) {
                $topic = $topics[$topicName];
                foreach ($texts as $text) {
                    PyqQuestion::firstOrCreate(
                        [
                            'pyq_paper_id' => $paper->id,
                            'pyq_topic_id' => $topic->id,
                            'question_text' => $text,
                        ],
                        [
                            'pyq_subject_id' => $physics->id,
                            'question_number' => $questionNumber,
                            'options' => ['Option A (placeholder)', 'Option B (placeholder)', 'Option C (placeholder)', 'Option D (placeholder)'],
                            'correct_answer' => 'Option A (placeholder)',
                            'explanation' => 'Placeholder explanation — replace with the real solution once sourced.',
                            'marks' => 4,
                            'difficulty' => 'medium',
                        ]
                    );
                    $questionNumber++;
                }
            }
        }
    }
}
