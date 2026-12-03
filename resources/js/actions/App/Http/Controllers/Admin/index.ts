import CategoryController from './CategoryController'
import ProductController from './ProductController'
import CustomerController from './CustomerController'
import UserController from './UserController'
import ApiKeyController from './ApiKeyController'
import WebhookEndpointController from './WebhookEndpointController'
import TeamInvitationController from './TeamInvitationController'
import DiscountController from './DiscountController'
import PriceHistoryController from './PriceHistoryController'
import PaymentMethodController from './PaymentMethodController'
import SearchController from './SearchController'
import UsageController from './UsageController'
import SystemSettingsController from './SystemSettingsController'
import DataExportController from './DataExportController'
import ReceiptLogoController from './ReceiptLogoController'
import SupplierController from './SupplierController'
import PurchaseOrderController from './PurchaseOrderController'
import InventoryController from './InventoryController'
import CashierGoalController from './CashierGoalController'
import StockTakeController from './StockTakeController'
import ExpenseController from './ExpenseController'
import LayawayController from './LayawayController'
import GiftCardController from './GiftCardController'
import ShiftController from './ShiftController'
import AuditLogController from './AuditLogController'
import ProductImportController from './ProductImportController'
import CustomerImportController from './CustomerImportController'
import ReportController from './ReportController'
import DomainController from './DomainController'

const Admin = {
    CategoryController: Object.assign(CategoryController, CategoryController),
    ProductController: Object.assign(ProductController, ProductController),
    CustomerController: Object.assign(CustomerController, CustomerController),
    UserController: Object.assign(UserController, UserController),
    ApiKeyController: Object.assign(ApiKeyController, ApiKeyController),
    WebhookEndpointController: Object.assign(WebhookEndpointController, WebhookEndpointController),
    TeamInvitationController: Object.assign(TeamInvitationController, TeamInvitationController),
    DiscountController: Object.assign(DiscountController, DiscountController),
    PriceHistoryController: Object.assign(PriceHistoryController, PriceHistoryController),
    PaymentMethodController: Object.assign(PaymentMethodController, PaymentMethodController),
    SearchController: Object.assign(SearchController, SearchController),
    UsageController: Object.assign(UsageController, UsageController),
    SystemSettingsController: Object.assign(SystemSettingsController, SystemSettingsController),
    DataExportController: Object.assign(DataExportController, DataExportController),
    ReceiptLogoController: Object.assign(ReceiptLogoController, ReceiptLogoController),
    SupplierController: Object.assign(SupplierController, SupplierController),
    PurchaseOrderController: Object.assign(PurchaseOrderController, PurchaseOrderController),
    InventoryController: Object.assign(InventoryController, InventoryController),
    CashierGoalController: Object.assign(CashierGoalController, CashierGoalController),
    StockTakeController: Object.assign(StockTakeController, StockTakeController),
    ExpenseController: Object.assign(ExpenseController, ExpenseController),
    LayawayController: Object.assign(LayawayController, LayawayController),
    GiftCardController: Object.assign(GiftCardController, GiftCardController),
    ShiftController: Object.assign(ShiftController, ShiftController),
    AuditLogController: Object.assign(AuditLogController, AuditLogController),
    ProductImportController: Object.assign(ProductImportController, ProductImportController),
    CustomerImportController: Object.assign(CustomerImportController, CustomerImportController),
    ReportController: Object.assign(ReportController, ReportController),
    DomainController: Object.assign(DomainController, DomainController),
}

export default Admin