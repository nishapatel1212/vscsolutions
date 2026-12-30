<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadWebhookController;
use App\Http\Controllers\PublicChatController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\WorkerWebhookController;
use App\Http\Controllers\MarketingSubscribeController;
use App\Http\Controllers\MarketingWebhookController;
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

// Server-to-server lead intake for a form plugin that can't post to /api/leads
// directly from the browser (e.g. WordPress MetForm's webhook action). No CORS
// needed — authenticated by the X-Lead-Api-Key header instead (LeadWebhookController).
Route::middleware('throttle:lead-webhook')->post('/leads/webhook', [LeadWebhookController::class, 'store']);

// Server-to-server worker applicant intake — same auth/throttle shape as the lead webhook.
Route::middleware('throttle:lead-webhook')->post('/workers/applicants', [WorkerWebhookController::class, 'store']);

// Email Marketing: server-to-server double opt-in subscribe + Brevo's event webhook.
Route::middleware('throttle:lead-webhook')->post('/marketing/subscribe', [MarketingSubscribeController::class, 'store']);
Route::post('/marketing/brevo-webhook/{secret}', [MarketingWebhookController::class, 'handle']);

// Stripe webhook — verifies its own signature (see StripeWebhookController), stateless like the rest of this file (no CSRF).
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle']);

// Public live-chat endpoints for the embeddable widget (public/js/lead-assistant-widget.js).
// CORS for these — and the rest of api/* — is restricted to CHAT_ALLOWED_ORIGINS once set (see config/cors.php).
Route::prefix('chat')->group(function () {
    Route::get('/config', [PublicChatController::class, 'config']);
    Route::middleware('throttle:chat-start')->post('/start', [PublicChatController::class, 'start']);
    Route::middleware('throttle:chat-send')->post('/{token}/messages', [PublicChatController::class, 'sendMessage']);
    Route::middleware('throttle:chat-poll')->get('/{token}/messages', [PublicChatController::class, 'messages']);
});
