<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ChatInboxController;
use App\Http\Controllers\ChatSettingsController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\JobTypeKeywordController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MarketingCampaignController;
use App\Http\Controllers\MarketingContactController;
use App\Http\Controllers\MarketingPublicController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuotePriceItemController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SafetyCheckReportController;
use App\Http\Controllers\ServiceJobController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SmsTemplateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Explicitly `auth:web`, never bare `auth` — this app now has a second
// `customer` guard (see config/auth.php), and an unscoped `auth` middleware
// resolves whatever guard happens to be the current *default*, which isn't
// guaranteed to stay `web` now that a customer guard exists.
Route::middleware(['auth:web'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('live-chat')->middleware('permission:manage-live-chat')->group(function () {
        Route::get('/', [ChatInboxController::class, 'index'])->name('live-chat.index');
        Route::get('/unread-count', [ChatInboxController::class, 'unreadCount'])->name('live-chat.unread-count');
        Route::get('/{conversation}/messages', [ChatInboxController::class, 'messages'])->name('live-chat.messages');
        Route::post('/{conversation}/reply', [ChatInboxController::class, 'reply'])->name('live-chat.reply');
        Route::post('/{conversation}/assign', [ChatInboxController::class, 'assign'])->name('live-chat.assign');
        Route::post('/{conversation}/close', [ChatInboxController::class, 'close'])->name('live-chat.close');
        Route::post('/{conversation}/reopen', [ChatInboxController::class, 'reopen'])->name('live-chat.reopen');
        Route::post('/{conversation}/convert-to-lead', [ChatInboxController::class, 'convertToLead'])->name('live-chat.convert-to-lead');
        Route::post('/{conversation}/link-customer', [ChatInboxController::class, 'linkCustomer'])->name('live-chat.link-customer');
    });

    // safetyCheck page
    Route::prefix('safetycheck')->middleware('permission:manage-safety-checks')->group(function () {
        Route::get('/index', [SafetyCheckReportController::class, 'index'])->name('safetycheckreport.index');
        Route::get('/create', [SafetyCheckReportController::class, 'create'])->name('safetycheckreport.create');
        Route::post('/store', [SafetyCheckReportController::class, 'store'])->name('safetycheckreport.store');
        Route::get('/edit/{id}', [SafetyCheckReportController::class, 'edit'])->name('safetycheckreport.edit');
        Route::post('/update', [SafetyCheckReportController::class, 'update'])->name('safetycheckreport.update');
        Route::post('/destroy/{id}', [SafetyCheckReportController::class, 'destroy'])->name('safetycheckreport.destroy');
        Route::get('safetcheck-reports/{id}/pdf', [SafetyCheckReportController::class, 'downloadPdf'])->name('safetycheckreport.pdf');
        Route::post('/inspection-items', [SafetyCheckReportController::class, 'addInspectionItem'])->name('inspection-items.store');
        Route::post('visual-inspection-items/store', [SafetyCheckReportController::class, 'addVisualInspectionItem'])->name('visual-inspection-items.store');
        Route::post('polarity-testing-items/store', [SafetyCheckReportController::class, 'addPolarityTestingItem'])->name('polarity-testing-items.store');
        Route::post('earth-testing-items/store', [SafetyCheckReportController::class, 'addEarthTestingItem'])->name('earth-testing-items.store');
    });

    // quotes & invoices
    Route::prefix('quote')->middleware('permission:manage-quotes')->group(function () {
        Route::get('/index', [QuoteController::class, 'index'])->name('quote.index');
        Route::get('/create', [QuoteController::class, 'create'])->name('quote.create');
        Route::post('/store', [QuoteController::class, 'store'])->name('quote.store');
        Route::get('/{id}/edit', [QuoteController::class, 'edit'])->name('quote.edit');
        Route::put('/{id}', [QuoteController::class, 'update'])->name('quote.update');
        Route::get('/{id}', [QuoteController::class, 'show'])->name('quote.show');
        Route::get('/{id}/pdf', [QuoteController::class, 'downloadPdf'])->name('quote.pdf');

        Route::get('/{id}/make-invoice', [QuoteController::class, 'makeInvoice'])->name('quote.makeInvoice');
        Route::get('/{id}/invoice/edit', [QuoteController::class, 'editInvoice'])->name('quote.editInvoice');
        Route::put('/{id}/invoice', [QuoteController::class, 'updateInvoice'])->name('quote.updateInvoice');
        Route::get('/{id}/invoice', [QuoteController::class, 'showInvoice'])->name('quote.showInvoice');

        Route::post('/quotes/ai-draft', [QuoteController::class, 'aiDraft'])->name('quote.aiDraft');

        Route::post('/{id}/send', [QuoteController::class, 'send'])->name('quote.send');
        Route::post('/{id}/accept', [QuoteController::class, 'accept'])->name('quote.accept');
        Route::post('/{id}/decline', [QuoteController::class, 'decline'])->name('quote.decline');

        Route::post('/{id}/payments', [PaymentController::class, 'store'])->name('quote.payments.store');
        Route::post('/{id}/payments/resend-link', [PaymentController::class, 'resendLink'])->name('quote.payments.resendLink');
    });

    // invoices — separate listing page, reuses QuoteController since an
    // invoice is a Quote row with type = 'invoice' (see project-overview.md)
    Route::prefix('invoice')->middleware('permission:manage-quotes')->group(function () {
        Route::get('/index', [QuoteController::class, 'invoiceIndex'])->name('invoice.index');
    });

    Route::post('/quotes/check-price', [QuoteController::class, 'checkPrice'])->name('quote.checkPrice')->middleware('permission:manage-quotes');

    Route::prefix('customer')->middleware('permission:manage-customers')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('customer.index');
        Route::get('/create', [CustomerController::class, 'create'])->name('customer.create');
        Route::post('/store', [CustomerController::class, 'store'])->name('customer.store');
        Route::get('/{id}/edit', [CustomerController::class, 'edit'])->name('customer.edit');
        Route::put('/{id}', [CustomerController::class, 'update'])->name('customer.update');
        Route::get('/{id}', [CustomerController::class, 'show'])->name('customer.show');
        Route::delete('/{id}', [CustomerController::class, 'destroy'])->name('customer.destroy');
        Route::post('/{id}/invite', [CustomerController::class, 'invite'])->name('customer.invite');
    });

    Route::prefix('certificates')->middleware('permission:manage-certificates')->group(function () {
        Route::get('/', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/create', [CertificateController::class, 'create'])->name('certificates.create');
        Route::post('/store', [CertificateController::class, 'store'])->name('certificates.store');
        Route::get('/{id}/edit', [CertificateController::class, 'edit'])->name('certificates.edit');
        Route::put('/{id}', [CertificateController::class, 'update'])->name('certificates.update');
        Route::delete('/{id}', [CertificateController::class, 'destroy'])->name('certificates.destroy');
        Route::get('/{id}/pdf', [CertificateController::class, 'downloadPdf'])->name('certificates.pdf');
    });

    Route::prefix('jobs')->middleware('permission:manage-jobs')->group(function () {
        Route::get('/', [ServiceJobController::class, 'index'])->name('jobs.index');
        Route::get('/calendar', [ServiceJobController::class, 'calendar'])->name('jobs.calendar');
        Route::get('/calendar-events', [ServiceJobController::class, 'calendarEvents'])->name('jobs.calendarEvents');
        Route::patch('/{id}/reschedule', [ServiceJobController::class, 'reschedule'])->name('jobs.reschedule');
        Route::get('/create', [ServiceJobController::class, 'create'])->name('jobs.create');
        Route::post('/store', [ServiceJobController::class, 'store'])->name('jobs.store');
        Route::get('/{id}/edit', [ServiceJobController::class, 'edit'])->name('jobs.edit');
        Route::put('/{id}', [ServiceJobController::class, 'update'])->name('jobs.update');
        Route::delete('/{id}', [ServiceJobController::class, 'destroy'])->name('jobs.destroy');
        Route::post('/{id}/assign-worker', [ServiceJobController::class, 'assignWorker'])->name('jobs.assignWorker');
        Route::delete('/{id}/assign-worker/{worker}', [ServiceJobController::class, 'unassignWorker'])->name('jobs.unassignWorker');
    });

    Route::prefix('leads')->middleware('permission:manage-leads')->group(function () {
        Route::get('/', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/{id}', [LeadController::class, 'show'])->name('leads.show');
        Route::post('/{id}/status', [LeadController::class, 'updateStatus'])->name('leads.updateStatus');
        Route::post('/{id}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::delete('/{id}', [LeadController::class, 'destroy'])->name('leads.destroy');
    });

    Route::prefix('workers')->middleware('permission:view-workers')->group(function () {
        Route::get('/', [WorkerController::class, 'index'])->name('workers.index');
        Route::get('/{id}', [WorkerController::class, 'show'])->name('workers.show');
        Route::get('/{id}/cv', [WorkerController::class, 'downloadCv'])->name('workers.downloadCv');

        Route::middleware('permission:manage-workers')->group(function () {
            Route::post('/{id}/approve', [WorkerController::class, 'approve'])->name('workers.approve');
            Route::post('/{id}/reject', [WorkerController::class, 'reject'])->name('workers.reject');
            Route::put('/{id}', [WorkerController::class, 'update'])->name('workers.update');
            Route::delete('/{id}', [WorkerController::class, 'destroy'])->name('workers.destroy');
        });
    });

    Route::prefix('marketing')->middleware('permission:manage-marketing')->group(function () {
        Route::get('/contacts', [MarketingContactController::class, 'index'])->name('marketing.contacts.index');
        Route::get('/contacts/create', [MarketingContactController::class, 'create'])->name('marketing.contacts.create');
        Route::post('/contacts', [MarketingContactController::class, 'store'])->name('marketing.contacts.store');
        Route::get('/contacts/{id}/edit', [MarketingContactController::class, 'edit'])->name('marketing.contacts.edit');
        Route::put('/contacts/{id}', [MarketingContactController::class, 'update'])->name('marketing.contacts.update');
        Route::delete('/contacts/{id}', [MarketingContactController::class, 'destroy'])->name('marketing.contacts.destroy');
        Route::post('/contacts/import-crm', [MarketingContactController::class, 'importFromCrm'])->name('marketing.contacts.importFromCrm');
        Route::get('/contacts/import-csv', [MarketingContactController::class, 'importCsvForm'])->name('marketing.contacts.importCsvForm');
        Route::post('/contacts/import-csv/preview', [MarketingContactController::class, 'importCsvPreview'])->name('marketing.contacts.importCsvPreview');
        Route::post('/contacts/import-csv', [MarketingContactController::class, 'importCsv'])->name('marketing.contacts.importCsv');

        Route::get('/campaigns', [MarketingCampaignController::class, 'index'])->name('marketing.campaigns.index');
        Route::get('/campaigns/create', [MarketingCampaignController::class, 'create'])->name('marketing.campaigns.create');
        Route::post('/campaigns', [MarketingCampaignController::class, 'store'])->name('marketing.campaigns.store');
        Route::get('/campaigns/{id}/edit', [MarketingCampaignController::class, 'edit'])->name('marketing.campaigns.edit');
        Route::put('/campaigns/{id}', [MarketingCampaignController::class, 'update'])->name('marketing.campaigns.update');
        Route::delete('/campaigns/{id}', [MarketingCampaignController::class, 'destroy'])->name('marketing.campaigns.destroy');
        Route::post('/campaigns/{id}/duplicate', [MarketingCampaignController::class, 'duplicate'])->name('marketing.campaigns.duplicate');
        Route::post('/campaigns/{id}/send-test', [MarketingCampaignController::class, 'sendTest'])->name('marketing.campaigns.sendTest');
        Route::post('/campaigns/{id}/send-now', [MarketingCampaignController::class, 'sendNow'])->name('marketing.campaigns.sendNow');
        Route::post('/campaigns/{id}/schedule', [MarketingCampaignController::class, 'schedule'])->name('marketing.campaigns.schedule');
        Route::post('/campaigns/{id}/pause', [MarketingCampaignController::class, 'pause'])->name('marketing.campaigns.pause');
        Route::post('/campaigns/{id}/resume', [MarketingCampaignController::class, 'resume'])->name('marketing.campaigns.resume');
        Route::get('/campaigns/{id}/report', [MarketingCampaignController::class, 'report'])->name('marketing.campaigns.report');
    });

    Route::prefix('audit-logs')->middleware('permission:view-audit-logs')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    Route::prefix('users')->middleware('permission:manage-users')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('users.index');
        Route::get('/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/store', [UserController::class, 'store'])->name('users.store');
        Route::get('/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::prefix('roles')->middleware('permission:manage-roles')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/store', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    Route::prefix('email-templates')->middleware('permission:manage-email-templates')->group(function () {
        Route::get('/', [EmailTemplateController::class, 'index'])->name('email-templates.index');
        Route::get('/create', [EmailTemplateController::class, 'create'])->name('email-templates.create');
        Route::post('/store', [EmailTemplateController::class, 'store'])->name('email-templates.store');
        Route::get('/{id}/edit', [EmailTemplateController::class, 'edit'])->name('email-templates.edit');
        Route::put('/{id}', [EmailTemplateController::class, 'update'])->name('email-templates.update');
        Route::delete('/{id}', [EmailTemplateController::class, 'destroy'])->name('email-templates.destroy');
        Route::get('/{id}/send', [EmailTemplateController::class, 'showSend'])->name('email-templates.showSend');
        Route::post('/{id}/send', [EmailTemplateController::class, 'send'])->name('email-templates.send');
        Route::get('/{id}/log', [EmailTemplateController::class, 'sendLog'])->name('email-templates.log');
        Route::post('/upload-image', [EmailTemplateController::class, 'uploadImage'])->name('email-templates.uploadImage');
        Route::post('/preview', [EmailTemplateController::class, 'preview'])->name('email-templates.preview');
        Route::post('/send-test', [EmailTemplateController::class, 'sendTest'])->name('email-templates.sendTest');
    });

    Route::prefix('sms-templates')->middleware('permission:manage-sms-templates')->group(function () {
        Route::get('/', [SmsTemplateController::class, 'index'])->name('sms-templates.index');
        Route::get('/create', [SmsTemplateController::class, 'create'])->name('sms-templates.create');
        Route::post('/store', [SmsTemplateController::class, 'store'])->name('sms-templates.store');
        Route::get('/{id}/edit', [SmsTemplateController::class, 'edit'])->name('sms-templates.edit');
        Route::put('/{id}', [SmsTemplateController::class, 'update'])->name('sms-templates.update');
        Route::delete('/{id}', [SmsTemplateController::class, 'destroy'])->name('sms-templates.destroy');
        Route::get('/{id}/send', [SmsTemplateController::class, 'showSend'])->name('sms-templates.showSend');
        Route::post('/{id}/send', [SmsTemplateController::class, 'send'])->name('sms-templates.send');
        Route::get('/{id}/log', [SmsTemplateController::class, 'sendLog'])->name('sms-templates.log');
    });

    Route::prefix('settings')->middleware('permission:manage-settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('settings.index');

        Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('settings.company-profile.edit');
        Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('settings.company-profile.update');

        Route::get('/live-chat', [ChatSettingsController::class, 'edit'])->name('settings.live-chat.edit');
        Route::put('/live-chat', [ChatSettingsController::class, 'update'])->name('settings.live-chat.update');

        Route::get('/job-keywords', [JobTypeKeywordController::class, 'index'])->name('settings.job-keywords.index');
        Route::post('/job-keywords', [JobTypeKeywordController::class, 'store'])->name('settings.job-keywords.store');
        Route::put('/job-keywords/{id}', [JobTypeKeywordController::class, 'update'])->name('settings.job-keywords.update');
        Route::delete('/job-keywords/{id}', [JobTypeKeywordController::class, 'destroy'])->name('settings.job-keywords.destroy');

        Route::get('/price-list', [QuotePriceItemController::class, 'index'])->name('settings.price-list.index');
        Route::post('/price-list', [QuotePriceItemController::class, 'store'])->name('settings.price-list.store');
        Route::put('/price-list/{id}', [QuotePriceItemController::class, 'update'])->name('settings.price-list.update');
        Route::delete('/price-list/{id}', [QuotePriceItemController::class, 'destroy'])->name('settings.price-list.destroy');

        Route::get('/automation-rules', [AutomationRuleController::class, 'index'])->name('settings.automation-rules.index');
        Route::get('/automation-rules/create', [AutomationRuleController::class, 'create'])->name('settings.automation-rules.create');
        Route::post('/automation-rules', [AutomationRuleController::class, 'store'])->name('settings.automation-rules.store');
        Route::get('/automation-rules/{id}/edit', [AutomationRuleController::class, 'edit'])->name('settings.automation-rules.edit');
        Route::put('/automation-rules/{id}', [AutomationRuleController::class, 'update'])->name('settings.automation-rules.update');
        Route::delete('/automation-rules/{id}', [AutomationRuleController::class, 'destroy'])->name('settings.automation-rules.destroy');
        Route::post('/automation-rules/{id}/toggle', [AutomationRuleController::class, 'toggle'])->name('settings.automation-rules.toggle');

        Route::get('/workflows', [WorkflowController::class, 'index'])->name('settings.workflows.index');
        Route::get('/workflows/create', [WorkflowController::class, 'create'])->name('settings.workflows.create');
        Route::post('/workflows', [WorkflowController::class, 'store'])->name('settings.workflows.store');
        Route::get('/workflows/{id}/edit', [WorkflowController::class, 'edit'])->name('settings.workflows.edit');
        Route::put('/workflows/{id}', [WorkflowController::class, 'update'])->name('settings.workflows.update');
        Route::delete('/workflows/{id}', [WorkflowController::class, 'destroy'])->name('settings.workflows.destroy');
        Route::post('/workflows/{id}/toggle', [WorkflowController::class, 'toggle'])->name('settings.workflows.toggle');

        Route::get('/system-health', [SystemHealthController::class, 'index'])->name('settings.system-health.index');
    });

    Route::prefix('permissions')->middleware('permission:manage-roles')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('permissions.index');
        Route::get('/create', [PermissionController::class, 'create'])->name('permissions.create');
        Route::post('/store', [PermissionController::class, 'store'])->name('permissions.store');
        Route::get('/{id}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
        Route::put('/{id}', [PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('/{id}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
    });

});

// Public "Pay online" page — signed link only, no login. Signature/expiry is
// checked inside the controller (not the 'signed' middleware) so an expired
// link can show a friendly page instead of a raw 403 (see PublicPaymentController).
Route::get('/pay/{invoice}', [PublicPaymentController::class, 'show'])->name('pay.show');

// Marketing email footer links — found by an unguessable per-contact token,
// no login.
Route::get('/subscribe/confirm/{token}', [MarketingPublicController::class, 'confirm'])->name('marketing.confirm');
Route::get('/unsubscribe/{token}', [MarketingPublicController::class, 'unsubscribe'])->name('marketing.unsubscribe');

// Fallback for hosts where `php artisan storage:link` fails because the
// symlink() function is disabled (common on shared hosting) — only ever
// reached when public/storage isn't a real symlink, since that file would
// otherwise be served directly by .htaccess before hitting this route.
Route::get('/storage/{path}', function (string $path) {
    $base = storage_path('app/public');
    $fullPath = realpath($base . '/' . $path);
    abort_unless($fullPath && str_starts_with($fullPath, realpath($base)) && is_file($fullPath), 404);
    return response()->file($fullPath);
})->where('path', '.*')->name('storage.fallback');

require __DIR__ . '/auth.php';
require __DIR__ . '/portal.php';
