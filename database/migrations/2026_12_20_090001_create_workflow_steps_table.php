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
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('step_order')->default(0);
            $table->enum('channel', ['sms', 'email']);
            $table->foreignId('sms_template_id')->nullable()->constrained('sms_templates')->nullOnDelete();
            $table->foreignId('email_template_id')->nullable()->constrained('email_templates')->nullOnDelete();
            // Delay before this step fires, measured from the previous step
            // (or from workflow start, for the first step).
            $table->unsignedInteger('delay_value')->default(0);
            $table->enum('delay_unit', ['hours', 'days'])->default('hours');
            // Optional cancel condition, evaluated against the related
            // record's attribute just before this step would send — e.g.
            // field=status, operator=!=, value=sent cancels the run once a
            // sent quote is no longer 'sent'.
            $table->string('stop_if_field')->nullable();
            $table->enum('stop_if_operator', ['=', '!='])->nullable();
            $table->string('stop_if_value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_steps');
    }
};
