<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('municipality');
            $table->string('province');
            $table->string('address')->nullable();
            $table->string('contact_number', 30)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            // The same barangay name can exist in different municipalities/provinces.
            $table->unique(['name', 'municipality', 'province']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangays');
    }
};
