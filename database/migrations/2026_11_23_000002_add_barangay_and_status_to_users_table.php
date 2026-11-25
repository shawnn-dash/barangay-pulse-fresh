<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links users to a barangay and adds an account on/off switch.
 * Non-destructive: both columns are added with safe defaults, no rows are changed.
 *
 *  - barangay_id : NULL for the Super Admin (platform level). Existing users stay NULL
 *                  until a Super Admin assigns them (Super Admin > Residents).
 *  - is_active   : lets the Super Admin deactivate an account without deleting its history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('barangay_id')->nullable()->after('role')
                ->constrained('barangays')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('is_approved');

            $table->index(['barangay_id', 'role'], 'users_barangay_role_index');
            $table->index('is_active', 'users_is_active_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['barangay_id']);
            $table->dropIndex('users_barangay_role_index');
            $table->dropIndex('users_is_active_index');
            $table->dropColumn(['barangay_id', 'is_active']);
        });
    }
};
