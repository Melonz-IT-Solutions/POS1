<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function __construct(
        private readonly OnboardingService $onboarding,
        private readonly TenantContext     $context,
    ) {}

    public function show(): Response
    {
        $tenant   = $this->context->current();
        $progress = $tenant ? $this->onboarding->progress($tenant) : null;

        return Inertia::render('onboarding/Index', [
            'progress' => $progress,
        ]);
    }

    public function dismiss(Request $request): RedirectResponse
    {
        $tenant = $this->context->current();

        if ($tenant && ! $tenant->onboarding_dismissed_at) {
            $tenant->update(['onboarding_dismissed_at' => now()]);
        }

        return redirect()->route('dashboard');
    }
}
