<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5: announcements, activities (+ registrations), infrastructure projects (+ updates)
 * and the Freedom Wall (posts, replies, likes, reports). Every table is barangay-owned.
 * Records are archived / soft-deleted, never hard-deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('category', 60);
            $table->string('audience_purok', 50)->nullable();   // null = everyone in the barangay
            $table->boolean('is_urgent')->default(false);
            $table->string('banner_path')->nullable();
            $table->string('status', 20)->default('draft');     // draft | published | archived
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status', 'published_at']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('category', 60);
            $table->string('participation', 20)->default('open'); // open | youth
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('venue');
            $table->text('description');
            $table->unsignedInteger('capacity')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status', 'starts_at']);
        });

        Schema::create('activity_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 24)->unique();
            $table->foreignId('activity_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('registered'); // registered | cancelled | attended | absent
            $table->timestamps();

            $table->unique(['activity_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('location');
            $table->string('category', 60);
            $table->decimal('budget', 14, 2)->nullable();
            $table->string('fund_source')->nullable();
            $table->date('start_date')->nullable();
            $table->date('target_date')->nullable();
            $table->date('completed_on')->nullable();
            $table->string('phase', 20)->default('planned');    // planned | ongoing | completed | on_hold | cancelled
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('banner_path')->nullable();
            $table->string('status', 20)->default('draft');     // publication: draft | published | archived
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['barangay_id', 'status', 'phase']);
        });

        Schema::create('project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('progress');
            $table->string('phase', 20)->nullable();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('feedback_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);                          // feedback | suggestion | concern | appreciation
            $table->text('message');
            $table->unsignedTinyInteger('rating')->nullable();   // 1-5
            $table->boolean('is_anonymous')->default(false);     // hidden from other residents, never from admins
            $table->string('status', 20)->nullable();            // open | in_review | resolved (concerns & suggestions)
            $table->boolean('is_hidden')->default(false);        // moderation
            $table->string('hidden_reason')->nullable();
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['barangay_id', 'is_hidden', 'created_at']);
        });

        Schema::create('feedback_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_post_id')->constrained('feedback_posts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->boolean('is_official')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('feedback_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_post_id')->constrained('feedback_posts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['feedback_post_id', 'user_id']);
        });

        Schema::create('feedback_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_post_id')->constrained('feedback_posts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reason');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['feedback_post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_reports');
        Schema::dropIfExists('feedback_likes');
        Schema::dropIfExists('feedback_replies');
        Schema::dropIfExists('feedback_posts');
        Schema::dropIfExists('project_updates');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('activity_registrations');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('announcements');
    }
};
