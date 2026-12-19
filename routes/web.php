<?php

use App\Http\Controllers\App\ClientController;
use App\Http\Controllers\App\ClientEngagementController;
use App\Http\Controllers\App\CommunicationAndPortalController;
use App\Http\Controllers\App\CompaniesHouseController;
use App\Http\Controllers\App\CompanyProfileController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\DealController;
use App\Http\Controllers\App\FinanceAndComplianceController;
use App\Http\Controllers\App\HomeController;
use App\Http\Controllers\App\JobController;
use App\Http\Controllers\App\PracticeInsightsController;
use App\Http\Controllers\App\ProposalController;
use App\Http\Controllers\App\ServiceController;
use App\Http\Controllers\App\SettingsController;
use App\Http\Controllers\App\TimeLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\Portal\ClientPortalController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\PublicSignatureController;
use App\Http\Controllers\ToolsController;
use Illuminate\Support\Facades\Route;

// --------------------------------------------------------------------------
// 1. Public Marketing Website (Single Unified Website — Businevo UI)
// --------------------------------------------------------------------------
Route::get('/', [MarketingController::class, 'home'])->name('home');
Route::get('/features', [MarketingController::class, 'features'])->name('features.index');
Route::get('/features/{slug}', [MarketingController::class, 'featureDetail'])->name('features.show');
Route::get('/integrations', [MarketingController::class, 'integrations'])->name('integrations');
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('pricing');
Route::get('/watch-demo', [MarketingController::class, 'watchDemo'])->name('watch-demo');
Route::get('/claude', [MarketingController::class, 'claude'])->name('claude');
Route::match(['get', 'post'], '/contact-us', [MarketingController::class, 'contact'])->name('contact');

// Free Browser-Side Utilities
Route::prefix('tools')->name('tools.')->group(function () {
    Route::get('/', [ToolsController::class, 'index'])->name('index');
    Route::get('/company-deadlines-calculator', [ToolsController::class, 'deadlines'])->name('deadlines');
    Route::get('/mtd-income-tax-checker', [ToolsController::class, 'mtd'])->name('mtd');
    Route::get('/engagement-letter-builder', [ToolsController::class, 'loeBuilder'])->name('loe');
});

// --------------------------------------------------------------------------
// 2. Unified Auth & 28-Day Free Trial Onboarding (No Multi-Tenancy)
// --------------------------------------------------------------------------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/free-trial', [AuthController::class, 'trialLanding'])->name('trial.landing');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

// Practice Login Branding Endpoints (same-origin parity with Businevo)
Route::get('/api/loginScreenDetails/practice', [AuthController::class, 'loginScreenDetails']);
Route::get('/api/diag', [AuthController::class, 'diag']);

// --------------------------------------------------------------------------
// 3. Public Client E-Signature, Custom Forms & QR Portal Links
// --------------------------------------------------------------------------
Route::get('/sign/{token}', [PublicSignatureController::class, 'showLetter'])->name('public.sign.show');
Route::post('/sign/{token}', [PublicSignatureController::class, 'signLetter'])->name('public.sign.submit');
Route::get('/sign/{token}/pdf', [PublicSignatureController::class, 'downloadPdf'])->name('public.sign.pdf');
Route::get('/forms/public/{slug}', [PublicSignatureController::class, 'showForm'])->name('public.form.show');
Route::post('/forms/public/{slug}', [PublicSignatureController::class, 'submitForm'])->name('public.form.submit');
Route::get('/portal-qr/{token}', [PublicSignatureController::class, 'showPortalQr'])->name('public.portal.qr');

// --------------------------------------------------------------------------
// 3B. Authenticated Client Portal (/portal/*)
// --------------------------------------------------------------------------
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth:client_portal', 'prevent.back'])->group(function () {
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');
        Route::post('/password', [PortalAuthController::class, 'updatePassword'])->name('password.update');

        Route::get('/', [ClientPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/services', [ClientPortalController::class, 'services'])->name('services');
        Route::get('/documents', [ClientPortalController::class, 'documents'])->name('documents');
        Route::post('/documents/folders/{folder}/upload', [ClientPortalController::class, 'uploadFolderFile'])->name('folders.upload');
        Route::get('/documents/files/{document}/download', [ClientPortalController::class, 'downloadPortalFile'])->name('folders.file.download');
        Route::post('/documents/{document}/upload', [ClientPortalController::class, 'uploadDocument'])->name('documents.upload');
        Route::get('/documents/{document}/download', [ClientPortalController::class, 'downloadDocument'])->name('documents.download');
        Route::get('/agreements', [ClientPortalController::class, 'agreements'])->name('agreements');
        Route::post('/agreements/{letter}/sign', [ClientPortalController::class, 'signAgreement'])->name('agreements.sign');
        Route::get('/agreements/{letter}/pdf', [ClientPortalController::class, 'downloadAgreementPdf'])->name('agreements.pdf');
        Route::get('/deadlines', [ClientPortalController::class, 'deadlines'])->name('deadlines');
        Route::get('/invoices', [ClientPortalController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}/pdf', [ClientPortalController::class, 'downloadInvoicePdf'])->name('invoices.pdf');
        Route::get('/messages', [ClientPortalController::class, 'messages'])->name('messages');
        Route::post('/messages', [ClientPortalController::class, 'sendMessage'])->name('messages.send');
        Route::get('/forms', [ClientPortalController::class, 'forms'])->name('forms');
        Route::post('/forms/{form}/submit', [ClientPortalController::class, 'submitForm'])->name('forms.submit');
        Route::get('/profile', [ClientPortalController::class, 'profile'])->name('profile');
        Route::get('/notifications/{notification}/open', [ClientPortalController::class, 'openNotification'])->name('notifications.open');
        Route::post('/notifications/read', [ClientPortalController::class, 'markNotificationsRead'])->name('notifications.read');
    });
});

// --------------------------------------------------------------------------
// 4. Unified Practice Management Workspace (/app/*)
// --------------------------------------------------------------------------
Route::middleware(['auth', 'prevent.back'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', fn () => redirect()->route('app.home'));
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('module:dashboard')
        ->name('dashboard');
    Route::post('/dashboard/countdown', [DashboardController::class, 'updateCountdown'])->name('dashboard.countdown');
    Route::post('/dashboard/notes', [DashboardController::class, 'addQuickNote'])->name('dashboard.notes');

    Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
    Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
    Route::post('/services/{service}/calculate', [ServiceController::class, 'calculatePreview'])->name('services.calculate');

    Route::get('/deadlines', [PracticeInsightsController::class, 'deadlines'])->name('deadlines.index');
    Route::get('/reports', [PracticeInsightsController::class, 'reports'])->name('reports.index');
    Route::get('/notifications/{notification}/open', [PracticeInsightsController::class, 'openNotification'])->name('notifications.open');
    Route::post('/notifications/read', [PracticeInsightsController::class, 'markNotificationsRead'])->name('notifications.read');

    Route::middleware('module:clients')->group(function () {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/all', [ClientController::class, 'index'])->name('clients.all');
        Route::get('/clients/quick-search', [ClientController::class, 'quickSearch'])->name('clients.quick-search');
        Route::get('/clients/add', [ClientController::class, 'create'])->name('clients.create');
        Route::get('/clients/import', [\App\Http\Controllers\App\ClientBulkImportController::class, 'index'])->name('clients.import');
        Route::get('/clients/import/template', [\App\Http\Controllers\App\ClientBulkImportController::class, 'template'])->name('clients.import.template');
        Route::post('/clients/import', [\App\Http\Controllers\App\ClientBulkImportController::class, 'store'])->name('clients.import.store');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/companies-house/search', [CompaniesHouseController::class, 'search'])->name('ch.search');
        Route::get('/companies-house/company/{companyNumber}', [CompaniesHouseController::class, 'show'])->name('ch.show');
        Route::post('/clients/{client}/refresh-ch', [ClientController::class, 'refreshFromCompaniesHouse'])->name('clients.refresh-ch');
        Route::post('/clients/{client}/portal-invite', [ClientController::class, 'sendPortalInvite'])->name('clients.portal-invite');
        Route::post('/clients/{client}/engagements', [ClientEngagementController::class, 'store'])->name('clients.engagements.store');
        Route::post('/clients/{client}/engagements/{engagement}/activate', [ClientEngagementController::class, 'activate'])->name('clients.engagements.activate');
        Route::post('/clients/{client}/documents/{document}/upload', [ClientEngagementController::class, 'uploadDocument'])->name('clients.documents.upload');
        Route::get('/clients/{client}/documents/{document}/download', [ClientEngagementController::class, 'downloadDocument'])->name('clients.documents.download');
        Route::post('/clients/{client}/documents/{document}/verify', [ClientEngagementController::class, 'verifyDocument'])->name('clients.documents.verify');
        Route::post('/clients/{client}/deadlines/{deadline}/extend', [ClientEngagementController::class, 'extendDeadline'])->name('clients.deadlines.extend');
        Route::post('/clients/{client}/deadlines/{deadline}/complete', [ClientEngagementController::class, 'completeDeadline'])->name('clients.deadlines.complete');
        Route::post('/clients/{client}/files/folders', [\App\Http\Controllers\App\ClientFileController::class, 'createFolder'])->name('clients.files.folders.create');
        Route::post('/clients/{client}/files/folders/{folder}/share', [\App\Http\Controllers\App\ClientFileController::class, 'toggleShare'])->name('clients.files.folders.share');
        Route::post('/clients/{client}/files/restrict', [\App\Http\Controllers\App\ClientFileController::class, 'toggleRestrict'])->name('clients.files.restrict');
        Route::post('/clients/{client}/files/upload', [\App\Http\Controllers\App\ClientFileController::class, 'upload'])->name('clients.files.upload');
        Route::get('/clients/{client}/files/{document}/download', [\App\Http\Controllers\App\ClientFileController::class, 'downloadFile'])->name('clients.files.download');
        Route::delete('/clients/{client}/files/{document}', [\App\Http\Controllers\App\ClientFileController::class, 'deleteFile'])->name('clients.files.delete');
        Route::get('/clients/{client}/files-zip', [\App\Http\Controllers\App\ClientFileController::class, 'downloadAll'])->name('clients.files.download-all');
        Route::get('/clients/hub/{client}/{section?}', [ClientController::class, 'show'])->name('clients.hub');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    });

    Route::middleware('module:deals')->group(function () {
        Route::get('/deals', [DealController::class, 'index'])->name('deals.index');
        Route::get('/deals/export', [DealController::class, 'export'])->name('deals.export');
        Route::post('/deals', [DealController::class, 'store'])->name('deals.store');
        Route::patch('/deals/{deal}/stage', [DealController::class, 'updateStage'])->name('deals.stage');
    });

    Route::middleware('module:proposals')->group(function () {
        Route::get('/proposals', [ProposalController::class, 'index'])->name('proposals.index');
        Route::post('/proposals', [ProposalController::class, 'store'])->name('proposals.store');
        Route::post('/letters', [ProposalController::class, 'generateSpecialLetter'])->name('letters.store');
        Route::get('/letters/{letter}/pdf', [ProposalController::class, 'downloadLetterPdf'])->name('letters.pdf');
    });

    Route::middleware('module:jobs')->group(function () {
        Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/calendar', [JobController::class, 'calendar'])->name('jobs.calendar');
        Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
        Route::patch('/jobs/{job}/phase', [JobController::class, 'updatePhase'])->name('jobs.phase');
        Route::patch('/jobs/{job}/approve', [JobController::class, 'approve'])->name('jobs.approve');
        Route::post('/checklists/{checklist}/toggle', [JobController::class, 'toggleChecklist'])->name('checklists.toggle');
        Route::get('/workflows', [JobController::class, 'workflows'])->name('workflows.index');
        Route::post('/workflows', [JobController::class, 'storeWorkflow'])->name('workflows.store');
        Route::post('/workflows/{workflow}/spawn', [JobController::class, 'spawnFromWorkflow'])->name('workflows.spawn');
    });

    Route::middleware('module:time_logs')->group(function () {
        Route::get('/time-logs', [TimeLogController::class, 'index'])->name('time-logs.index');
        Route::post('/time-logs', [TimeLogController::class, 'store'])->name('time-logs.store');
        Route::post('/time-logs/start', [TimeLogController::class, 'startTimer'])->name('time-logs.start');
        Route::post('/time-logs/{timeLog}/stop', [TimeLogController::class, 'stopTimer'])->name('time-logs.stop');
    });

    Route::middleware('module:invoicing')->group(function () {
        Route::get('/invoicing', [FinanceAndComplianceController::class, 'invoicing'])->name('invoicing.index');
        Route::post('/invoicing', [FinanceAndComplianceController::class, 'storeInvoice'])->name('invoicing.store');
        Route::post('/invoicing/from-time-logs', [FinanceAndComplianceController::class, 'billTimeLogs'])->name('invoicing.from-time-logs');
        Route::get('/invoicing/{invoice}/pdf', [FinanceAndComplianceController::class, 'downloadPdf'])->name('invoicing.pdf');
        Route::post('/invoicing/{invoice}/paid', [FinanceAndComplianceController::class, 'markPaid'])->name('invoicing.paid');
    });

    Route::get('/aml', [FinanceAndComplianceController::class, 'amlIndex'])->name('aml.index');
    Route::post('/aml/checks', [FinanceAndComplianceController::class, 'runAmlCheck'])->name('aml.store');
    Route::post('/aml/credits', [FinanceAndComplianceController::class, 'topUpAmlCredits'])->name('aml.credits');

    Route::middleware('module:automations')->group(function () {
        Route::get('/communications', [CommunicationAndPortalController::class, 'communications'])->name('communications.index');
        Route::post('/communications/send', [CommunicationAndPortalController::class, 'sendMessage'])->name('communications.send');
        Route::post('/automations', [CommunicationAndPortalController::class, 'storeAutomation'])->name('automations.store');
        Route::post('/automations/run', [CommunicationAndPortalController::class, 'runAutomationsNow'])->name('automations.run');
        Route::post('/automations/{rule}/toggle', [CommunicationAndPortalController::class, 'toggleAutomation'])->name('automations.toggle');
    });

    Route::get('/portal', [CommunicationAndPortalController::class, 'portalIndex'])->name('portal.index');
    Route::post('/portal/documents', [CommunicationAndPortalController::class, 'uploadDocument'])->name('portal.upload');
    Route::post('/portal/forms', [CommunicationAndPortalController::class, 'storeForm'])->name('portal.forms.store');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/practice', [SettingsController::class, 'updatePractice'])->name('settings.practice');
    Route::post('/settings/modules', [SettingsController::class, 'updateModuleAccess'])->name('settings.modules');
    Route::post('/settings/offices', [SettingsController::class, 'storeOffice'])->name('settings.offices');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users');
    Route::post('/settings/services', [SettingsController::class, 'storeService'])->name('settings.services');
    Route::post('/settings/custom-fields', [SettingsController::class, 'storeCustomField'])->name('settings.custom-fields');
    Route::post('/settings/integrations/{integration}/toggle', [SettingsController::class, 'toggleIntegration'])->name('settings.integrations.toggle');
    Route::post('/settings/integrations/{integration}/configure', [SettingsController::class, 'configureIntegration'])->name('settings.integrations.configure');
    Route::post('/settings/integrations/{integration}/sync', [SettingsController::class, 'syncIntegration'])->name('settings.integrations.sync');
});
