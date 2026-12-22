<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('suburb')->nullable();
            $table->enum('role', ['electrician', 'apprentice', 'trade_assistant']);
            $table->string('licence_no')->nullable();
            $table->date('licence_expiry')->nullable();
            $table->boolean('white_card')->default(false);
            $table->string('white_card_no')->nullable();
            $table->enum('employment_type', ['casual', 'abn', 'either'])->default('casual');
            $table->string('abn')->nullable();
            // ['mon','tue','wed','thu','fri','sat','sun']
            $table->json('days_available')->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->boolean('own_transport')->default(false);
            $table->text('notes')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('source')->default('website');
            $table->string('external_id')->nullable()->unique();
            $table->enum('status', ['applicant', 'active', 'inactive', 'rejected'])->default('applicant');
            $table->timestamp('licence_alert_sent_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
