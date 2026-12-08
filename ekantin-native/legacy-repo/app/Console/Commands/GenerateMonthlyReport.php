<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class GenerateMonthlyReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'report:generate-monthly {--month= : Month (1-12)} {--year= : Year (YYYY)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly reports for all active santri';

    /**
     * Execute the console command.
     */
    public function handle(ReportService $reportService)
    {
        $month = $this->option('month') ?? date('n');
        $year = $this->option('year') ?? date('Y');

        $this->info("Generating monthly reports for {$month}/{$year}...");

        try {
            $count = $reportService->generateAllMonthlyReports($month, $year);

            $this->info("Successfully generated {$count} monthly reports.");
            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error generating reports: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
