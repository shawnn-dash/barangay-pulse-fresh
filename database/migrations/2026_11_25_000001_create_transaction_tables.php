<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: resident transactions. Four modules share one shape (reference number, barangay,
 * resident, status, admin remarks, who handled it) plus one shared status-history table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 24)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 30);
            $table->string('purpose');
            $table->text('details')->nullable();
            $table->unsignedTinyInteger('copies')->default(1);
            $table->unsignedTinyInteger('household_members')->nullable();
            $table->decimal('monthly_income', 10, 2)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('admin_remarks')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('blotter_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 24)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('incident_type', 60);
            $table->date('incident_date');
            $table->string('incident_time', 5)->nullable();
            $table->string('location');
            $table->text('description');
            $table->string('respondent_name')->nullable();
            $table->string('respondent_address')->nullable();
            $table->text('witnesses')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('admin_remarks')->nullable();   // visible to the resident
            $table->text('internal_notes')->nullable();  // admin only, never shown to the resident
            $table->dateTime('hearing_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('health_appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 24)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 60);
            $table->date('preferred_date');
            $table->string('preferred_time', 20);
            $table->text('concern')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->string('scheduled_time', 5)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('admin_remarks')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('community_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 24)->unique();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('category', 60);
            $table->string('title');
            $table->text('description');
            $table->string('location');
            $table->string('attachment_path')->nullable(); // private disk, served only through an authorised route
            $table->string('status', 30)->default('pending');
            $table->text('admin_remarks')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('transaction_status_histories', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_type', 60);
            $table->unsignedBigInteger('transaction_id');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('remarks')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['transaction_type', 'transaction_id'], 'tx_history_subject_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_status_histories');
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('health_appointments');
        Schema::dropIfExists('blotter_reports');
        Schema::dropIfExists('service_requests');
    }
};
