<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inter-barangay coordination: one barangay asks another for information, resources, a joint
 * activity or help, and the two admin teams talk in a thread. Purely additive (new tables only);
 * nothing is deleted, status changes are recorded as lines in the thread.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coordination_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('from_barangay_id')->constrained('barangays')->restrictOnDelete();
            $table->foreignId('to_barangay_id')->constrained('barangays')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 30);                          // information | resource | joint_activity | assistance
            $table->string('priority', 10)->default('normal');   // normal | urgent
            $table->string('subject', 150);
            $table->text('body');
            $table->string('status', 20)->default('pending');    // pending | accepted | declined | completed | cancelled
            $table->foreignId('responded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('last_message_barangay_id')->nullable()->constrained('barangays')->restrictOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['to_barangay_id', 'status']);
            $table->index(['from_barangay_id', 'status']);
            $table->index('last_message_at');
        });

        Schema::create('coordination_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coordination_request_id')->constrained('coordination_requests')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('barangay_id')->constrained('barangays')->restrictOnDelete();
            $table->text('body');
            $table->boolean('is_system')->default(false);        // "Accepted by ...", "Marked as completed", ...
            $table->timestamps();

            $table->index(['coordination_request_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coordination_messages');
        Schema::dropIfExists('coordination_requests');
    }
};
