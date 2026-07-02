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
        // 1. Rooms Table (Classrooms, Science Labs, Music Rooms)
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number')->unique(); // e.g., "Class 4A", "Science Lab 1"
            $table->integer('capacity')->default(40); // Maximum students allowed
            $table->timestamps();
        });

        // 2. Teachers Table
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('staff_id')->unique(); // e.g., "T001", "T002"
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        // 3. School Classes Table (The Bridge connecting subjects, teachers, and rooms)
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_name'); // e.g., "Standard 4 Mathematics"
            
            // Foreign Keys linking to teachers and rooms
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade'); 
            
            $table->integer('number_of_slots'); // How many 30-minute periods per week (e.g., 6 slots = 3 hours)
            
            // These fields will hold the final schedule when UniTime sends it back
            $table->string('assigned_day')->nullable();  // e.g., "Monday"
            $table->string('assigned_time')->nullable(); // e.g., "08:00 AM"
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('rooms');
    }
};
