<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $this->authorize('manage settings');

        $keys = ApiKey::orderBy('created_at', 'desc')->get([
            'id', 'name', 'last_used_at', 'expires_at', 'created_at',
        ]);

        return Inertia::render('admin/ApiKeys', [
            'apiKeys'   => $keys,
            'newSecret' => session('new_api_secret'),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $token = ApiKey::generateToken();

        ApiKey::create([
            'tenant_id'  => $context->current()->id,
            'name'       => $data['name'],
            'token_hash' => $token['hash'],
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return redirect()->route('admin.api-keys.index')
            ->with('new_api_secret', $token['raw']);
    }

    public function destroy(ApiKey $apiKey): RedirectResponse
    {
        $this->authorize('manage settings');

        $apiKey->delete();

        return back()->with('success', 'API key revoked.');
    }
}
