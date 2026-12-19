<?php

namespace Renatio\DynamicPDF\Console;

use Illuminate\Console\Command;
use Renatio\DynamicPDF\Classes\SyncTemplates;

class Sync extends Command
{
    protected $signature = 'dynamicpdf:sync
        {--prune : Delete the non-customized templates whose view is no longer registered}
        {--force : Prune without asking for confirmation}';

    protected $description = 'Synchronize the registered PDF views with the database and report the outcome.';

    public function handle(): int
    {
        $sync = new SyncTemplates;
        $orphaned = $sync->orphanedTemplates();
        $prune = $this->option('prune') && $orphaned !== [] && $this->confirmPrune($orphaned);
        $sync->handle($prune);
        $report = $sync->report();

        $this->list('Created', $report['created'], 'green');
        $this->list('Updated', $report['updated'], 'cyan');
        $this->list('Deleted', $report['deleted'], 'yellow');

        if ($this->option('prune') && $orphaned !== [] && ! $prune) {
            $this->components->warn($this->input->isInteractive()
                ? 'Nothing was pruned.'
                : 'Nothing was pruned. Add --force to prune without a prompt.');
        } elseif (! $prune) {
            $this->list('No longer registered (run with --prune to delete)', $orphaned, 'yellow');
        }

        $this->list('Failed (see the application log)', $report['failed'], 'red');

        if (array_filter($report) === [] && $orphaned === []) {
            $this->components->info('Everything is up to date.');
        }

        return $report['failed'] === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array<int, string>  $codes
     */
    protected function confirmPrune(array $codes): bool
    {
        if ($this->option('force')) {
            return true;
        }

        $this->list('No longer registered', $codes, 'yellow');

        return $this->confirm('Delete these templates together with their translations and sample data?');
    }

    /**
     * @param  array<int, string>  $codes
     */
    protected function list(string $label, array $codes, string $color): void
    {
        if ($codes === []) {
            return;
        }

        $this->line("<fg={$color};options=bold>{$label}</>");

        foreach ($codes as $code) {
            $this->line("  {$code}");
        }
    }
}
