<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use App\Services\UsageService;
use Inertia\Inertia;
use Inertia\Response;

class UsageController extends Controller
{
    public function index(TenantContext $context, UsageService $usage): Response
    {
        $this->authorize('manage settings');

        $tenant = $context->current();

        return Inertia::render('admin/Usage', $usage->usageFor($tenant));
    }
}
