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
        Schema::table('satisfaction_surveys', function (Blueprint $table) {
            // Add course-specific structural columns for enhanced layout surveys
            // These columns support detailed institutional feedback on program quality

            $table->string('practical_theory_ratio')
                ->default('Perfect Balance (70/30)')
                ->nullable()
                ->after('reason_text');

            $table->string('workshop_equipment_status')
                ->default('Sufficient & Modern')
                ->nullable()
                ->after('practical_theory_ratio');

            $table->boolean('learning_materials_access')
                ->default(true)
                ->nullable()
                ->after('workshop_equipment_status');

            $table->string('curriculum_pace')
                ->default('Optimal Pace')
                ->nullable()
                ->after('learning_materials_access');

            $table->integer('attachment_confidence')
                ->default(5)
                ->nullable()
                ->after('curriculum_pace');

            $table->string('primary_academic_roadblock')
                ->default('None')
                ->nullable()
                ->after('attachment_confidence');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('satisfaction_surveys', function (Blueprint $table) {
            $table->dropColumn([
                'practical_theory_ratio',
                'workshop_equipment_status',
                'learning_materials_access',
                'curriculum_pace',
                'attachment_confidence',
                'primary_academic_roadblock',
            ]);
        });
    }
};
