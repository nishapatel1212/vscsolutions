<?php

use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalInviteController;
use App\Http\Controllers\Portal\PortalInvoiceController;
use App\Http\Controllers\Portal\PortalJobController;
use App\Http\Controllers\Portal\PortalPasswordResetController;
use App\Http\Controllers\Portal\PortalProfileController;
use App\Http\Controllers\Portal\PortalQuoteController;
use App\Http\Controllers\Portal\PortalReportController;
use App\Http\Controllers\Portal\PortalVerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Portal Routes
|--------------------------------------------------------------------------
|
| Entirely separate from the staff admin panel: own `customer` auth guard
| (config/auth.php), own layout, own permission boundary. A logged-in staff
| `web` session has no bearing on these routes, and vice versa.
*/

Route::prefix('portal')->name('portal.')->group(function () {

    // Guest-only (unauthenticated customer) routes.
    Route::middleware('guest.customer')->group(function () {
        Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
        // Login/register already throttle themselves per email+IP with a
        // friendly flashed error (see PortalAuthController) at a threshold
        // of 5-6/min — the route-level throttle here is just a much higher
        // outer backstop against raw volume (e.g. one IP hammering many
        // different emails), set well above that so it never pre-empts the
        // controller's own check and hands back a bare 429 instead.
        Route::post('/login', [PortalAuthController::class, 'login'])->middleware('throttle:30,1')->name('login.attempt');

        Route::get('/register', [PortalAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [PortalAuthController::class, 'register'])->middleware('throttle:30,1')->name('register.attempt');

        Route::get('/forgot-password', [PortalPasswordResetController::class, 'showForgot'])->name('password.request');
        Route::post('/forgot-password', [PortalPasswordResetController::class, 'sendResetLink'])->middleware('throttle:10,1')->name('password.email');
        Route::get('/reset-password/{token}', [PortalPasswordResetController::class, 'showReset'])->name('password.reset');
        Route::post('/reset-password', [PortalPasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    });

    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

    // Invite ("set your password") — signature checked inside the controller
    // so an expired link shows a friendly page instead of a raw 403.
    Route::get('/invite/{customer}', [PortalInviteController::class, 'show'])->name('invite.show');
    Route::post('/invite/{customer}', [PortalInviteController::class, 'store'])->name('invite.store');

    // Email verification (customer guard).
    Route::middleware('auth:customer')->group(function () {
        Route::get('/verify-email', [PortalVerificationController::class, 'notice'])->name('verification.notice');
        Route::post('/email/verification-notification', [PortalVerificationController::class, 'resend'])
            ->middleware('throttle:6,1')->name('verification.send');
    });
    Route::get('/verify-email/{id}/{hash}', [PortalVerificationController::class, 'verify'])
        ->middleware('throttle:10,1')->name('verification.verify');

    // Authenticated + verified portal area.
    Route::middleware(['auth:customer', 'verified:portal.verification.notice'])->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'index'])->name('dashboard');

        Route::get('/quotes', [PortalQuoteController::class, 'index'])->name('quotes.index');
        Route::get('/quotes/{quote}', [PortalQuoteController::class, 'show'])->name('quotes.show');
        Route::get('/quotes/{quote}/pdf', [PortalQuoteController::class, 'pdf'])->name('quotes.pdf');
        Route::post('/quotes/{quote}/accept', [PortalQuoteController::class, 'accept'])->name('quotes.accept');
        Route::post('/quotes/{quote}/decline', [PortalQuoteController::class, 'decline'])->name('quotes.decline');

        Route::get('/invoices', [PortalInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [PortalInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/pdf', [PortalInvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::get('/invoices/{invoice}/pay', [PortalInvoiceController::class, 'pay'])->name('invoices.pay');

        Route::get('/jobs', [PortalJobController::class, 'index'])->name('jobs.index');

        Route::get('/reports', [PortalReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [PortalReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{report}/pdf', [PortalReportController::class, 'pdf'])->name('reports.pdf');

        Route::get('/profile', [PortalProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');
    });
});
