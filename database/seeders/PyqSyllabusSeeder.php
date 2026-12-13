<?php

namespace Database\Seeders;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use App\Model\Pyq\PyqQuestion;
use App\Model\Pyq\PyqSubject;
use App\Model\Pyq\PyqTopic;
use Illuminate\Database\Seeder;

/**
 * Fills in the rest of the syllabus taxonomy PyqPilotSeeder left out: it only
 * seeded one subject (Physics) for one exam. This adds Chemistry and
 * Mathematics for IIT/JEE, and Physics/Chemistry/Biology for NEET, each with
 * the standard chapter-level topic list — so the Section-wise heatmap has
 * every subject to pick from, not just Physics.
 *
 * Topic names are standard JEE Main / NEET syllabus chapter titles (public
 * curriculum structure, not sourced from any copyrighted paper). A handful
 * of PLACEHOLDER questions are seeded per topic across two years purely so
 * the heatmap renders non-trivial coverage — swap these for real,
 * admin-entered or admin-imported questions once sourced.
 */
class PyqSyllabusSeeder extends Seeder
{
    public function run(): void
    {
        $iitJee = Exam::where('slug', 'iit-jee')->firstOrFail();
        $neet = Exam::where('slug', 'neet')->firstOrFail();

        // Rename the pilot's physics-only placeholder papers now that they'll
        // carry questions from every subject.
        PyqPaper::where('exam_id', $iitJee->id)
            ->where('title', 'like', '%— Physics (Placeholder)')
            ->get()
            ->each(fn (PyqPaper $p) => $p->update(['title' => "JEE Main {$p->year} (Placeholder)"]));

        $this->seedSubject($iitJee, 'Chemistry', 2, $this->jeeChemistryTopics(), 'jee');
        $this->seedSubject($iitJee, 'Mathematics', 3, $this->jeeMathsTopics(), 'jee');

        $neetPapers = $this->ensurePapers($neet, [2025, 2024], fn ($year) => "NEET {$year} (Placeholder)");

        $this->seedSubject($neet, 'Physics', 1, $this->neetPhysicsTopics(), 'neet', $neetPapers);
        $this->seedSubject($neet, 'Chemistry', 2, $this->neetChemistryTopics(), 'neet', $neetPapers);
        $this->seedSubject($neet, 'Biology', 3, $this->neetBiologyTopics(), 'neet', $neetPapers);
    }

    /**
     * @param  string[]  $topicNames
     * @param  array<int, PyqPaper>|null  $papers  reuse existing papers (e.g. NEET's), or null to use/create the exam's own 2025/2024 pair
     */
    private function seedSubject(Exam $exam, string $name, int $sortOrder, array $topicNames, string $examKey, ?array $papers = null): void
    {
        $subject = PyqSubject::firstOrCreate(
            ['exam_id' => $exam->id, 'name' => $name],
            ['sort_order' => $sortOrder]
        );

        $topics = [];
        foreach ($topicNames as $i => $topicName) {
            $topics[$topicName] = PyqTopic::firstOrCreate(
                ['pyq_subject_id' => $subject->id, 'name' => $topicName],
                ['sort_order' => $i + 1]
            );
        }

        $papers ??= $this->ensurePapers($exam, [2025, 2024], fn ($year) => "JEE Main {$year} (Placeholder)");

        // Spread 1-2 placeholder questions per topic across the two years so
        // every topic shows up somewhere on the heatmap.
        $questionNumber = 1;
        foreach ($topicNames as $i => $topicName) {
            $topic = $topics[$topicName];
            $year = $i % 2 === 0 ? 2025 : 2024;
            $paper = $papers[$year];

            $text = "Placeholder {$examKey} {$name} question on \"{$topicName}\" — replace with a real sourced/tagged question.";

            PyqQuestion::firstOrCreate(
                [
                    'pyq_paper_id' => $paper->id,
                    'pyq_topic_id' => $topic->id,
                    'question_text' => $text,
                ],
                [
                    'pyq_subject_id' => $subject->id,
                    'question_number' => $questionNumber,
                    'options' => ['Option A (placeholder)', 'Option B (placeholder)', 'Option C (placeholder)', 'Option D (placeholder)'],
                    'correct_answer' => 'Option A (placeholder)',
                    'explanation' => 'Placeholder explanation — replace with the real solution once sourced.',
                    'marks' => 4,
                    'difficulty' => 'medium',
                ]
            );
            $questionNumber++;

            // A second question in the other year for every third topic, so
            // the heatmap isn't perfectly uniform (closer to how real paper
            // coverage looks — some topics tested more than once).
            if ($i % 3 === 0) {
                $otherYear = $year === 2025 ? 2024 : 2025;
                $otherPaper = $papers[$otherYear];
                PyqQuestion::firstOrCreate(
                    [
                        'pyq_paper_id' => $otherPaper->id,
                        'pyq_topic_id' => $topic->id,
                        'question_text' => $text . ' (second)',
                    ],
                    [
                        'pyq_subject_id' => $subject->id,
                        'question_number' => $questionNumber,
                        'options' => ['Option A (placeholder)', 'Option B (placeholder)', 'Option C (placeholder)', 'Option D (placeholder)'],
                        'correct_answer' => 'Option B (placeholder)',
                        'explanation' => 'Placeholder explanation — replace with the real solution once sourced.',
                        'marks' => 4,
                        'difficulty' => 'medium',
                    ]
                );
                $questionNumber++;
            }
        }
    }

    /**
     * @param  int[]  $years
     * @return array<int, PyqPaper>
     */
    private function ensurePapers(Exam $exam, array $years, \Closure $title): array
    {
        $papers = [];
        foreach ($years as $year) {
            $papers[$year] = PyqPaper::firstOrCreate(
                ['exam_id' => $exam->id, 'year' => $year, 'session_label' => null],
                ['title' => $title($year)]
            );
        }

        return $papers;
    }

    private function jeeChemistryTopics(): array
    {
        return [
            'Some Basic Concepts in Chemistry',
            'States of Matter',
            'Atomic Structure',
            'Chemical Bonding and Molecular Structure',
            'Chemical Thermodynamics',
            'Solutions',
            'Equilibrium',
            'Redox Reactions and Electrochemistry',
            'Chemical Kinetics',
            'Surface Chemistry',
            'Classification of Elements and Periodicity',
            'General Principles of Metallurgy',
            'Hydrogen',
            's-Block Elements',
            'p-Block Elements',
            'd- and f-Block Elements',
            'Coordination Compounds',
            'Environmental Chemistry',
            'Purification and Characterisation of Organic Compounds',
            'Basic Principles of Organic Chemistry',
            'Hydrocarbons',
            'Organic Compounds Containing Halogens',
            'Organic Compounds Containing Oxygen',
            'Organic Compounds Containing Nitrogen',
            'Polymers',
            'Biomolecules',
            'Chemistry in Everyday Life',
        ];
    }

    private function jeeMathsTopics(): array
    {
        return [
            'Sets, Relations and Functions',
            'Complex Numbers and Quadratic Equations',
            'Matrices and Determinants',
            'Permutations and Combinations',
            'Mathematical Induction',
            'Binomial Theorem',
            'Sequence and Series',
            'Limit, Continuity and Differentiability',
            'Integral Calculus',
            'Differential Equations',
            'Coordinate Geometry',
            'Three Dimensional Geometry',
            'Vector Algebra',
            'Statistics and Probability',
            'Trigonometry',
            'Mathematical Reasoning',
        ];
    }

    private function neetPhysicsTopics(): array
    {
        return [
            'Physical World and Measurement',
            'Kinematics',
            'Laws of Motion',
            'Work, Energy and Power',
            'Motion of System of Particles and Rigid Body',
            'Gravitation',
            'Properties of Bulk Matter',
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
        ];
    }

    private function neetChemistryTopics(): array
    {
        return [
            'Some Basic Concepts of Chemistry',
            'Structure of Atom',
            'Classification of Elements and Periodicity',
            'Chemical Bonding and Molecular Structure',
            'States of Matter',
            'Thermodynamics',
            'Equilibrium',
            'Redox Reactions',
            'Hydrogen',
            's-Block Elements',
            'p-Block Elements',
            'Organic Chemistry — Basic Principles',
            'Hydrocarbons',
            'Environmental Chemistry',
            'Solid State',
            'Solutions',
            'Electrochemistry',
            'Chemical Kinetics',
            'Surface Chemistry',
            'd- and f-Block Elements',
            'Coordination Compounds',
            'Haloalkanes and Haloarenes',
            'Alcohols, Phenols and Ethers',
            'Aldehydes, Ketones and Carboxylic Acids',
            'Organic Compounds Containing Nitrogen',
            'Biomolecules',
            'Polymers',
            'Chemistry in Everyday Life',
        ];
    }

    private function neetBiologyTopics(): array
    {
        return [
            'Diversity in Living World',
            'Structural Organisation in Animals and Plants',
            'Cell Structure and Function',
            'Plant Physiology',
            'Human Physiology',
            'Reproduction',
            'Genetics and Evolution',
            'Biology and Human Welfare',
            'Biotechnology and Its Applications',
            'Ecology and Environment',
        ];
    }
}
