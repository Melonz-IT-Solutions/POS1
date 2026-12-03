<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookEndpoint;
use App\Services\TenantContext;
use App\Services\WebhookDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebhookEndpointController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $this->authorize('manage settings');

        $endpoints = WebhookEndpoint::orderBy('created_at', 'desc')->get();

        return Inertia::render('admin/WebhookEndpoints', [
            'endpoints'     => $endpoints,
            'availableEvents' => WebhookDispatchService::EVENTS,
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $data = $request->validate([
            'url'         => ['required', 'url', 'max:500'],
            'events'      => ['required', 'array', 'min:1'],
            'events.*'    => ['required', 'string', 'in:' . implode(',', WebhookDispatchService::EVENTS)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ]);

        $tenant = $context->current();

        WebhookEndpoint::create([
            'tenant_id'   => $tenant->id,
            'url'         => $data['url'],
            'events'      => $data['events'],
            'secret'      => WebhookEndpoint::generateSecret(),
            'is_active'   => $data['is_active'] ?? true,
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Webhook endpoint created.');
    }

    public function update(Request $request, WebhookEndpoint $webhookEndpoint): RedirectResponse
    {
        $this->authorize('manage settings');

        $data = $request->validate([
            'url'         => ['required', 'url', 'max:500'],
            'events'      => ['required', 'array', 'min:1'],
            'events.*'    => ['required', 'string', 'in:' . implode(',', WebhookDispatchService::EVENTS)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active'   => ['boolean'],
        ]);

        $webhookEndpoint->update($data);

        return back()->with('success', 'Webhook endpoint updated.');
    }

    public function destroy(WebhookEndpoint $webhookEndpoint): RedirectResponse
    {
        $this->authorize('manage settings');

        $webhookEndpoint->delete();

        return back()->with('success', 'Webhook endpoint deleted.');
    }

    public function rotateSecret(WebhookEndpoint $webhookEndpoint): RedirectResponse
    {
        $this->authorize('manage settings');

        $webhookEndpoint->update(['secret' => WebhookEndpoint::generateSecret()]);

        return back()->with('success', 'Secret rotated. Update your receiver immediately.');
    }
}
