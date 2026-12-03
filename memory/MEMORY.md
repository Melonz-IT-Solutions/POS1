# POS System — Tenancy Work-in-Progress

## Phase 1 (Tenancy) — COMPLETE ✓ (branch: feature/subscriptions)

### New files created
- `config/tenancy.php` — TENANT_DOMAIN env var
- 5 migrations: 2026_11_28_000001..000005 (tenants, tenant_domains, tenant_sequences, add_tenant_id, convert_uniques)
- `app/Models/Tenant.php`, `TenantDomain.php`, `TenantSequence.php`
- `app/Models/Scopes/TenantScope.php`
- `app/Models/Concerns/BelongsToTenant.php`
- `app/Services/TenantContext.php` — singleton (register in AppServiceProvider)
- `app/Services/TenantSequenceService.php` — insertOrIgnore + lockForUpdate
- `app/Http/Middleware/ResolveTenant.php` — added first in web group (bootstrap/app.php)
- `database/seeders/TenantSeeder.php`
- `tests/Feature/TenantIsolationTest.php`
- `tests/Feature/InvoiceNumberTest.php`

### Key architectural decisions
- TenantScope only filters when TenantContext has a tenant set (safe for console/migrations)
- users.email stays globally unique; tenant_id on users for data isolation
- generateReceiptNumber() replaced by TenantSequenceService::nextReceipt()
- generatePoNumber() replaced by TenantSequenceService::nextPo()
- 3 Telegram jobs carry tenantId property + call tenantContext->setById() in handle()
- Registration (CreateNewUser) creates Tenant + User in one DB transaction
- TenantSeeder must run FIRST in DatabaseSeeder (sets TenantContext for all subsequent seeders)

### BEFORE running migrations on existing data
Run: `php artisan migrate` (migration 000004 auto-creates the "default" tenant and backfills)
Then: `php artisan db:seed --class=TenantSeeder` (if needed separately)

## Phase 2 (Plans & Feature Gating) — COMPLETE ✓ (branch: feature/subscriptions)

### New files created
- `database/migrations/2026_11_28_000006_create_plans_and_features_tables.php`
- `database/migrations/2026_11_28_000007_add_plan_id_to_tenants_table.php`
- `app/Models/Plan.php`, `Feature.php`
- `app/Services/EntitlementService.php` — `can()`, `withinLimit()`, `limitFor()`, `featureFlags()`
- `app/Http/Middleware/RequireFeature.php` — alias `feature:X`
- `database/seeders/PlanSeeder.php` — free/pro/pro_max with 17 feature keys
- `tests/Feature/FeatureGatingTest.php`

### Key changes
- `Tenant.php`: added `plan_id`, `plan()` BelongsTo, `can()` / `withinLimit()` delegates
- `AppServiceProvider`: singleton `EntitlementService`
- `bootstrap/app.php`: alias `feature` → `RequireFeature`
- `HandleInertiaRequests`: shares `features` (array of enabled keys) + `tenant.plan` (code)
- `ProductController::store()`, `UserController::store()`: enforce limits before create
- `ProductImportController::store()`: enforces product limit per new row; breaks early
- `routes/admin.php`: feature-gated groups for inventory, suppliers_po, expenses, layaway, gift_cards, shifts_zreading, approvals_audit, bulk_pricing, csv_import, loyalty, full_reports, bir_export, inventory_valuation
- `routes/pos.php`: email-receipt gated by `feature:email_receipts`
- `DatabaseSeeder`: `PlanSeeder` runs before `TenantSeeder`

### Plans
- Free: 50 products, 2 users, no features
- Pro: 500/10, 9 features (inventory, suppliers_po, loyalty, full_reports, shifts_zreading, bir_export, csv_import, email_receipts, gift_cards)
- Pro Max: unlimited, all 17 features

## Phase 3 (Billing — PayMongo) — COMPLETE ✓ (branch: feature/subscriptions)

### New files
- `database/migrations/2026_11_28_000008..000010` — subscriptions, billing_invoices, billing_payments
- `app/Contracts/PaymentGatewayInterface.php` — `createCheckoutSession()`, `constructWebhookEvent()`
- `app/DTOs/CheckoutResult.php`, `WebhookEvent.php`
- `app/Exceptions/InvalidWebhookSignatureException.php`
- `app/Services/PayMongoGateway.php` — PayMongo REST + signature verification
- `app/Services/SubscriptionService.php` — checkout, webhook handler, cancel, expiry
- `app/Models/Subscription.php`, `BillingInvoice.php`, `BillingPayment.php` (all use BelongsToTenant)
- `app/Http/Controllers/Billing/BillingController.php` — index/checkout/success/cancel/cancelSubscription
- `app/Http/Controllers/Billing/PayMongoWebhookController.php` — invokable, returns 200 on handler errors
- `routes/billing.php` — webhook (no CSRF) + billing portal routes
- `tests/Feature/SubscriptionWebhookTest.php`

### Key design decisions
- PayMongo has no native subscriptions — we model manually: each payment activates a period
- Gateway interface is bound in AppServiceProvider (swap to Stripe by changing the binding)
- Webhook verifies HMAC-SHA256 `t=<ts>,li=<hmac>` / `te=<hmac>` header; skip if no secret (dev)
- Webhook handler is idempotent: checks for existing paid payment by gateway_payment_id
- Handler always returns 200 for non-signature errors to avoid PayMongo retry storms
- Invoice numbers use tenant_sequences with type='invoice'
- Cancellation: immediate → status=canceled + revert to Free; deferred → cancel_at_period_end=true
- `config/services.php`: PAYMONGO_SECRET_KEY, PAYMONGO_PUBLIC_KEY, PAYMONGO_WEBHOOK_SECRET

## Phase 4 (Custom Domains) — COMPLETE ✓ (branch: feature/subscriptions)

### New files
- `database/migrations/2026_11_28_000011` — adds `verification_token`, `verification_checked_at`, `ssl_status` to `tenant_domains`
- `app/Contracts/DnsResolverInterface.php` — `getTxtRecords(host): array`
- `app/Services/SystemDnsResolver.php` — wraps `dns_get_record(DNS_TXT)`
- `app/Services/DomainVerificationService.php` — `ensureToken()`, `txtRecordHost/Value()`, `verify()`, SSL status helpers
- `app/Http/Controllers/Admin/DomainController.php` — index/store/verify/setPrimary/destroy
- `resources/js/pages/domains/Index.vue` — full domain management page with TXT instructions
- `docs/ssl-setup.md` — wildcard cert (Caddy/certbot) + on-demand TLS (Caddy ask endpoint / Cloudflare for SaaS)
- `tests/Feature/CustomDomainTest.php`

### Key design decisions
- TXT record: `_pos1-verify.{domain} TXT pos1-verify={48-char-token}` (proves domain ownership without pointing DNS first)
- `DnsResolverInterface` bound to `SystemDnsResolver` in AppServiceProvider; swap in tests with anonymous class
- `DomainController::authoriseDomain()` aborts 404 if domain.tenant_id != current tenant
- Cannot add `*.pos1.ph` subdomains via custom domain route
- Max 10 custom domains per tenant
- SSL status lifecycle: `none` → `pending` (after verify) → `active`/`failed` (by external provisioner)
- `ResolveTenant` middleware already handles verified custom domains — no changes needed

## Phase 5 (UI & Super-Admin) — COMPLETE ✓ (branch: feature/subscriptions)
Billing page (Vue), PlanBanner.vue, super-admin dashboard/tenants/TenantShow pages, HandleInertiaRequests shares is_super_admin + subscription_status + trial props.

## Phase 6 (Subscription Emails + Caddy Ask-TLS) — COMPLETE ✓ (branch: feature/subscriptions)

### New files
- `app/Http/Controllers/CaddyTlsController.php` — GET /caddy/ask-tls?domain= (200/403/400)
- `app/Mail/{WelcomeMail,SubscriptionActivatedMail,SubscriptionPastDueMail,SubscriptionCanceledMail,TrialEndingSoonMail,TrialExpiredMail}.php`
- `resources/views/mail/{welcome,subscription-activated,subscription-past-due,subscription-canceled,trial-ending-soon,trial-expired}.blade.php`
- `app/Console/Commands/SendSubscriptionReminders.php` — daily 09:00, queues TrialEndingSoonMail for 7-day and 1-day warnings
- `app/Console/Commands/ExpireTrials.php` — daily 00:05, downgrades expired-trial tenants to Free plan + TrialExpiredMail
- `tests/Feature/SubscriptionEmailTest.php` — 12 tests covering all emails + Caddy + commands

### Key changes
- `routes/web.php`: added GET /caddy/ask-tls (no auth/CSRF)
- `routes/console.php`: Schedule::command for subscription-reminders (09:00) and expire-trials (00:05)
- `CreateNewUser.php`: queues WelcomeMail after registration
- `SubscriptionService.php`: queues SubscriptionActivatedMail (payment.paid), SubscriptionPastDueMail (payment.failed), SubscriptionCanceledMail (cancel())

### Design decisions
- All emails use Mail::queue() — non-blocking, runs via queue worker
- ExpireTrials only targets tenants with plan_id IS NULL (no paid plan)
- Caddy ask-tls checks TenantDomain.verified_at — no auth required (Caddy internal)
- Test suite: 137/139 pass (2 pre-existing failures unrelated to subscription work)

## Phase 7 (Super-Admin Tenant Impersonation) — COMPLETE ✓ (branch: feature/subscriptions)

### New files
- `app/Http/Controllers/SuperAdmin/ImpersonateController.php` — start() + stop()
- `resources/js/components/ImpersonationBanner.vue` — amber sticky banner with Stop button
- `tests/Feature/ImpersonationTest.php` — 8 tests

### Key changes
- `routes/super-admin.php`: POST /super-admin/impersonate/{tenant} (super-admin middleware)
- `routes/super-admin.php`: POST /impersonate/stop (auth only — accessible during impersonation)
- `HandleInertiaRequests`: shares `impersonating: { original_name, tenant_name } | null`
- `AppSidebarLayout.vue`: ImpersonationBanner above PlanBanner
- `super-admin/TenantShow.vue`: Impersonate button (amber, only shown when tenant is active + has owner)

### Design decisions
- Session key `impersonating` holds original_id, original_name, tenant_id, tenant_name
- `Auth::login($owner)` + `session()->migrate(true)` on start (prevent session fixation)
- `Auth::loginUsingId($originalId)` on stop, TenantContext::clear()
- Cannot impersonate another super-admin (guard in controller)
- Cannot nest impersonation (middleware blocks non-super-admins from start route)
- Audit log recorded in target tenant's context (uses allTenants()->create())
- Test suite: 145/147 pass (same 2 pre-existing failures)
