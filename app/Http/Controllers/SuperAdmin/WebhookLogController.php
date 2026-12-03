<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebhookLogController extends Controller
{
    public function index(Request $request): Response
    {
        $query = WebhookLog::with('tenant:id,name,slug')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->input('event_type'));
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->input('tenant_id'));
        }

        return Inertia::render('super-admin/WebhookLogs', [
            'logs'        => $query->paginate(30)->withQueryString(),
            'eventTypes'  => WebhookLog::distinct()->orderBy('event_type')->pluck('event_type'),
            'filters'     => $request->only(['status', 'event_type', 'tenant_id']),
        ]);
    }

    public function show(WebhookLog $webhookLog): Response
    {
        $webhookLog->load('tenant:id,name,slug');

        return Inertia::render('super-admin/WebhookLogShow', [
            'log' => $webhookLog,
        ]);
    }
}
