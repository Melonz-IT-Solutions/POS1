<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BarChart3,
    Box,
    Building2,
    ClipboardList,
    Clock,
    CreditCard,
    DollarSign,
    FileText,
    Gift,
    Globe,
    History,
    LayoutGrid,
    Mail,
    Package,
    Percent,
    Receipt,
    RotateCcw,
    ScrollText,
    Settings,
    ShoppingCart,
    Tag,
    TrendingUp,
    Upload,
    Users,
    UsersRound,
    Wallet,
    Download,
    ImageIcon,
    KeyRound,
    Webhook,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import * as CategoryController from '@/actions/App/Http/Controllers/Admin/CategoryController';
import * as CustomerController from '@/actions/App/Http/Controllers/Admin/CustomerController';
import * as InventoryController from '@/actions/App/Http/Controllers/Admin/InventoryController';
import * as ProductController from '@/actions/App/Http/Controllers/Admin/ProductController';
import * as ProductImportController from '@/actions/App/Http/Controllers/Admin/ProductImportController';
import * as DiscountController from '@/actions/App/Http/Controllers/Admin/DiscountController';
import * as ExpenseController from '@/actions/App/Http/Controllers/Admin/ExpenseController';
import * as PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import * as AuditLogController from '@/actions/App/Http/Controllers/Admin/AuditLogController';
import * as GiftCardController from '@/actions/App/Http/Controllers/Admin/GiftCardController';
import * as LayawayController from '@/actions/App/Http/Controllers/Admin/LayawayController';
import * as PaymentMethodController from '@/actions/App/Http/Controllers/Admin/PaymentMethodController';
import * as PriceHistoryController from '@/actions/App/Http/Controllers/Admin/PriceHistoryController';
import * as ReportController from '@/actions/App/Http/Controllers/Admin/ReportController';
import * as SaleController from '@/actions/App/Http/Controllers/POS/SaleController';
import * as ShiftController from '@/actions/App/Http/Controllers/Admin/ShiftController';
import * as SupplierController from '@/actions/App/Http/Controllers/Admin/SupplierController';
import * as SystemSettingsController from '@/actions/App/Http/Controllers/Admin/SystemSettingsController';
import * as TeamInvitationController from '@/actions/App/Http/Controllers/Admin/TeamInvitationController';
import * as UsageController from '@/actions/App/Http/Controllers/Admin/UsageController';
import * as UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import * as ApiKeyController from '@/actions/App/Http/Controllers/Admin/ApiKeyController';
import * as DataExportController from '@/actions/App/Http/Controllers/Admin/DataExportController';
import * as ReceiptLogoController from '@/actions/App/Http/Controllers/Admin/ReceiptLogoController';
import * as WebhookEndpointController from '@/actions/App/Http/Controllers/Admin/WebhookEndpointController';
import * as CashierGoalController from '@/actions/App/Http/Controllers/Admin/CashierGoalController';
import * as StockTakeController from '@/actions/App/Http/Controllers/Admin/StockTakeController';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

import { useFeatures } from '@/composables/useFeatures';

const page = usePage();
const alerts = computed(() => page.props.alerts ?? { low_stock: 0, draft_pos: 0 });
const { hasFeature } = useFeatures();

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: dashboard.url(), icon: LayoutGrid },
];

const posNavItems = computed((): NavItem[] => [
    { title: 'POS Terminal',   href: '/pos',                           icon: ShoppingCart },
    { title: 'Sales History',  href: SaleController.index.url(),       icon: History },
    ...(hasFeature('shifts_zreading') ? [{ title: 'Shifts', href: ShiftController.index.url(), icon: Clock }] : []),
    { title: 'Customers',      href: CustomerController.index.url(),   icon: Users },
]);

const catalogNavItems = computed((): NavItem[] => [
    { title: 'Products',          href: ProductController.index.url(),          icon: Package },
    ...(hasFeature('bulk_pricing') ? [{ title: 'Bulk Price Update', href: ProductController.bulkPriceIndex.url(), icon: DollarSign }] : []),
    ...(hasFeature('csv_import')  ? [{ title: 'Import Products', href: ProductImportController.create.url(), icon: Upload }] : []),
    { title: 'Price History',     href: PriceHistoryController.index.url(),     icon: History },
    { title: 'Categories',        href: CategoryController.index.url(),         icon: Tag },
    { title: 'Discounts',         href: DiscountController.index.url(),         icon: Percent },
    ...(hasFeature('suppliers_po') ? [{ title: 'Suppliers', href: SupplierController.index.url(), icon: Building2 }] : []),
]);

const inventoryNavItems = computed((): NavItem[] =>
    hasFeature('inventory') ? [
        { title: 'Stock Overview',    href: InventoryController.index.url(),         icon: Box },
        { title: 'Reorder Dashboard', href: InventoryController.reorder.url(),       icon: AlertTriangle, badge: alerts.value.low_stock || undefined },
        ...(hasFeature('inventory_valuation') ? [{ title: 'Valuation Report', href: InventoryController.valuation.url(), icon: DollarSign }] : []),
        { title: 'Physical Count',    href: InventoryController.physicalCount.url(), icon: ClipboardList },
        { title: 'Stock Takes',       href: StockTakeController.index.url(),         icon: ClipboardList },
    ] : []
);

const procurementNavItems = computed((): NavItem[] => [
    ...(hasFeature('suppliers_po') ? [{ title: 'Purchase Orders', href: PurchaseOrderController.index.url(), icon: ClipboardList, badge: alerts.value.draft_pos || undefined }] : []),
    ...(hasFeature('expenses')     ? [{ title: 'Expenses',    href: ExpenseController.index.url(),   icon: Wallet }] : []),
    ...(hasFeature('layaway')      ? [{ title: 'Layaway',     href: LayawayController.index.url(),   icon: ClipboardList }] : []),
    ...(hasFeature('gift_cards')   ? [{ title: 'Gift Cards',  href: GiftCardController.index.url(),  icon: Gift }] : []),
]);

const reportNavItems = computed((): NavItem[] => [
    { title: 'Sales',         href: ReportController.sales.url(),      icon: TrendingUp },
    { title: 'Profit & Loss', href: ReportController.profitLoss.url(), icon: BarChart3 },
    { title: 'Products',      href: ReportController.products.url(),   icon: Package },
    { title: 'Cashiers',      href: ReportController.cashiers.url(),   icon: Users },
    { title: 'Customers',     href: ReportController.customers.url(),  icon: UsersRound },
    { title: 'VAT Summary',   href: ReportController.tax.url(),        icon: Receipt },
    { title: 'Hourly',        href: ReportController.hourly.url(),     icon: Clock },
    ...(hasFeature('suppliers_po') ? [{ title: 'Suppliers', href: ReportController.suppliers.url(), icon: Building2 }] : []),
    { title: 'Refunds',       href: ReportController.refunds.url(),    icon: RotateCcw },
    { title: 'Voids',         href: ReportController.voids.url(),      icon: ScrollText },
    { title: 'Cashier Goals', href: CashierGoalController.index.url(), icon: BarChart3 },
    ...(hasFeature('bir_export') ? [{ title: 'BIR Export', href: ReportController.birExport.url(), icon: FileText }] : []),
]);

const adminNavItems = computed((): NavItem[] => [
    { title: 'Users',            href: UserController.index.url(),              icon: UsersRound },
    { title: 'Invitations',      href: TeamInvitationController.index.url(),       icon: Mail },
    { title: 'API Keys',         href: ApiKeyController.index.url(),             icon: KeyRound },
    { title: 'Webhooks',         href: WebhookEndpointController.index.url(),    icon: Webhook },
    { title: 'Payment Methods',  href: PaymentMethodController.index.url(),      icon: CreditCard },
    ...(hasFeature('approvals_audit') ? [{ title: 'Audit Log', href: AuditLogController.index.url(), icon: ScrollText }] : []),
    { title: 'Data Export',      href: DataExportController.index.url(),        icon: Download },
    { title: 'Receipt Logo',     href: ReceiptLogoController.show.url(),        icon: ImageIcon },
    { title: 'Settings',         href: SystemSettingsController.index.url(),    icon: Settings },
    { title: 'Plan & Usage',     href: UsageController.index.url(),             icon: BarChart3 },
    { title: 'Billing',          href: '/billing',                              icon: TrendingUp },
    ...(hasFeature('custom_domain') ? [{ title: 'Domains', href: '/admin/domains', icon: Globe }] : []),
]);

</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard.url()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="overflow-x-hidden">
            <NavMain :items="mainNavItems" label="Overview" />
            <SidebarSeparator />
            <NavMain :items="posNavItems" label="Sales" />
            <SidebarSeparator />
            <NavMain :items="catalogNavItems" label="Catalog" collapsible />
            <template v-if="inventoryNavItems.length > 0">
                <SidebarSeparator />
                <NavMain :items="inventoryNavItems" label="Inventory" collapsible />
            </template>
            <template v-if="procurementNavItems.length > 0">
                <SidebarSeparator />
                <NavMain :items="procurementNavItems" label="Procurement" collapsible />
            </template>
            <SidebarSeparator />
            <NavMain :items="reportNavItems" label="Reports" collapsible />
            <SidebarSeparator />
            <NavMain :items="adminNavItems" label="Admin" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
