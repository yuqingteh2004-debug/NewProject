<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Adds roles: 'admin', 'teacher', or 'student'
            $table->string('role')->default('student')->after('email');
            // Stores what class the student belongs to (e.g. 'Class 1A')
            $table->string('cohort_name')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'cohort_name']);
        });
    }
};
