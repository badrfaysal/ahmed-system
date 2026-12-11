<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\GasStationController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\GoalsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\OperationsLogController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\JamiaController;
// ══════════════════════════════════════════════════════
// مسار إنشاء المستخدمين
// ══════════════════════════════════════════════════════
Route::get('/setup-users', function () {
    \Illuminate\Support\Facades\DB::table('users')->truncate();
    \Illuminate\Support\Facades\DB::table('users')->insert([
        ['name'=>'مدير النظام (أدمن)', 'email'=>'admin@aldabaa.com', 'username'=>'admin',
         'password'=>\Illuminate\Support\Facades\Hash::make('G12@750a'),
         'role'=>'admin', 'is_active'=>1, 'created_at'=>now()],
        ['name'=>'موظف الكاشير', 'email'=>'emp@aldabaa.com', 'username'=>'cashier',
         'password'=>\Illuminate\Support\Facades\Hash::make('G13#78b'),
         'role'=>'employee', 'is_active'=>1, 'created_at'=>now()],
    ]);
    return 'تم إنشاء الحسابات بنجاح!';
});

// ══════════════════════════════════════════════════════
// تسجيل الدخول والخروج
// ══════════════════════════════════════════════════════
Route::get('/login',   [AuthController::class, 'showLogin'])->name('login');
Route::post('/login',  [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ══════════════════════════════════════════════════════
// بوابة العميل (Public - بدون nav bar)
// ══════════════════════════════════════════════════════
Route::prefix('portal')->group(function () {
    Route::get('/login',  [CustomerPortalController::class, 'showLogin'])->name('portal.login');
    Route::post('/login', [CustomerPortalController::class, 'login'])->name('portal.login.submit');

    Route::middleware('portal')->group(function () {
        Route::get('/',              [CustomerPortalController::class, 'dashboard'])->name('portal.dashboard');
        Route::get('/contract/{id}', [CustomerPortalController::class, 'contractDetails'])->name('portal.contract');
        Route::post('/logout',       [CustomerPortalController::class, 'logout'])->name('portal.logout');
    });
});

// ══════════════════════════════════════════════════════
// المسارات المحمية بـ auth.custom
// ══════════════════════════════════════════════════════
Route::middleware('auth.custom')->group(function () {

    // الصفحة الرئيسية ← الشاشة الافتراضية المسموحة للمستخدم
    Route::get('/', function () {
        $home = \App\Services\ScreenAccessService::homeRouteForUser(session('auth_user'));
        return $home ? redirect()->route($home) : abort(403, 'لا توجد شاشات مصرح لك بالدخول عليها.');
    });
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    // سجل التدقيق (Audit Log) — أدمن فقط
    Route::get('/audit-log',      [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/audit-log/{id}', [AuditLogController::class, 'show'])->name('audit.show');

    // سجل العمليات (Operations Log) — تعديل العمليات الخاطئة (أدمن + رمز سري)
    Route::get('/operations-log',                     [OperationsLogController::class, 'index'])->name('operations.index');
    Route::post('/operations-log/{editor}/{id}/show',   [OperationsLogController::class, 'show'])->name('operations.show');
    Route::post('/operations-log/{editor}/{id}/delete', [OperationsLogController::class, 'destroy'])->name('operations.destroy');
    Route::post('/operations-log/{editor}/{id}',        [OperationsLogController::class, 'update'])->name('operations.update');

    // استفسارات العملاء / المهام
    Route::get('/inquiries',                      [InquiryController::class, 'index'])->name('inquiries.index');
    Route::get('/inquiries/poster-data',          [InquiryController::class, 'posterData'])->name('inquiries.poster_data');
    Route::post('/inquiries/store',               [InquiryController::class, 'store'])->name('inquiries.store');
    Route::post('/inquiries/bulk-update',         [InquiryController::class, 'bulkUpdate'])->name('inquiries.bulk_update');
    Route::post('/inquiries/{id}/toggle-contact', [InquiryController::class, 'toggleContact'])->name('inquiries.toggle');
    Route::post('/inquiries/{id}/update',         [InquiryController::class, 'update'])->name('inquiries.update');
    Route::post('/inquiries/{id}/delete',         [InquiryController::class, 'destroy'])->name('inquiries.destroy');

    // Risk Score للعملاء
    Route::get('/customers/risk-score', [CustomerController::class, 'riskScore'])->name('customers.riskScore');

    Route::post('/profile/update-name', [AuthController::class, 'updateProfile'])->name('profile.updateName');

    // فحص فوري لمنع تكرار الأسماء بالضبط عبر كل شاشات النظام
    Route::get('/api/check-duplicate-name', [SystemController::class, 'checkDuplicateName'])->name('api.check_duplicate_name');

    // ── الإعدادات (أدمن فقط) ──
    Route::middleware([\App\Http\Middleware\CheckAdmin::class])->group(function () {
        Route::get('/settings',                               [SettingsController::class, 'settings'])->name('settings.index');
        Route::post('/settings/payment-method',             [SettingsController::class, 'storePaymentMethod'])->name('settings.storePaymentMethod');
        Route::post('/settings/payment-method/{id}/rename',   [SettingsController::class, 'renameAccount'])->name('settings.renameAccount');
        Route::post('/settings/accounts/{id}/delete',         [SettingsController::class, 'destroyAccount'])->name('settings.destroyAccount');
        Route::post('/settings/commission',                   [SettingsController::class, 'updateCommissionSettings'])->name('settings.updateCommission');
        Route::post('/settings/suppliers',                    [SettingsController::class, 'storeSupplier'])->name('settings.storeSupplier');
        Route::get('/settings/suppliers/{id}/delete',         [SettingsController::class, 'destroySupplier'])->name('settings.destroySupplier');
        Route::post('/settings/technicians',                  [SettingsController::class, 'storeTechnician'])->name('settings.storeTechnician');
        Route::get('/settings/technicians/{id}/delete',       [SettingsController::class, 'destroyTechnician'])->name('settings.destroyTechnician');
        Route::post('/settings/companies',                    [SettingsController::class, 'storeCompany'])->name('settings.storeCompany');
        Route::get('/settings/companies/{id}/delete',         [SettingsController::class, 'destroyCompany'])->name('settings.destroyCompany');
        Route::post('/settings/stations',                     [SettingsController::class, 'storeStation'])->name('settings.storeStation');
        Route::get('/settings/stations/{id}/delete',          [SettingsController::class, 'destroyStation'])->name('settings.destroyStation');
        Route::post('/settings/items',                        [SettingsController::class, 'storeItem'])->name('settings.storeItem');
        Route::get('/settings/items/{id}/delete',             [SettingsController::class, 'destroyItem'])->name('settings.destroyItem');
        Route::post('/settings/expense-categories',           [FinanceController::class, 'storeExpenseCategory'])->name('settings.storeExpenseCategory');
        Route::put('/settings/expense-categories/{id}',       [FinanceController::class, 'updateExpenseCategory'])->name('settings.updateExpenseCategory');
        Route::get('/settings/expense-categories/{id}/delete', [FinanceController::class, 'destroyExpenseCategory'])->name('settings.destroyExpenseCategory');
        // إعدادات النظام العامة
        Route::post('/settings/system',                       [SettingsController::class, 'updateSystemSettings'])->name('settings.system.update');
    });

    // ── المستخدمين ──
    Route::get('/users',                      [AuthController::class, 'users'])->name('users.index');
    Route::post('/users',                     [AuthController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{id}/toggle',          [AuthController::class, 'toggleUser'])->name('users.toggle');
    Route::get('/users/{id}/toggle-financials', [AuthController::class, 'toggleFinancials'])->name('users.toggleFinancials');
    Route::post('/users/{id}/reset-password', [AuthController::class, 'resetPassword'])->name('users.resetPassword');
    Route::post('/users/{id}/update',         [AuthController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{id}/screens',        [AuthController::class, 'updateUserScreens'])->name('users.updateScreens');
    Route::get('/users/{id}/delete',          [AuthController::class, 'destroyUser'])->name('users.destroy');

Route::post('/treasury/snapshot', [App\Http\Controllers\FinanceController::class, 'takeCapitalSnapshot'])->name('treasury.snapshot');

    // ── البنزينة ──
    Route::get('/gas-station',                        [GasStationController::class, 'gasStation'])->name('gas.index');
    Route::post('/gas-station',                       [GasStationController::class, 'storeGasStation'])->name('gas.store');
    Route::get('/gas-station/driver-report',          [GasStationController::class, 'getDriverReport'])->name('gas.driver_report');
    Route::get('/gas-station/compare-vehicles',       [GasStationController::class, 'getVehicleComparison'])->name('gas.compare_vehicles');
    Route::get('/gas-station/export-report',          [GasStationController::class, 'exportGasReport'])->name('gas.export_report');
    Route::get('/gas-station/station-statement',      [GasStationController::class, 'exportStationStatement'])->name('gas.station_statement');
    Route::post('/gas-station/update-radar-settings', [GasStationController::class, 'updateRadarSettings'])->name('gas.update_radar_settings');
    Route::post('/gas-station/radar/{id}/solve',      [GasStationController::class, 'toggleRadarAlertSolved'])->name('gas.solve_radar_alert');


Route::post('/financial/pay-installment', [FinanceController::class, 'payInstallment'])->name('financial.pay_installment');
Route::post('/financial/pay-bulk-installments', [FinanceController::class, 'payBulkInstallments'])->name('financial.pay_bulk_installments');

    // ── المبيعات المباشرة ──
    Route::get('/sales',  [SalesController::class, 'sales'])->name('sales.index');
    Route::post('/sales', [SalesController::class, 'storeSales'])->name('sales.store');

    // ── المخزون ──
    Route::get('/inventory',                  [InventoryController::class, 'inventory'])->name('inventory.index');
    Route::post('/inventory',                 [InventoryController::class, 'inventoryStore'])->name('inventory.store');
    Route::post('/inventory/sell',            [InventoryController::class, 'sellFromInventory'])->name('inventory.sell');
    Route::post('/inventory/return',          [InventoryController::class, 'storeReturn'])->name('inventory.return');
    Route::post('/inventory/restock',         [InventoryController::class, 'restockItem'])->name('inventory.restock');
    Route::post('/inventory/update',          [InventoryController::class, 'updateInventory'])->name('inventory.update');
    Route::post('/inventory/delete',          [InventoryController::class, 'deleteInventory'])->name('inventory.delete');
    Route::post('/inventory/return-supplier', [InventoryController::class, 'returnToSupplier'])->name('inventory.return_supplier');
    Route::post('/inventory/adjust',          [InventoryController::class, 'adjustInventory'])->name('inventory.adjust');
    Route::post('/inventory/transfer',        [InventoryController::class, 'transferInventory'])->name('inventory.transfer');

    // ── المالية ──
    Route::post('/shift/close',                         [FinanceController::class, 'closeShift'])->name('shift.close');
    Route::post('/finance/reverse-payment',             [FinanceController::class, 'reversePayment']);
    Route::get('/treasury',                             [FinanceController::class, 'treasury'])->name('treasury.index');
    Route::get('/treasury/export',                      [\App\Http\Controllers\ExportController::class, 'treasury'])->name('treasury.export');
    Route::get('/reports/export',                       [\App\Http\Controllers\ExportController::class, 'reports'])->name('reports.export');
    Route::post('/treasury/update-balance',             [FinanceController::class, 'updateManualBalance'])->name('treasury.updateManualBalance');
    
Route::get('/backup-database', [SystemController::class, 'exportDatabase'])->name('db.backup');
    
    Route::get('/expenses',                             [FinanceController::class, 'expenses'])->name('expenses.index');
    Route::post('/expenses/store',                      [FinanceController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/installments',                         [FinanceController::class, 'installments'])->name('installments.index');
    Route::get('/installments/{id}/action-modals',      [FinanceController::class, 'installmentActionModals'])->name('installments.action_modals');
    Route::get('/installments/customer-statement',      [FinanceController::class, 'customerStatementModal'])->name('installments.customer_statement');
    Route::post('/installments/store',                  [FinanceController::class, 'storeInstallment'])->name('installments.store');
    Route::post('/installments/pay',                    [FinanceController::class, 'payInstallment'])->name('installments.pay');
    Route::post('/installments/update',                 [FinanceController::class, 'updateInstallment'])->name('installments.update');
    Route::post('/installments/delete',                 [FinanceController::class, 'deleteInstallment'])->name('installments.delete');
    Route::post('/installments/pay-bulk',               [FinanceController::class, 'payBulkInstallments'])->name('installments.pay_bulk');
    Route::post('/installments/pay-partial',            [FinanceController::class, 'payPartialInstallments'])->name('installments.pay_partial');
    Route::post('/installments/reverse-payment',        [FinanceController::class, 'reverseInstallmentPayment'])->name('installments.reverse_pay');
    Route::post('/installments/delete-defaulted',       [FinanceController::class, 'deleteDefaultedPayment'])->name('installments.deleteDefaulted');
    Route::post('/installments/writeoff',               [FinanceController::class, 'writeOffInstallment'])->name('installments.writeoff');
    Route::post('/installments/terminate',              [FinanceController::class, 'terminateInstallment'])->name('installments.terminate');
    // ── قائمة مهام التحصيل (To-Do List) ──
    Route::get('/installments/todo',                    [FinanceController::class, 'getTodoList'])->name('installments.todo.list');
    Route::post('/installments/todo/export',            [FinanceController::class, 'exportToTodoList'])->name('installments.todo.export');
    Route::post('/installments/todo/toggle',            [FinanceController::class, 'toggleTodoItem'])->name('installments.todo.toggle');
    Route::post('/installments/todo/note',              [FinanceController::class, 'updateTodoNote'])->name('installments.todo.note');
    Route::post('/installments/todo/add',               [FinanceController::class, 'addTodoItem'])->name('installments.todo.add');
    Route::post('/installments/todo/delete',            [FinanceController::class, 'deleteTodoItem'])->name('installments.todo.delete');
    Route::post('/installments/todo/delete-day',        [FinanceController::class, 'deleteTodoDay'])->name('installments.todo.deleteDay');
    Route::get('/debts',                                [FinanceController::class, 'debts'])->name('debts.index');
    Route::post('/debts/discount',                      [FinanceController::class, 'applyDiscount'])->name('debts.discount');
    Route::post('/debts/writeoff',                      [FinanceController::class, 'writeOffDebt'])->name('debts.writeoff');
    Route::get('/debts2',                               [FinanceController::class, 'companyDebts'])->name('company_debts.index');
    Route::post('/debts/company/store',                 [FinanceController::class, 'storeCompanyDebt'])->name('company_debts.store');
    Route::post('/debts/company/pay',                   [FinanceController::class, 'payCompanyDebtOnUs'])->name('company_debts.pay');
    Route::post('/company-debts/pay-bulk',                [FinanceController::class, 'payCompanyDebtBulk'])->name('company_debts.pay_bulk');
    Route::post('/company-debts/pay-partial',           [FinanceController::class, 'payCompanyDebtPartial'])->name('company_debts.pay_partial');
    Route::post('/company-debts/delete',                [FinanceController::class, 'deleteCompanyDebt'])->name('company_debts.delete');
    Route::get('/financial-ops',                        [FinanceController::class, 'financialOps'])->name('financial.index');
    Route::post('/financial-ops/store',                 [FinanceController::class, 'storeFinancialOp'])->name('financial.store');
    Route::post('/financial-ops/cancel',                [FinanceController::class, 'cancelFinancialOp'])->name('financial.cancel');
    Route::post('/financial-ops/capital-adjustment',        [FinanceController::class, 'storeCapitalAdjustment'])->name('financial.capitalAdjust');
    Route::post('/financial-ops/capital-adjustment/cancel', [FinanceController::class, 'cancelCapitalAdjustment'])->name('financial.capitalAdjustCancel');
    Route::get('/archive',                              [FinanceController::class, 'archive'])->name('archive.index');

    // ── منظومة التدفقات النقدية (الجمعيات) ──
    Route::get('/cashflows',                             [JamiaController::class, 'index'])->name('cashflows.index');
    Route::post('/cashflows/store',                      [JamiaController::class, 'store'])->name('cashflows.store');
    Route::post('/cashflows/collect',                    [JamiaController::class, 'collectInstallments'])->name('cashflows.collect');
    Route::post('/cashflows/payout',                     [JamiaController::class, 'payoutShare'])->name('cashflows.payout');
    Route::post('/cashflows/transfer',                   [JamiaController::class, 'transferShare'])->name('cashflows.transfer');
    Route::post('/cashflows/undo-transfer',              [JamiaController::class, 'undoTransfer'])->name('cashflows.undo_transfer');
    Route::post('/cashflows/recover',                    [JamiaController::class, 'recoverClaim'])->name('cashflows.recover');
    Route::post('/cashflows/cancel-recovery',            [JamiaController::class, 'cancelRecovery'])->name('cashflows.cancel_recovery');
    Route::post('/cashflows/update-member',              [JamiaController::class, 'updateMember'])->name('cashflows.update_member');
    Route::post('/cashflows/split-share',                [JamiaController::class, 'splitShare'])->name('cashflows.split_share');
    Route::post('/cashflows/unsplit-share',              [JamiaController::class, 'unsplitShare'])->name('cashflows.unsplit_share');
    Route::post('/cashflows/update-jamia',               [JamiaController::class, 'updateJamia'])->name('cashflows.update_jamia');
    Route::post('/cashflows/cancel-payment',             [JamiaController::class, 'cancelInstallmentPayment'])->name('cashflows.cancel_payment');
    Route::post('/cashflows/cancel-payout',              [JamiaController::class, 'cancelPayout'])->name('cashflows.cancel_payout');
    Route::delete('/cashflows/{id}',                     [JamiaController::class, 'destroy'])->name('cashflows.destroy');
    Route::get('/cashflows/print-month',                 [JamiaController::class, 'printMonth'])->name('cashflows.print_month');
    Route::get('/cashflows/print-jamia/{id}',            [JamiaController::class, 'printJamia'])->name('cashflows.print_jamia');
    Route::get('/cashflows/member-statement',            [JamiaController::class, 'memberStatement'])->name('cashflows.member_statement');
    Route::get('/cashflows/print-member',                [JamiaController::class, 'printMember'])->name('cashflows.print_member');
    Route::get('/cashflows/brief-statement',             [JamiaController::class, 'briefStatement'])->name('cashflows.brief_statement');

    // ── التقارير ──
    Route::get('/reports',            [ReportController::class, 'reports'])->name('reports.index');
    Route::post('/send-daily-report', [ReportController::class, 'sendDailyReport'])->name('send.daily.report');



Route::get('/goals', [GoalsController::class, 'index'])->name('goals.index');
 
// ── إنشاء هدف جديد ──
Route::post('/goals/store', [GoalsController::class, 'store'])->name('goals.store');
 
// ── إغلاق هدف (يدوي) ──
Route::post('/goals/close', [GoalsController::class, 'close'])->name('goals.close');
 
// ── حذف هدف ──
Route::post('/goals/destroy', [GoalsController::class, 'destroy'])->name('goals.destroy');
 
// ── API: بيانات الشريط للـ sidebar / داشبورد ──
Route::get('/goals/progress-bar', [GoalsController::class, 'progressBar'])->name('goals.progress_bar');
 

// ── الأصول الثابتة ──
    Route::get('/assets',                         [AssetController::class, 'assets'])->name('assets.index');
    Route::post('/assets/store',                  [AssetController::class, 'storeAsset'])->name('assets.store');
    Route::post('/assets/update',                 [AssetController::class, 'updateAsset'])->name('assets.update');
    Route::post('/assets/depreciate',             [AssetController::class, 'depreciateAsset'])->name('assets.depreciate');
    Route::post('/assets/manual-depreciate',      [AssetController::class, 'manualDepreciate'])->name('assets.manual_depreciate'); // 👈 هذا هو السطر الجديد
    Route::post('/assets/sell',                   [AssetController::class, 'sellAsset'])->name('assets.sell');
    Route::post('/assets/destroy',                [AssetController::class, 'destroyAsset'])->name('assets.destroy');
    // ── الواتساب ──
    Route::get('/whatsapp-center', [WhatsappController::class, 'whatsappCenter'])->name('whatsapp.center');

    // ── أرشيف العملاء ──
    Route::get('/customers-archive',        [CustomerController::class, 'customersArchive'])->name('customers.archive');
    Route::post('/customers-archive/store', [CustomerController::class, 'storeCustomer'])->name('customers.store');
    Route::post('/customers-archive/update', [CustomerController::class, 'updateCustomer'])->name('customers.update');
    Route::post('/customers-archive/generate-portal-code', [CustomerController::class, 'generatePortalCode'])->name('customers.generate_portal_code');

Route::post('/inventory/adjust', [App\Http\Controllers\InventoryController::class, 'adjustStock'])->name('inventory.adjust');

    // ── الإشعارات ──
    Route::get('/notifications',         [ActivityController::class, 'index'])->name('notifications.index');
    Route::delete('/notifications/{id}', [ActivityController::class, 'destroy'])->name('notifications.destroy');
    Route::post('/notifications/clear',  [ActivityController::class, 'clearOld'])->name('notifications.clear');
});

// ══════════════════════════════════════════════════════
// مسارات الأدمن فقط
// ══════════════════════════════════════════════════════
Route::middleware(['auth.custom', 'ahmed.only'])->group(function () {
    Route::get('/partners',                          [PartnerController::class, 'index'])->name('partners.index');
    Route::post('/partners/store',                   [PartnerController::class, 'storePartner'])->name('partners.store');
    Route::post('/partners/{id}/update',             [PartnerController::class, 'updatePartner'])->name('partners.update');
    Route::post('/partners/{id}/add-capital',        [PartnerController::class, 'addCapital'])->name('partners.addCapital');
    Route::post('/partners/{id}/withdraw-capital',   [PartnerController::class, 'withdrawCapital'])->name('partners.withdrawCapital');
    Route::post('/partners/{id}/split-capital',      [PartnerController::class, 'splitCapital'])->name('partners.splitCapital');
    Route::post('/partners/{id}/exit',               [PartnerController::class, 'exitPartner'])->name('partners.exit');
    Route::get('/partners/ahmed',                    [PartnerController::class, 'ahmedProfile'])->name('partners.ahmed');
    Route::get('/partners/closing',                  [PartnerController::class, 'closingView'])->name('partners.closing');
    Route::post('/partners/closing/store',           [PartnerController::class, 'storePeriod'])->name('partners.closing.store');
    Route::post('/partners/annual-rollover',         [PartnerController::class, 'rolloverAnnualCapital'])->name('partners.annual.rollover');
    Route::get('/partners/annual/{year}',            [PartnerController::class, 'showAnnualClosing'])->name('partners.annual.show');
    Route::get('/partners/periods/{id}',             [PartnerController::class, 'showPeriod'])->name('partners.period.show');
    Route::post('/partners/projection-rates',         [PartnerController::class, 'updateProjectionRates'])->name('partners.updateProjectionRates');
    Route::get('/partners/{id}',                     [PartnerController::class, 'show'])->name('partners.show');
});

Route::middleware(['auth.custom', \App\Http\Middleware\CheckAdmin::class])->group(function () {
    Route::post('/dev/reset-database', [App\Http\Controllers\SystemController::class, 'resetDatabase'])->name('dev.reset');

    Route::get('/hr',              [HrController::class, 'index'])->name('hr.index');
    Route::post('/hr/store',       [HrController::class, 'storeEmployee'])->name('hr.store');
    Route::post('/hr/transaction', [HrController::class, 'addTransaction'])->name('hr.transaction');
    Route::post('/hr/pay',         [HrController::class, 'paySalary'])->name('hr.pay');
    Route::post('/hr/update',      [HrController::class, 'updateEmployee'])->name('hr.update');
    Route::post('/hr/delete',      [HrController::class, 'deleteEmployee'])->name('hr.delete');
});

Route::middleware(['auth.custom', \App\Http\Middleware\CheckAdmin::class])->group(function () {
    Route::post('/settings/store-deduction',      [SettingsController::class, 'storeDeduction']);
    Route::get('/settings/delete-deduction/{id}', [SettingsController::class, 'destroyDeduction']);
});

Route::get('/seed-partners', function () {
    \Illuminate\Support\Facades\DB::table('partners')->truncate();
    \Illuminate\Support\Facades\DB::table('partners')->insert([
        ['name' => 'أحمد الضبع (مؤسس)', 'capital' => 400000, 'profit_wallet' => 0, 'created_at' => now()],
        ['name' => 'شريك مستثمر (أ)', 'capital' => 300000, 'profit_wallet' => 0, 'created_at' => now()],
        ['name' => 'شريك مستثمر (ب)', 'capital' => 200000, 'profit_wallet' => 0, 'created_at' => now()],
        ['name' => 'شريك مستثمر (ج)', 'capital' => 100000, 'profit_wallet' => 0, 'created_at' => now()],
    ]);
    return '✅ تم مسح القديم وإضافة 4 شركاء بنجاح بإجمالي رأس مال مليون جنيه مقسمة (40%، 30%، 20%، 10%)';
});
Route::middleware(['auth.custom'])->group(function () {
    Route::get('/ac', [App\Http\Controllers\AcController::class, 'index'])->name('ac.index');
    Route::post('/ac/store', [App\Http\Controllers\AcController::class, 'storeOperation'])->name('ac.store');
    Route::post('/ac/expenses', [App\Http\Controllers\AcController::class, 'storeExpense'])->name('ac.expenses.store');
    Route::get('/ac/clients/{id}/profile', [App\Http\Controllers\AcController::class, 'clientProfileAjax'])->name('ac.clients.profile');
    Route::post('/ac/settings/add', [App\Http\Controllers\AcController::class, 'addSetting'])->name('ac.settings.add');
    Route::post('/ac/settings/update', [App\Http\Controllers\AcController::class, 'updateSetting'])->name('ac.settings.update');
    Route::post('/ac/settings/ajax', [App\Http\Controllers\AcController::class, 'addSettingAjax'])->name('ac.settings.ajax');
    Route::post('/ac/client/ajax', [App\Http\Controllers\AcController::class, 'storeClientAjax'])->name('ac.client.ajax');
    Route::get('/ac/recent-invoices', [App\Http\Controllers\AcController::class, 'recentInvoicesAjax'])->name('ac.recent.invoices');
    Route::get('/ac/settings/delete/{type}/{id}', [App\Http\Controllers\AcController::class, 'deleteSetting'])->name('ac.settings.delete');
    Route::get('/ac/invoice/{id}', [App\Http\Controllers\AcController::class, 'printInvoice'])->name('ac.invoice');
    Route::get('/ac/reports-ajax', [App\Http\Controllers\AcController::class, 'reportsAjax'])->name('ac.reports.ajax');
    Route::post('/ac/discounts', [App\Http\Controllers\AcController::class, 'storeDiscount'])->name('ac.discounts.store');
    Route::delete('/ac/discounts/{id}', [App\Http\Controllers\AcController::class, 'destroyDiscount'])->name('ac.discounts.destroy');
    Route::get('/ac/invoices-list', [App\Http\Controllers\AcController::class, 'getInvoices'])->name('ac.invoices.list');
    Route::get('/ac/invoices/{id}/details', [App\Http\Controllers\AcController::class, 'getInvoiceDetails'])->name('ac.invoices.details');
    Route::delete('/ac/invoices/{id}', [App\Http\Controllers\AcController::class, 'destroyInvoice'])->name('ac.invoices.destroy');

    // ══════ الفواتير اليدوية (Manual Invoices) ══════
    Route::get('/manual-invoices',              [App\Http\Controllers\ManualInvoiceController::class, 'index'])->name('manual_invoices.index');
    Route::post('/manual-invoices/store',       [App\Http\Controllers\ManualInvoiceController::class, 'store'])->name('manual_invoices.store');
    Route::get('/manual-invoices/{id}',         [App\Http\Controllers\ManualInvoiceController::class, 'show'])->name('manual_invoices.show');
    Route::post('/manual-invoices/{id}/update', [App\Http\Controllers\ManualInvoiceController::class, 'update'])->name('manual_invoices.update');
    Route::post('/manual-invoices/{id}/delete', [App\Http\Controllers\ManualInvoiceController::class, 'destroy'])->name('manual_invoices.destroy');
    Route::post('/contracting/supplier-credit/refund', [App\Http\Controllers\ContractingController::class, 'refundSupplierCredit'])->name('contracting.supplier_credit.refund');

    // ══════ Contracting Module (المقاولات والتشطيبات) ══════
    Route::get('/contracting', [App\Http\Controllers\ContractingController::class, 'index'])->name('contracting.index');
    Route::post('/contracting/project/store', [App\Http\Controllers\ContractingController::class, 'storeProject'])->name('contracting.project.store');
    Route::post('/contracting/project-item/store', [App\Http\Controllers\ContractingController::class, 'storeProjectItem'])->name('contracting.item.store');
    Route::post('/contracting/operation/store', [App\Http\Controllers\ContractingController::class, 'storeOperation'])->name('contracting.operation.store');
    Route::post('/contracting/operation/{id}/update', [App\Http\Controllers\ContractingController::class, 'updateOperation'])->name('contracting.operation.update');
    Route::delete('/contracting/operation/{id}', [App\Http\Controllers\ContractingController::class, 'destroyOperation'])->name('contracting.operation.destroy');
    Route::post('/contracting/material-invoice/delete', [App\Http\Controllers\ContractingController::class, 'deleteMaterialInvoice'])->name('contracting.material_invoice.delete');
    Route::get('/contracting/material-invoice/details', [App\Http\Controllers\ContractingController::class, 'getMaterialInvoiceDetails'])->name('contracting.material_invoice.details');
    Route::post('/contracting/material-invoice/update', [App\Http\Controllers\ContractingController::class, 'updateMaterialInvoice'])->name('contracting.material_invoice.update');
    Route::post('/contracting/material-invoice/return', [App\Http\Controllers\ContractingController::class, 'storeMaterialReturn'])->name('contracting.material_invoice.return');
    Route::post('/contracting/discount/store', [App\Http\Controllers\ContractingController::class, 'storeDiscount'])->name('contracting.discount.store');
    Route::post('/contracting/payment/store', [App\Http\Controllers\ContractingController::class, 'storePayment'])->name('contracting.payment.store');
    Route::post('/contracting/client-credit/refund', [App\Http\Controllers\ContractingController::class, 'refundClientCredit'])->name('contracting.client_credit.refund');
    Route::post('/contracting/installment-plan/store', [App\Http\Controllers\ContractingController::class, 'storeInstallmentPlan'])->name('contracting.installment.store');
    Route::post('/contracting/quotation/store', [App\Http\Controllers\ContractingController::class, 'storeQuotation'])->name('contracting.quotation.store');
    Route::post('/contracting/quotation/{id}/convert', [App\Http\Controllers\ContractingController::class, 'convertQuotationToProject'])->name('contracting.quotation.convert');
    Route::post('/contracting/directory/store', [App\Http\Controllers\ContractingController::class, 'storeDirectoryPerson'])->name('contracting.directory.store');
    Route::post('/contracting/directory/{id}/update', [App\Http\Controllers\ContractingController::class, 'updateDirectoryPerson'])->name('contracting.directory.update');
    Route::delete('/contracting/directory/{id}', [App\Http\Controllers\ContractingController::class, 'deleteDirectoryPerson'])->name('contracting.directory.delete');
    Route::get('/contracting/project/{id}/summary', [App\Http\Controllers\ContractingController::class, 'getProjectSummaryAjax'])->name('contracting.project.summary');
    Route::get('/contracting/invoice-details', [App\Http\Controllers\ContractingController::class, 'getInvoiceDetailsAjax'])->name('contracting.invoice.details');
    Route::get('/contracting/prices/history', [App\Http\Controllers\ContractingController::class, 'getPriceHistoryAjax'])->name('contracting.prices.history');
    Route::get('/contracting/suppliers/compare', [App\Http\Controllers\ContractingController::class, 'getSupplierComparisonAjax'])->name('contracting.suppliers.compare');
    Route::get('/contracting/project/{id}/statement', [App\Http\Controllers\ContractingController::class, 'printStatement'])->name('contracting.statement');
    Route::get('/contracting/person-statement', [App\Http\Controllers\ContractingController::class, 'printPersonStatement'])->name('contracting.person.statement');
    Route::post('/contracting/project/{id}/update', [App\Http\Controllers\ContractingController::class, 'updateProject'])->name('contracting.project.update');
    Route::delete('/contracting/project/{id}', [App\Http\Controllers\ContractingController::class, 'destroyProject'])->name('contracting.project.destroy');
    Route::post('/contracting/global-items/store', [App\Http\Controllers\ContractingController::class, 'storeGlobalItem'])->name('contracting.global_items.store');
    Route::delete('/contracting/global-items/{id}', [App\Http\Controllers\ContractingController::class, 'destroyGlobalItem'])->name('contracting.global_items.destroy');
    Route::post('/contracting/petty-categories/store', [App\Http\Controllers\ContractingController::class, 'storePettyCategory'])->name('contracting.petty_categories.store');
    Route::delete('/contracting/petty-categories/{id}', [App\Http\Controllers\ContractingController::class, 'destroyPettyCategory'])->name('contracting.petty_categories.destroy');
    Route::post('/contracting/petty-expenses/store', [App\Http\Controllers\ContractingController::class, 'storePettyExpense'])->name('contracting.petty_expenses.store');
    Route::delete('/contracting/petty-expenses/{id}', [App\Http\Controllers\ContractingController::class, 'destroyPettyExpense'])->name('contracting.petty_expenses.destroy');

    // Auxiliary Settings: Petty Titles, Expense Titles, and Units Library
    Route::post('/contracting/petty-titles/store', [App\Http\Controllers\ContractingController::class, 'storePettyTitle'])->name('contracting.petty_titles.store');
    Route::delete('/contracting/petty-titles/{id}', [App\Http\Controllers\ContractingController::class, 'destroyPettyTitle'])->name('contracting.petty_titles.destroy');
    Route::post('/contracting/expense-titles/store', [App\Http\Controllers\ContractingController::class, 'storeExpenseTitle'])->name('contracting.expense_titles.store');
    Route::delete('/contracting/expense-titles/{id}', [App\Http\Controllers\ContractingController::class, 'destroyExpenseTitle'])->name('contracting.expense_titles.destroy');
    Route::post('/contracting/units/store', [App\Http\Controllers\ContractingController::class, 'storeUnit'])->name('contracting.units.store');
    Route::delete('/contracting/units/{id}', [App\Http\Controllers\ContractingController::class, 'destroyUnit'])->name('contracting.units.destroy');

    // Survey Calculator (حاسبة المقايسة والمساحات)
    Route::post('/contracting/survey/store', [App\Http\Controllers\ContractingController::class, 'storeSurvey'])->name('contracting.survey.store');
    Route::get('/contracting/survey/{id}', [App\Http\Controllers\ContractingController::class, 'getSurveyAjax'])->name('contracting.survey.show');
    Route::delete('/contracting/survey/{id}', [App\Http\Controllers\ContractingController::class, 'destroySurvey'])->name('contracting.survey.destroy');
    Route::get('/contracting/survey/{id}/print', [App\Http\Controllers\ContractingController::class, 'printSurvey'])->name('contracting.survey.print');

    // Project Cost Estimation & Forecasting (تقدير تكلفة المشروع الذكي)
    Route::get('/contracting/estimation/benchmark', [App\Http\Controllers\ContractingController::class, 'getEstimationBenchmarkAjax'])->name('contracting.estimation.benchmark');

    // Unified Official Document Printing (عروض الأسعار والفواتير والمستخلصات والمشتريات)
    Route::get('/contracting/quotation/{id}/print', [App\Http\Controllers\ContractingController::class, 'printQuotation'])->name('contracting.quotation.print');
    Route::get('/contracting/invoice/{id}/print', [App\Http\Controllers\ContractingController::class, 'printInvoice'])->name('contracting.invoice.print');
    Route::get('/contracting/material-invoice/{ref}/print', [App\Http\Controllers\ContractingController::class, 'printMaterialInvoice'])->name('contracting.material_invoice.print');
});

