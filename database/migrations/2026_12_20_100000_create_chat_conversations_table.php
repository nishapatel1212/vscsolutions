<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_token')->unique();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->enum('status', ['open', 'waiting', 'closed'])->default('open');
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_url')->nullable();
            // Hashed, not raw — enough to rate-limit/dedupe abusive visitors
            // without storing a real IP address against a chat transcript.
            $table->string('ip_hash')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('last_visitor_seen_at')->nullable();
            $table->timestamp('last_staff_reply_at')->nullable();
            $table->timestamp('handover_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_message_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};
