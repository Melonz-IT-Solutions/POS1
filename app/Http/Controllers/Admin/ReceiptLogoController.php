<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptLogoController extends Controller
{
    public function show(TenantContext $context): Response
    {
        $this->authorize('manage settings');

        $path    = Setting::get('receipt_logo_path');
        $logoUrl = $path ? Storage::disk('public')->url($path) : null;

        return Inertia::render('admin/ReceiptLogo', [
            'logoUrl' => $logoUrl,
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $request->validate([
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        // Remove old logo if one exists
        $existing = Setting::get('receipt_logo_path');
        if ($existing) {
            Storage::disk('public')->delete($existing);
        }

        $tenant = $context->current();
        $path   = $request->file('logo')->storeAs(
            'receipts',
            "tenant-{$tenant->id}." . $request->file('logo')->getClientOriginalExtension(),
            'public'
        );

        Setting::set('receipt_logo_path', $path, 'receipt', 'Receipt Logo Path');

        AuditLog::record('settings.receipt_logo_updated', null);

        return back()->with('success', 'Receipt logo updated.');
    }

    public function destroy(TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $path = Setting::get('receipt_logo_path');

        if ($path) {
            Storage::disk('public')->delete($path);
            Setting::set('receipt_logo_path', '', 'receipt', 'Receipt Logo Path');
            AuditLog::record('settings.receipt_logo_removed', null);
        }

        return back()->with('success', 'Receipt logo removed.');
    }
}
