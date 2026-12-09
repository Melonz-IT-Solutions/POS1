<?php

namespace App\Console\Commands;

use App\Services\CalendlyService;
use Illuminate\Console\Command;

class SetupCalendlyWebhook extends Command
{
    protected $signature = 'calendly:setup-webhook
                            {--delete : Delete all existing Calendly webhook subscriptions instead of creating}';

    protected $description = 'Create (or delete) the Calendly webhook subscription for this application.';

    public function __construct(private readonly CalendlyService $calendly) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (! config('services.calendly.token')) {
            $this->error('CALENDLY_TOKEN is not configured.');
            return self::FAILURE;
        }

        if ($this->option('delete')) {
            return $this->deleteSubscriptions();
        }

        return $this->createSubscription();
    }

    private function createSubscription(): int
    {
        $callbackUrl = route('webhooks.calendly');

        $this->info("Creating Calendly webhook subscription pointing to: {$callbackUrl}");

        try {
            $subscription = $this->calendly->createWebhookSubscription($callbackUrl);
            $this->info('Webhook subscription created successfully.');
            $this->table(['Field', 'Value'], [
                ['URI',    $subscription['uri'] ?? 'N/A'],
                ['URL',    $subscription['callback_url'] ?? $callbackUrl],
                ['Events', implode(', ', $subscription['events'] ?? [])],
                ['State',  $subscription['state'] ?? 'N/A'],
            ]);
        } catch (\Throwable $e) {
            $this->error("Failed to create webhook subscription: {$e->getMessage()}");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function deleteSubscriptions(): int
    {
        $this->info('Fetching existing Calendly webhook subscriptions…');

        try {
            $subscriptions = $this->calendly->listWebhookSubscriptions();
        } catch (\Throwable $e) {
            $this->error("Failed to list subscriptions: {$e->getMessage()}");
            return self::FAILURE;
        }

        if (empty($subscriptions)) {
            $this->info('No webhook subscriptions found.');
            return self::SUCCESS;
        }

        foreach ($subscriptions as $sub) {
            $uri = $sub['uri'] ?? '';
            $this->info("Deleting: {$uri}");
            try {
                $this->calendly->deleteWebhookSubscription($uri);
                $this->line("  ✓ Deleted.");
            } catch (\Throwable $e) {
                $this->warn("  ✗ Failed: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
