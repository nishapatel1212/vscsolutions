<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('first_name')->nullable();
            $table->string('company_name')->nullable();
            $table->string('phone')->nullable();
            $table->json('tags')->nullable();
            $table->enum('consent_type', ['express', 'inferred_relationship', 'inferred_published']);
            $table->string('consent_source');
            $table->string('consent_note')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->enum('status', ['subscribed', 'pending', 'unsubscribed', 'bounced', 'complained'])->default('pending');
            $table->string('unsubscribe_token')->unique();
            $table->string('confirm_token')->nullable()->unique();
            $table->timestamp('last_emailed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_contacts');
    }
};
