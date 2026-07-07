<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            if (!Schema::hasColumn('school_classes', 'number_of_slots')) {
                $table->integer('number_of_slots')->default(1)->after('student_count');
            }

            if (!Schema::hasColumn('school_classes', 'assigned_day')) {
                $table->string('assigned_day')->nullable()->after('subject');
            }

            if (!Schema::hasColumn('school_classes', 'assigned_time')) {
                $table->string('assigned_time')->nullable()->after('assigned_day');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            if (Schema::hasColumn('school_classes', 'assigned_time')) {
                $table->dropColumn('assigned_time');
            }

            if (Schema::hasColumn('school_classes', 'assigned_day')) {
                $table->dropColumn('assigned_day');
            }

            if (Schema::hasColumn('school_classes', 'number_of_slots')) {
                $table->dropColumn('number_of_slots');
            }
        });
    }
};
