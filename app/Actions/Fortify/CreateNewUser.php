<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Mail\WelcomeMail;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a new user together with their tenant.
     *
     * Registration creates: Tenant → User (owner) → subdomain TenantDomain
     * → Free subscription with 14-day Pro trial (Phase 3 hook left here).
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password'    => $this->passwordRules(),
            'store_name'  => ['required', 'string', 'max:100'],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $slug = $this->uniqueSlug(Str::slug($input['store_name']));

            // New stores start on a 14-day Pro trial so they can experience all
            // features before choosing a plan. plan_id is set so "Tenants by plan"
            // counts correctly from day one.
            $proPlan = Plan::where('code', 'pro')->first();

            $tenant = Tenant::create([
                'name'          => $input['store_name'],
                'slug'          => $slug,
                'status'        => 'active',
                'plan_id'       => $proPlan?->id,
                'trial_ends_at' => now()->addDays(14),
            ]);

            // Set context so the User model's auto-fill picks up the right tenant_id.
            app(TenantContext::class)->set($tenant);

            $user = User::create([
                'name'     => $input['name'],
                'email'    => $input['email'],
                'password' => $input['password'],
                // tenant_id auto-filled by BelongsToTenant creating event
            ]);

            $user->assignRole('Administrator');

            $tenant->update(['owner_user_id' => $user->id]);

            // Register the subdomain as the primary domain.
            TenantDomain::create([
                'tenant_id'   => $tenant->id,
                'domain'      => $slug . '.' . config('tenancy.domain', 'pos1.ph'),
                'type'        => 'subdomain',
                'is_primary'  => true,
                'verified_at' => now(),
            ]);

            // Create a trialing subscription so subscription status is tracked
            // from signup and "Trials ending" counts work correctly.
            if ($proPlan) {
                Subscription::create([
                    'tenant_id'            => $tenant->id,
                    'plan_id'              => $proPlan->id,
                    'interval'             => 'monthly',
                    'status'               => 'trialing',
                    'gateway'              => 'manual',
                    'current_period_start' => now(),
                    'current_period_end'   => now()->addDays(14),
                ]);
            }

            // Record signup in the audit log so "Recent Activity" shows new stores.
            // auth()->id() is null here (user just created), so we set user_id directly.
            AuditLog::create([
                'tenant_id'  => $tenant->id,
                'user_id'    => $user->id,
                'action'     => 'tenant.registered',
                'created_at' => now(),
            ]);

            Mail::to($user->email)->queue(new WelcomeMail($tenant, $user));

            return $user;
        });
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base ?: 'store';
        $i    = 2;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
