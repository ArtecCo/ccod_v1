<?php

use App\Http\Controllers\ClientPortalNotificationController;
use App\Http\Controllers\SubscriptionMetricsController;
use App\Http\Controllers\ReportExportDownloadController;
use App\Http\Controllers\DocumentationPdfController;
use App\Http\Controllers\UserInvitationRegistrationController;
use App\Http\Controllers\DeveloperInvitationRegistrationController;
use App\Http\Controllers\PasswordManagementController;
use Filament\Http\Middleware\SetUpPanel;
use Illuminate\Support\Facades\Route;

Route::get('/invitations/register/{token}', [UserInvitationRegistrationController::class, 'show'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->middleware([SetUpPanel::class . ':admin', 'throttle:10,1'])
    ->name('invitations.register.show');
Route::post('/invitations/register/{token}', [UserInvitationRegistrationController::class, 'store'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->middleware([SetUpPanel::class . ':admin', 'throttle:5,1'])
    ->name('invitations.register.store');

Route::view('/invitations/unavailable', 'auth.invitation-unavailable')
    ->middleware(SetUpPanel::class . ':admin')
    ->name('invitations.register.unavailable');
Route::view('/invitations/complete', 'auth.invitation-complete')
    ->middleware(SetUpPanel::class . ':admin')
    ->name('invitations.register.complete');


Route::get('/developer-invitations/register/{token}', [DeveloperInvitationRegistrationController::class, 'show'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->middleware([SetUpPanel::class . ':developer', 'throttle:10,1'])
    ->name('developer-invitations.register.show');
Route::post('/developer-invitations/register/{token}', [DeveloperInvitationRegistrationController::class, 'store'])
    ->where('token', '[A-Za-z0-9_-]+')
    ->middleware([SetUpPanel::class . ':developer', 'throttle:5,1'])
    ->name('developer-invitations.register.store');


foreach ([
    'admin' => 'web',
    'developer' => 'developers',
] as $passwordPanel => $passwordGuard) {
    Route::get('/password/forgot/'.$passwordPanel, [PasswordManagementController::class, 'forgot'])
        ->middleware([SetUpPanel::class . ':' . $passwordPanel, 'throttle:10,1'])
        ->defaults('panel', $passwordPanel)
        ->name('password-management.forgot.'.$passwordPanel);

    Route::post('/password/forgot/'.$passwordPanel, [PasswordManagementController::class, 'reset'])
        ->middleware([SetUpPanel::class . ':' . $passwordPanel, 'throttle:5,1'])
        ->defaults('panel', $passwordPanel)
        ->name('password-management.reset.'.$passwordPanel);

    Route::get('/password/change/'.$passwordPanel, [PasswordManagementController::class, 'change'])
        ->middleware([SetUpPanel::class . ':' . $passwordPanel, 'auth:'.$passwordGuard, 'throttle:10,1'])
        ->defaults('panel', $passwordPanel)
        ->name('password-management.change.'.$passwordPanel);

    Route::post('/password/change/'.$passwordPanel, [PasswordManagementController::class, 'update'])
        ->middleware([SetUpPanel::class . ':' . $passwordPanel, 'auth:'.$passwordGuard, 'throttle:5,1'])
        ->defaults('panel', $passwordPanel)
        ->name('password-management.update.'.$passwordPanel);
}

Route::middleware('auth:developers')->get('/developer/reports/{report}/download/{file}', [ReportExportDownloadController::class, 'download'])->name('developer.reports.download');

Route::middleware('auth:web')->get('/documentations/{documentation}/pdf', DocumentationPdfController::class)
    ->name('documentations.pdf');

Route::middleware('auth:web')->get('/system-docs/{systemDoc}/pdf', [DocumentationPdfController::class, 'systemDoc'])
    ->name('system-docs.pdf');

Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/data', [ClientPortalNotificationController::class, 'index'])->name('index');
    Route::post('/{notification}/read', [ClientPortalNotificationController::class, 'read'])->name('read');
    Route::post('/read-all', [ClientPortalNotificationController::class, 'readAll'])->name('mark-all-read');
});

Route::middleware('auth:web,developers')->prefix('subscriptions/{subscription:subscription_id}/metrics')->name('subscriptions.metrics.')->group(function (): void {
    Route::get('/resources', [SubscriptionMetricsController::class, 'resources'])->name('resources');
    Route::get('/graphs', [SubscriptionMetricsController::class, 'graphs'])->name('graphs');
    Route::post('/graphs', [SubscriptionMetricsController::class, 'storeGraph'])->name('graphs.store');
    Route::delete('/graphs/{graph}', [SubscriptionMetricsController::class, 'deleteGraph'])->name('graphs.destroy');
    Route::get('/graphs/{graph}/data', [SubscriptionMetricsController::class, 'data'])->name('graphs.data');
});

Route::get('/sync-report/latest', function () {
    $path = storage_path('logs/scheduler/reports/latest.json');

    abort_unless(is_file($path), 404, 'No synchronization report has been generated yet.');

    $report = json_decode((string) file_get_contents($path), true);

    abort_unless(is_array($report) && isset($report['modules']), 404, 'The synchronization report is invalid.');

    return response()
        ->view('reports.sync-report', ['report' => $report])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->name('sync-report.latest');
