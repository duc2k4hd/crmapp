<?php

use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\IntegrationAndDataController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\CrmCore\ContactController;
use App\Http\Controllers\CrmCore\CustomerController;
use App\Http\Controllers\CrmCore\LeadController;
use App\Http\Controllers\CrmCore\LeadPoolController;
use App\Http\Controllers\CustomerCare\ActivityController;
use App\Http\Controllers\CustomerCare\CareCardController;
use App\Http\Controllers\CustomerCare\SupportTicketController;
use App\Http\Controllers\CustomerCare\WarrantyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\ReceivableController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\Inventory\DeliveryController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Inventory\PurchaseRequestController;
use App\Http\Controllers\Marketing\CampaignController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pricing\PricePolicyController;
use App\Http\Controllers\Pricing\ProductController;
use App\Http\Controllers\Pricing\PromotionController;
use App\Http\Controllers\ProtectedFileController;
use App\Http\Controllers\Reporting\ReportController;
use App\Http\Controllers\Reporting\SalesTargetController;
use App\Http\Controllers\Sales\ContractController;
use App\Http\Controllers\Sales\OpportunityController;
use App\Http\Controllers\Sales\OrderController;
use App\Http\Controllers\Sales\PublicQuotationShareController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\Sales\QuotationConversionController;
use App\Http\Controllers\Sales\SalesPipelineController;
use App\Http\Controllers\Sales\SalesRecognitionController;
use App\Http\Controllers\Sales\SalesReturnController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Public health check endpoint (Production Readiness) & public secure quotation link
Route::get('/health', HealthCheckController::class)->name('health');
Route::get('/q/{token}', [PublicQuotationShareController::class, 'show'])->name('quotations.public');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'createForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'storeForgot'])->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])->name('password.update');
});

Route::middleware(['auth', 'crm.active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
});

Route::middleware(['auth', 'crm.active', 'crm.2fa'])->group(function (): void {
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRM Core: Ao cơ hội, Tiềm năng, Khách hàng, Liên hệ
    Route::get('/lead-pools', [LeadPoolController::class, 'index'])->name('lead-pools.index');
    Route::post('/lead-pools', [LeadPoolController::class, 'store'])->name('lead-pools.store');
    Route::post('/lead-pools/{leadPool}/claim', [LeadPoolController::class, 'claim'])->name('lead-pools.claim');
    Route::post('/lead-pools/{leadPool}/cancel', [LeadPoolController::class, 'cancel'])->name('lead-pools.cancel');

    Route::resource('leads', LeadController::class)->except(['destroy']);
    Route::get('/leads/{lead}/convert', [LeadController::class, 'convertForm'])->name('leads.convert.form');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
    Route::post('/leads/{lead}/notes', [LeadController::class, 'storeNote'])->name('leads.notes.store');

    Route::get('/customers/merge', [CustomerController::class, 'mergeForm'])->name('customers.merge.form');
    Route::post('/customers/merge', [CustomerController::class, 'merge'])->name('customers.merge');
    Route::resource('customers', CustomerController::class)->except(['destroy']);
    Route::post('/customers/{customer}/addresses', [CustomerController::class, 'storeAddress'])->name('customers.addresses.store');
    Route::post('/customers/{customer}/notes', [CustomerController::class, 'storeNote'])->name('customers.notes.store');

    Route::resource('contacts', ContactController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/contacts/{contact}/customers/{customer}/resign', [ContactController::class, 'markResigned'])->name('contacts.resign');

    // Sales Pipeline & Activities (Phase 3)
    Route::get('/opportunities/kanban', [OpportunityController::class, 'kanban'])->name('opportunities.kanban');
    Route::resource('opportunities', OpportunityController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/opportunities/{opportunity}/move-stage', [OpportunityController::class, 'moveStage'])->name('opportunities.move-stage');
    Route::post('/opportunities/{opportunity}/reopen', [OpportunityController::class, 'reopen'])->name('opportunities.reopen');

    Route::get('/settings/pipelines', [SalesPipelineController::class, 'index'])->name('pipelines.index');
    Route::post('/settings/pipelines', [SalesPipelineController::class, 'store'])->name('pipelines.store');
    Route::post('/settings/pipelines/{pipeline}/stages', [SalesPipelineController::class, 'storeStage'])->name('pipelines.stages.store');

    Route::get('/tasks', [ActivityController::class, 'index'])->name('tasks.index');
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/calendar', [ActivityController::class, 'calendar'])->name('calendar.index');
    Route::post('/activities', [ActivityController::class, 'store'])->name('activities.store');
    Route::post('/activities/{activity}/complete', [ActivityController::class, 'complete'])->name('activities.complete');
    Route::post('/activities/{activity}/reschedule', [ActivityController::class, 'reschedule'])->name('activities.reschedule');

    // Product & Pricing (Phase 4)
    Route::resource('products', ProductController::class)->except(['destroy']);
    Route::post('/products/{product}/conversions', [ProductController::class, 'storeConversion'])->name('products.conversions.store');

    Route::get('/price-policies', [PricePolicyController::class, 'index'])->name('price-policies.index');
    Route::post('/price-policies', [PricePolicyController::class, 'store'])->name('price-policies.store');
    Route::post('/price-policies/{pricePolicy}/items', [PricePolicyController::class, 'storeItem'])->name('price-policies.items.store');

    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');

    Route::get('/api/v1/products/search', [ProductController::class, 'searchApi'])->name('api.v1.products.search');
    Route::get('/api/v1/price-policies/resolve', [PricePolicyController::class, 'resolveApi'])->name('api.v1.price-policies.resolve');

    // Quotations (Phase 5)
    Route::resource('quotations', QuotationController::class)->except(['destroy']);
    Route::post('/quotations/{quotation}/submit-approval', [QuotationController::class, 'submitApproval'])->name('quotations.submit-approval');
    Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
    Route::post('/quotations/{quotation}/reject-approval', [QuotationController::class, 'rejectApproval'])->name('quotations.reject-approval');
    Route::post('/quotations/{quotation}/send', [QuotationController::class, 'send'])->name('quotations.send');
    Route::post('/quotations/{quotation}/accept', [QuotationController::class, 'accept'])->name('quotations.accept');
    Route::post('/quotations/{quotation}/reject-customer', [QuotationController::class, 'rejectCustomer'])->name('quotations.reject-customer');
    Route::post('/quotations/{quotation}/share-link', [QuotationController::class, 'createShareLink'])->name('quotations.share-link.create');
    Route::delete('/quotations/{quotation}/share-link', [QuotationController::class, 'revokeShareLink'])->name('quotations.share-link.revoke');
    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
    Route::get('/quotations/{quotation}/convert-order', [QuotationConversionController::class, 'create'])->name('quotations.convert-order.create');
    Route::post('/quotations/{quotation}/convert-order', [QuotationConversionController::class, 'store'])->name('quotations.convert-order.store');

    // Orders & Contracts (Phase 6)
    Route::resource('orders', OrderController::class)->except(['destroy']);
    Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('/orders/{order}/process', [OrderController::class, 'process'])->name('orders.process');
    Route::post('/orders/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');

    Route::resource('contracts', ContractController::class)->except(['destroy']);
    Route::post('/contracts/{contract}/sign', [ContractController::class, 'sign'])->name('contracts.sign');
    Route::post('/contracts/{contract}/liquidate', [ContractController::class, 'liquidate'])->name('contracts.liquidate');
    Route::post('/contracts/{contract}/terminate', [ContractController::class, 'terminate'])->name('contracts.terminate');
    Route::post('/contracts/{contract}/amendments', [ContractController::class, 'storeAmendment'])->name('contracts.amendments.store');
    Route::post('/contracts/{contract}/link-order', [ContractController::class, 'linkOrder'])->name('contracts.link-order');

    // Sales Recognition Ledger (Phase 7)
    Route::get('/sales-recognitions', [SalesRecognitionController::class, 'index'])->name('sales-recognitions.index');
    Route::post('/orders/{order}/sales-recognition/request', [SalesRecognitionController::class, 'request'])->name('orders.sales-recognition.request');
    Route::post('/orders/{order}/sales-recognition/approve', [SalesRecognitionController::class, 'approve'])->name('orders.sales-recognition.approve');
    Route::post('/orders/{order}/sales-recognition/reject', [SalesRecognitionController::class, 'reject'])->name('orders.sales-recognition.reject');
    Route::post('/orders/{order}/sales-recognition/cancel', [SalesRecognitionController::class, 'cancel'])->name('orders.sales-recognition.cancel');

    // Inventory, Deliveries & Purchase Requests (Phase 8)
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/receive', [InventoryController::class, 'receive'])->name('inventory.receive');
    Route::post('/order-lines/{orderLine}/reserve', [InventoryController::class, 'reserveOrderLine'])->name('inventory.reserve');
    Route::post('/stock-reservations/{reservation}/release', [InventoryController::class, 'releaseReservation'])->name('inventory.reservations.release');

    Route::get('/deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/orders/{order}/deliveries/create', [DeliveryController::class, 'createFromOrder'])->name('orders.deliveries.create');
    Route::post('/orders/{order}/deliveries', [DeliveryController::class, 'storeFromOrder'])->name('orders.deliveries.store');
    Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
    Route::post('/deliveries/{delivery}/issue', [DeliveryController::class, 'issue'])->name('deliveries.issue');
    Route::post('/deliveries/{delivery}/mark-delivered', [DeliveryController::class, 'markDelivered'])->name('deliveries.mark-delivered');
    Route::post('/deliveries/{delivery}/return', [DeliveryController::class, 'markReturned'])->name('deliveries.return');
    Route::post('/deliveries/{delivery}/cancel', [DeliveryController::class, 'cancel'])->name('deliveries.cancel');

    Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
    Route::post('/orders/{order}/purchase-requests', [PurchaseRequestController::class, 'storeFromOrder'])->name('orders.purchase-requests.store');
    Route::post('/purchase-requests/{purchaseRequest}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve');
    Route::post('/purchase-requests/{purchaseRequest}/receive', [PurchaseRequestController::class, 'receive'])->name('purchase-requests.receive');

    // Finance: Invoices, Payments & Receivables (Phase 9)
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/orders/{order}/request-invoice', [InvoiceController::class, 'requestForOrder'])->name('orders.request-invoice');
    Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/allocate', [PaymentController::class, 'allocate'])->name('payments.allocate');

    Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::post('/receivables/{receivable}/adjust', [ReceivableController::class, 'adjust'])->name('receivables.adjust');

    // Sales Returns (Phase 10)
    Route::get('/sales-returns', [SalesReturnController::class, 'index'])->name('sales-returns.index');
    Route::get('/orders/{order}/return', [SalesReturnController::class, 'createFromOrder'])->name('orders.return.create');
    Route::post('/orders/{order}/return', [SalesReturnController::class, 'storeFromOrder'])->name('orders.return.store');
    Route::get('/sales-returns/{salesReturn}', [SalesReturnController::class, 'show'])->name('sales-returns.show');
    Route::post('/sales-returns/{salesReturn}/approve', [SalesReturnController::class, 'approve'])->name('sales-returns.approve');
    Route::post('/sales-returns/{salesReturn}/receive', [SalesReturnController::class, 'receive'])->name('sales-returns.receive');
    Route::post('/sales-returns/{salesReturn}/finalize', [SalesReturnController::class, 'finalize'])->name('sales-returns.finalize');

    // Customer Care: Care Cards, Consultations, Support Tickets & Warranties (Phase 11)
    Route::get('/care-cards', [CareCardController::class, 'index'])->name('care-cards.index');
    Route::post('/care-cards', [CareCardController::class, 'storeCareCard'])->name('care-cards.store');
    Route::post('/care-cards/{careCard}/complete', [CareCardController::class, 'completeCareCard'])->name('care-cards.complete');
    Route::post('/consultation-cards', [CareCardController::class, 'storeConsultation'])->name('consultation-cards.store');

    Route::get('/support-tickets', [SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::post('/support-tickets', [SupportTicketController::class, 'store'])->name('support-tickets.store');
    Route::get('/support-tickets/{supportTicket}', [SupportTicketController::class, 'show'])->name('support-tickets.show');
    Route::post('/support-tickets/{supportTicket}/reply', [SupportTicketController::class, 'reply'])->name('support-tickets.reply');
    Route::post('/support-tickets/{supportTicket}/resolve', [SupportTicketController::class, 'resolve'])->name('support-tickets.resolve');
    Route::post('/support-tickets/{supportTicket}/reopen', [SupportTicketController::class, 'reopen'])->name('support-tickets.reopen');

    Route::get('/warranties', [WarrantyController::class, 'index'])->name('warranties.index');
    Route::post('/warranties', [WarrantyController::class, 'store'])->name('warranties.store');
    Route::get('/warranties/{warranty}', [WarrantyController::class, 'show'])->name('warranties.show');
    Route::post('/warranties/{warranty}/claims', [WarrantyController::class, 'storeClaim'])->name('warranties.claims.store');
    Route::post('/warranty-claims/{claim}/complete', [WarrantyController::class, 'completeClaim'])->name('warranty-claims.complete');

    // Marketing Campaigns & Attribution (Phase 12)
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::post('/campaigns/{campaign}/members', [CampaignController::class, 'addMember'])->name('campaigns.members.store');
    Route::post('/campaign-members/{member}/unsubscribe', [CampaignController::class, 'unsubscribe'])->name('campaign-members.unsubscribe');
    Route::post('/campaigns/{campaign}/attribute-order', [CampaignController::class, 'attributeOrder'])->name('campaigns.attribute-order');

    // Targets & Business Reports (Phase 13)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/targets', [SalesTargetController::class, 'index'])->name('targets.index');
    Route::post('/targets', [SalesTargetController::class, 'store'])->name('targets.store');

    // Automation, Multi-step Approval & Custom Fields (Phase 14)
    Route::get('/automation', [AutomationController::class, 'index'])->name('automation.index');
    Route::post('/automation/workflows', [AutomationController::class, 'storeWorkflowRule'])->name('automation.workflows.store');
    Route::post('/automation/approvals', [AutomationController::class, 'storeApprovalWorkflow'])->name('automation.approvals.store');
    Route::post('/automation/custom-fields', [AutomationController::class, 'storeCustomField'])->name('automation.custom-fields.store');

    // Data Import/Export, Webhooks & Extended CRM (Phase 15-16)
    Route::get('/integrations', [IntegrationAndDataController::class, 'index'])->name('integrations.index');
    Route::get('/integrations/export/customers', [IntegrationAndDataController::class, 'exportCustomers'])->name('integrations.export.customers');
    Route::get('/integrations/export/orders', [IntegrationAndDataController::class, 'exportOrders'])->name('integrations.export.orders');
    Route::post('/integrations/import/customers', [IntegrationAndDataController::class, 'importCustomers'])->name('integrations.import.customers');
    Route::post('/integrations/webhooks', [IntegrationAndDataController::class, 'storeWebhook'])->name('integrations.webhooks.store');
    Route::post('/integrations/projects', [IntegrationAndDataController::class, 'storeProject'])->name('integrations.projects.store');
    Route::post('/integrations/partners', [IntegrationAndDataController::class, 'storePartner'])->name('integrations.partners.store');

    // Quản trị & Hệ thống
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
    Route::put('/security/password', [SecurityController::class, 'updatePassword'])->name('security.password.update');
    Route::post('/security/two-factor/prepare', [SecurityController::class, 'prepareTwoFactor'])->name('security.two-factor.prepare');
    Route::post('/security/two-factor/enable', [SecurityController::class, 'enableTwoFactor'])->name('security.two-factor.enable');
    Route::delete('/security/two-factor', [SecurityController::class, 'disableTwoFactor'])->name('security.two-factor.disable');
    Route::post('/security/two-factor/recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->name('security.two-factor.recovery');
    Route::post('/security/sessions/revoke-others', [SecurityController::class, 'revokeOtherSessions'])->name('security.sessions.revoke-others');

    Route::get('/settings/{group?}', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/{group}', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/sequences/{sequence}', [SettingsController::class, 'updateSequence'])->name('settings.sequences.update');

    Route::get('/api/v1/search', GlobalSearchController::class)->name('api.v1.search');
    Route::post('/api/v1/lead-pools/ingest', [LeadPoolController::class, 'ingest'])->name('api.v1.lead-pools.ingest');
    Route::get('/files/protected/{path}', [ProtectedFileController::class, 'show'])
        ->where('path', '.*')
        ->name('files.protected');
});
