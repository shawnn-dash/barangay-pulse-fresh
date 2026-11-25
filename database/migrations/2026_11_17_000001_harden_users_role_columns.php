<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Non-destructive follow-up to 2026_11_13_000001_add_role_and_details_to_users_table.
 *
 *  1. Residents are always approved on registration, but that earlier migration
 *     defaulted `is_approved` to false, which would lock out every account that
 *     existed before it ran. Backfill those residents as approved.
 *     (Administrators are untouched: promote them with `php artisan admin:create <email> --promote`.)
 *  2. Index `role`, which is part of every login lookup and role check.
 *
 * No rows are deleted and no columns are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'resident')
            ->where('is_approved', false)
            ->update(['is_approved' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->index('role', 'users_role_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_index');
        });
    }
};
