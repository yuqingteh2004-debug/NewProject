<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Settings Table
        if (!Schema::hasTable('unitime_settings')) {
            Schema::create('unitime_settings', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->text('value')->nullable();
                $table->string('description')->nullable();
                $table->timestamps();
            });

            // Seed default settings
            $defaults = [
                ['key' => 'unitime_url', 'value' => 'http://localhost:8080/UniTime', 'description' => 'Base URL of the UniTime Server instance'],
                ['key' => 'unitime_username', 'value' => 'admin', 'description' => 'Username for UniTime Data Exchange API basic authentication'],
                ['key' => 'unitime_password', 'value' => 'admin', 'description' => 'Password for UniTime Data Exchange API basic authentication'],
                ['key' => 'unitime_term', 'value' => '2024-Spring', 'description' => 'Active UniTime Academic Session/Term'],
                ['key' => 'unitime_year', 'value' => '2024', 'description' => 'Active UniTime Year'],
                ['key' => 'unitime_campus', 'value' => 'RivervalePS', 'description' => 'UniTime Campus Identifier'],
                ['key' => 'unitime_auto_sync', 'value' => '0', 'description' => 'Enable or disable automatic background synchronization (1/0)'],
                ['key' => 'unitime_sync_frequency', 'value' => 'daily', 'description' => 'Automated background sync frequency (hourly, daily)'],
            ];

            foreach ($defaults as $default) {
                DB::table('unitime_settings')->insert(array_merge($default, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // 2. Sync Logs Table
        if (!Schema::hasTable('unitime_sync_histories')) {
            Schema::create('unitime_sync_histories', function (Blueprint $table) {
                $table->id();
                $table->string('sync_type'); // 'export', 'import', 'full'
                $table->string('status');    // 'running', 'success', 'failed'
                $table->integer('records_count')->default(0);
                $table->text('error_message')->nullable();
                $table->json('details')->nullable();
                $table->string('initiated_by')->default('system');
                $table->timestamps();
            });
        }

        // 3. Timetable Versions
        if (!Schema::hasTable('timetable_versions')) {
            Schema::create('timetable_versions', function (Blueprint $table) {
                $table->id();
                $table->string('version_name');
                $table->string('status')->default('draft'); // 'draft', 'published', 'archived'
                $table->text('description')->nullable();
                $table->string('source')->default('unitime'); // 'unitime', 'manual'
                $table->mediumText('xml_content')->nullable(); // RAW XML
                $table->timestamps();
            });
        }

        // 4. Timetable Version Entries
        if (!Schema::hasTable('timetable_version_entries')) {
            Schema::create('timetable_version_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('version_id');
                $table->string('class_code');
                $table->string('teacher_staff_id');
                $table->string('room_number');
                $table->string('subject');
                $table->string('day');
                $table->integer('period');
                $table->string('start_time');
                $table->string('end_time');
                $table->timestamps();

                $table->foreign('version_id')->references('id')->on('timetable_versions')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_version_entries');
        Schema::dropIfExists('timetable_versions');
        Schema::dropIfExists('unitime_sync_histories');
        Schema::dropIfExists('unitime_settings');
    }
};
