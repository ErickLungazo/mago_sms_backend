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
        Schema::table('certification_levels', function (Blueprint $table) {
            $table->string('duration_type')->default('Months')->after('duration_months'); // Years, Months, Weeks
            $table->integer('period_count')->nullable()->after('duration_type'); // Replaces or complements duration_months
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certification_levels', function (Blueprint $table) {
            $table->dropColumn(['duration_type', 'period_count']);
        });
    }
};
