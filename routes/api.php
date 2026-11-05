<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public endpoint for the website's contact form (latinelectrical.com.au).
Route::middleware('throttle:10,1')->post('/leads', [LeadController::class, 'store']);

// Stripe webhook — verifies its own signature (see StripeWebhookController), stateless like the rest of this file (no CSRF).
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle']);
