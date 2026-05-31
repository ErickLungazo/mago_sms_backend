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
        // 1. Optimize STAFF table
        Schema::table('staff', function (Blueprint $table) {
            // Add is_approved index if not exists (it was added in a later migration usually)
            $table->index('is_approved');
            $table->index('name');
        });

        // 2. Optimize USERS table
        Schema::table('users', function (Blueprint $table) {
            // Ensure staff_id index exists (already unique from previous migration)
            // Add student_id index if it exists
            if (Schema::hasColumn('users', 'student_id')) {
                $table->index('student_id');
            }
        });

        // 3. Optimize STUDENTS table
        Schema::table('students', function (Blueprint $table) {
            $table->index('name');
            $table->index('gender');
        });

        // 4. Ensure Cascade Deletes for all relationships
        
        // INTERVENTIONS: Already has onDelete('cascade') for student_id and onDelete('set null') for staff
        
        // COUNSELLING_SESSIONS: Already has onDelete('cascade') for student_id and onDelete('set null') for staff
        
        // CLUBS: Already has onDelete('set null') for staff and students
        
        // SATISFACTION_SURVEYS: Already has onDelete('cascade') for student_id
        
        // JOB_PLACEMENTS: Already has onDelete('cascade') for student_id

        // 5. Additional Indexing for Performance
        Schema::table('interventions', function (Blueprint $table) {
            $table->index('type');
        });

        Schema::table('counselling_sessions', function (Blueprint $table) {
            $table->index('session_type');
        });

        Schema::table('job_placements', function (Blueprint $table) {
            $table->index('placement_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropIndex(['is_approved']);
            $table->dropIndex(['name']);
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'student_id')) {
                $table->dropIndex(['student_id']);
            }
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['gender']);
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->dropIndex(['type']);
        });

        Schema::table('counselling_sessions', function (Blueprint $table) {
            $table->dropIndex(['session_type']);
        });

        Schema::table('job_placements', function (Blueprint $table) {
            $table->dropIndex(['placement_type']);
        });
    }
};
