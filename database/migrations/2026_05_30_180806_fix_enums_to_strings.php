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
        Schema::table('interventions', function (Blueprint $table) {
            $table->string('type')->change();
            $table->string('status')->change();
        });

        Schema::table('job_placements', function (Blueprint $table) {
            $table->string('placement_type')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No easy way to go back to specific enums without potentially losing data if strings don't match exactly,
        // but for a prototype, we can just leave it as string.
    }
};
