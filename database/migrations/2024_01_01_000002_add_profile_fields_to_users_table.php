<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laravel already created a basic `users` table for us (name, email,
     * password). Instead of re-creating it, we ADD the extra columns our
     * platform needs: phone, gender, role, institution, avatar, status.
     * This is the normal way to evolve an existing table over time.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('phone');
            $table->enum('role', ['student', 'landlord', 'admin'])->default('student')->after('gender');
            $table->foreignId('institution_id')->nullable()->after('role')
                ->constrained('institutions')->nullOnDelete();
            $table->string('avatar_path')->nullable()->after('institution_id');
            $table->boolean('is_verified')->default(false)->after('avatar_path');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn(['phone', 'gender', 'role', 'avatar_path', 'is_verified', 'status']);
        });
    }
};
