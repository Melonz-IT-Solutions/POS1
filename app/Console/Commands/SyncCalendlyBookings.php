<?php

namespace App\Console\Commands;

use App\Services\CalendlyService;
use Illuminate\Console\Command;

class SyncCalendlyBookings extends Command
{
    protected $signature = 'calendly:sync
                            {--days=30 : Number of past days to pull events from}';

    protected $description = 'Pull recent Calendly events via API and upsert them into the local database.';

    public function __construct(private readonly CalendlyService $calendly) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! config('services.calendly.token')) {
            $this->error('CALENDLY_TOKEN is not configured.');
            return self::FAILURE;
        }

        $days = (int) $this->option('days');
        $this->info("Syncing Calendly bookings for the last {$days} day(s)…");

        try {
            $count = $this->calendly->syncBookings($days);
        } catch (\Throwable $e) {
            $this->error("Sync failed: {$e->getMessage()}");
            return self::FAILURE;
        }

        $this->info("Done. {$count} booking(s) created or updated.");

        return self::SUCCESS;
    }
}
