<?php

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

// ── Helpers ───────────────────────────────────────────────────────────────────

function makeLogoTenant(string $slug): array
{
    $tenant = Tenant::create(['name' => "Logo Store {$slug}", 'slug' => $slug, 'status' => 'active']);
    app(TenantContext::class)->set($tenant);

    $admin = User::create([
        'name'              => "Admin {$slug}",
        'email'             => "admin-logo-{$slug}@test.com",
        'password'          => bcrypt('password'),
        'email_verified_at' => now(),
        'status'            => 'active',
        'tenant_id'         => $tenant->id,
    ]);
    $admin->assignRole('Administrator');
    $tenant->update(['owner_user_id' => $admin->id]);

    Setting::set('receipt_logo_path', '', 'receipt', 'Receipt Logo Path');

    return ['tenant' => $tenant, 'admin' => $admin];
}

// ── Show page ─────────────────────────────────────────────────────────────────

it('admin can view the receipt logo page', function () {
    $this->withoutVite();

    ['admin' => $admin] = makeLogoTenant('show');

    $this->actingAs($admin)
        ->get(route('admin.receipt-logo.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/ReceiptLogo'));
});

it('cashier cannot access receipt logo page', function () {
    $this->withoutVite();

    ['tenant' => $tenant] = makeLogoTenant('cashier-logo');

    $cashier = User::create([
        'name' => 'Cashier', 'email' => 'cashier-logo@test.com',
        'password' => bcrypt('p'), 'email_verified_at' => now(),
        'status' => 'active', 'tenant_id' => $tenant->id,
    ]);
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)
        ->get(route('admin.receipt-logo.show'))
        ->assertForbidden();
});

// ── Upload ────────────────────────────────────────────────────────────────────

it('admin can upload a logo and path is saved to settings', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin, 'tenant' => $tenant] = makeLogoTenant('upload');

    $file = UploadedFile::fake()->image('logo.png', 400, 150);

    $this->actingAs($admin)
        ->post(route('admin.receipt-logo.store'), ['logo' => $file])
        ->assertRedirect();

    $path = Setting::get('receipt_logo_path');
    expect($path)->not->toBeEmpty();
    expect($path)->toContain("tenant-{$tenant->id}");

    Storage::disk('public')->assertExists($path);
});

it('uploading a new logo replaces the old one and only one file remains', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin] = makeLogoTenant('replace');

    $this->actingAs($admin)->post(route('admin.receipt-logo.store'), [
        'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
    ]);

    $this->actingAs($admin)->post(route('admin.receipt-logo.store'), [
        'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
    ]);

    $newPath = Setting::get('receipt_logo_path');
    Storage::disk('public')->assertExists($newPath);

    // Exactly one file should exist in the receipts directory
    $files = Storage::disk('public')->files('receipts');
    expect(count($files))->toBe(1);
});

it('rejects non-image file types', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin] = makeLogoTenant('invalid');

    $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $this->actingAs($admin)
        ->post(route('admin.receipt-logo.store'), ['logo' => $file])
        ->assertSessionHasErrors('logo');
});

it('rejects files over 2 MB', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin] = makeLogoTenant('toobig');

    // 3000 KB > 2048 KB limit
    $file = UploadedFile::fake()->image('huge.png')->size(3000);

    $this->actingAs($admin)
        ->post(route('admin.receipt-logo.store'), ['logo' => $file])
        ->assertSessionHasErrors('logo');
});

// ── Delete ────────────────────────────────────────────────────────────────────

it('admin can remove the logo', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin, 'tenant' => $tenant] = makeLogoTenant('delete');

    // Upload first
    $file = UploadedFile::fake()->image('logo.png');
    $this->actingAs($admin)->post(route('admin.receipt-logo.store'), ['logo' => $file]);
    $path = Setting::get('receipt_logo_path');

    // Now delete
    $this->actingAs($admin)
        ->delete(route('admin.receipt-logo.destroy'))
        ->assertRedirect();

    Storage::disk('public')->assertMissing($path);
    expect(Setting::get('receipt_logo_path'))->toBeEmpty();
});

it('delete is a no-op when no logo exists', function () {
    $this->withoutVite();
    Storage::fake('public');

    ['admin' => $admin] = makeLogoTenant('no-logo-delete');

    $this->actingAs($admin)
        ->delete(route('admin.receipt-logo.destroy'))
        ->assertRedirect();
});
