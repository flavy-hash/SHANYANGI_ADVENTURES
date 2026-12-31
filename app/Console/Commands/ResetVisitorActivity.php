<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Illuminate\Console\Command;

/**
 * Empties the visitor activity log (admin: Visitor activity and the dashboard charts),
 * so the counts start again from zero. Bookings, quotes and chats are not touched.
 */
class ResetVisitorActivity extends Command
{
    protected $signature = 'analytics:reset {--force : Skip the confirmation question}';

    protected $description = 'Delete all visitor activity so the visitor counts start from zero';

    public function handle(): int
    {
        $count = PageView::query()->count();

        if ($count === 0) {
            $this->info('Visitor activity is already empty.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Delete all {$count} visitor activity records?")) {
            $this->warn('Nothing deleted.');

            return self::FAILURE;
        }

        PageView::query()->delete();

        $this->info("Deleted {$count} visitor activity records. The counts now start from zero.");

        return self::SUCCESS;
    }
}
