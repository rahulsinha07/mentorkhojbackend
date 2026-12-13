<?php

namespace App\Console\Commands;

use App\Model\Pyq\Exam;
use App\Model\Pyq\PyqPaper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bulk-import PYQ papers from a JSON manifest of {title, year, session_label,
 * pdf_url} rows -- downloads each PDF into private storage and creates the
 * pyq_papers row. Source-agnostic: the manifest can point at NTA's own
 * official per-year archive pages (jeemain.nta.nic.in/question-papers-{year}/)
 * or any other PDF URL the admin has the rights to use.
 *
 * Re-running with the same manifest is safe -- an existing paper (same exam
 * + year + title) is skipped rather than duplicated.
 */
class ImportPyqPapers extends Command
{
    protected $signature = 'pyq:import-papers {exam : exam slug, e.g. iit-jee} {manifest : path to a JSON file of [{title, year, session_label, pdf_url}]}';

    protected $description = 'Download PYQ paper PDFs from a JSON manifest and store them as pyq_papers rows';

    public function handle(): int
    {
        $exam = Exam::where('slug', $this->argument('exam'))->first();
        if (!$exam) {
            $this->error("No exam found with slug '{$this->argument('exam')}'.");
            return self::FAILURE;
        }

        $manifestPath = $this->argument('manifest');
        if (!is_file($manifestPath)) {
            $this->error("Manifest file not found: {$manifestPath}");
            return self::FAILURE;
        }

        $rows = json_decode(file_get_contents($manifestPath), true);
        if (!is_array($rows)) {
            $this->error('Manifest must be a JSON array.');
            return self::FAILURE;
        }

        $imported = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $row) {
            $title = (string) ($row['title'] ?? '');
            $year = (int) ($row['year'] ?? 0);
            $sessionLabel = $row['session_label'] ?? null;
            $pdfUrl = (string) ($row['pdf_url'] ?? '');

            if ($title === '' || $year < 1990 || $pdfUrl === '') {
                $this->warn("Skipping invalid row: " . json_encode($row));
                $failed++;
                continue;
            }

            $existing = PyqPaper::where('exam_id', $exam->id)
                ->where('year', $year)
                ->where('title', $title)
                ->first();
            if ($existing) {
                $this->line("Skip (already exists): {$title}");
                $skipped++;
                continue;
            }

            try {
                $response = Http::timeout(60)->get($pdfUrl);
                if (!$response->successful()) {
                    throw new \RuntimeException("HTTP {$response->status()}");
                }

                $paper = PyqPaper::create([
                    'exam_id' => $exam->id,
                    'year' => $year,
                    'session_label' => $sessionLabel,
                    'title' => $title,
                ]);

                $filename = "paper-{$paper->id}-" . Str::random(8) . '.pdf';
                $path = "pyq_papers/{$exam->id}/{$filename}";
                Storage::disk('local')->put($path, $response->body());
                $paper->update(['source_file_path' => $path]);

                $this->info("Imported: {$title}");
                $imported++;
            } catch (\Throwable $e) {
                $this->error("Failed ({$title}): {$e->getMessage()}");
                $failed++;
            }
        }

        $this->line("Done. Imported: {$imported}, skipped: {$skipped}, failed: {$failed}.");

        return self::SUCCESS;
    }
}
