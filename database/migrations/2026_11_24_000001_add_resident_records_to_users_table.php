<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resident records + verification (Phase 3). Non-destructive: only adds nullable / defaulted columns.
 *
 *  verification_status : pending | verified | needs_correction (used for resident / youth accounts)
 *  must_change_password: set for accounts whose first password was chosen by someone else
 *                        (admin-created residents, admins created by the Super Admin)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('address')->nullable()->after('phone');
            $table->string('purok', 50)->nullable()->after('address');
            $table->date('birthdate')->nullable()->after('purok');

            $table->string('verification_status', 20)->default('pending')->after('is_active');
            $table->timestamp('verified_at')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->string('verification_note')->nullable()->after('verified_by');
            $table->boolean('must_change_password')->default(false)->after('verification_note');

            $table->index('verification_status', 'users_verification_status_index');
        });

        // Administrators are not "verified residents"; mark them verified so no screen treats them as pending.
        DB::table('users')->whereIn('role', ['admin', 'super_admin'])->update(['verification_status' => 'verified']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex('users_verification_status_index');
            $table->dropColumn([
                'address', 'purok', 'birthdate', 'verification_status',
                'verified_at', 'verified_by', 'verification_note', 'must_change_password',
            ]);
        });
    }
};
