<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\GiftCard;
use App\Models\Layaway;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\CashierGoal;
use App\Models\StockTake;
use App\Models\Supplier;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\DiscountPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\GiftCardPolicy;
use App\Policies\LayawayPolicy;
use App\Policies\ProductPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\SalePolicy;
use App\Policies\ShiftPolicy;
use App\Policies\CashierGoalPolicy;
use App\Policies\StockTakePolicy;
use App\Policies\SupplierPolicy;
use App\Policies\UserPolicy;
use App\Contracts\DnsResolverInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Repositories\ProductRepository;
use App\Repositories\SaleRepository;
use App\Services\EntitlementService;
use App\Services\XenditGateway;
use App\Services\SystemDnsResolver;
use App\Services\TenantContext;
use Laravel\Fortify\Contracts\LoginResponse;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(SaleRepositoryInterface::class, SaleRepository::class);

        // Single shared TenantContext instance for the entire request lifecycle.
        $this->app->singleton(TenantContext::class);
        $this->app->singleton(EntitlementService::class);

        // Post-login redirect: super admins go to the platform panel, everyone else to /dashboard.
        $this->app->singleton(LoginResponse::class, \App\Http\Responses\LoginResponse::class);

        // Payment gateway — swap XenditGateway for another implementation here.
        $this->app->bind(PaymentGatewayInterface::class, XenditGateway::class);

        // DNS resolver — swap SystemDnsResolver with a fake in tests.
        $this->app->bind(DnsResolverInterface::class, SystemDnsResolver::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerPolicies();
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands(app()->isProduction());
        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()
            : null,
        );
    }

    protected function registerPolicies(): void
    {
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(GiftCard::class, GiftCardPolicy::class);
        Gate::policy(Layaway::class, LayawayPolicy::class);
        Gate::policy(Sale::class, SalePolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Discount::class, DiscountPolicy::class);
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(Shift::class, ShiftPolicy::class);
        Gate::policy(CashierGoal::class, CashierGoalPolicy::class);
        Gate::policy(StockTake::class, StockTakePolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
