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
        Schema::table('relief_assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('relief_assignments', 'assigned_by')) {
                $table->unsignedBigInteger('assigned_by')->nullable()->after('notes');
            }

            if (!Schema::hasColumn('relief_assignments', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable()->after('assigned_by');
            }

            if (!Schema::hasColumn('relief_assignments', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('assigned_at');
            }
        });

        if (!Schema::hasTable('system_notifications')) {
            Schema::create('system_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('type');
                $table->string('title');
                $table->text('message');
                $table->string('severity')->default('info');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action_url')->nullable();
                $table->json('data')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->index(['type', 'created_at']);
                $table->index(['read_at', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_notifications');

        Schema::table('relief_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('relief_assignments', 'completed_at')) {
                $table->dropColumn('completed_at');
            }

            if (Schema::hasColumn('relief_assignments', 'assigned_at')) {
                $table->dropColumn('assigned_at');
            }

            if (Schema::hasColumn('relief_assignments', 'assigned_by')) {
                $table->dropColumn('assigned_by');
            }
        });
    }
};
