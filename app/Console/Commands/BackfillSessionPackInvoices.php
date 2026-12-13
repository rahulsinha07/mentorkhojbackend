<?php

namespace App\Console\Commands;

use App\CentralLogics\SessionPackInvoiceLogic;
use App\Model\Mentor\MentorSessionCredit;
use Illuminate\Console\Command;

/**
 * One-off backfill: creates/updates the invoice for every existing paid
 * session-credit pack. New and topped-up packs get their invoice
 * automatically from here on (see SessionCreditLogic::grant()); this only
 * needs to run once, by hand, to cover packs granted before that existed.
 * Safe to re-run — syncForCredit() updates in place, never duplicates.
 */
class BackfillSessionPackInvoices extends Command
{
    protected $signature = 'mentorkhoj:backfill-session-pack-invoices';

    protected $description = 'Create or update the invoice for every paid session-credit pack';

    public function handle(): int
    {
        $credits = MentorSessionCredit::query()
            ->where('pack_type', 'paid')
            ->where('fund_total', '>', 0)
            ->with(['mentor', 'mentee'])
            ->get();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($credits as $credit) {
            $existed = \App\Model\Invoice\Invoice::where('source_type', SessionPackInvoiceLogic::SOURCE_TYPE)
                ->where('source_id', $credit->id)
                ->exists();

            try {
                $invoice = SessionPackInvoiceLogic::syncForCredit($credit, $credit->granted_by_admin_id);
                if (!$invoice) {
                    $skipped++;
                    continue;
                }
                $existed ? $updated++ : $created++;
            } catch (\Throwable $e) {
                $skipped++;
                $this->warn("Skipped pack #{$credit->id}: {$e->getMessage()}");
            }
        }

        $this->info("Session-pack invoice backfill: created={$created} updated={$updated} skipped={$skipped}");

        return self::SUCCESS;
    }
}
