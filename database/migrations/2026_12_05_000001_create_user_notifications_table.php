<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Additive only: a new table, nothing existing is touched.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barangay_id')->nullable()->constrained()->nullOnDelete();
            $table->string('section', 40);          // which sidebar item shows the red dot
            $table->string('title', 160);
            $table->string('body', 255)->nullable();
            $table->string('url', 255)->nullable(); // path inside the app, e.g. /resident/service-requests/SR-26-ABC123
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'section']);
            $table->index(['user_id', 'url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
