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
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('certification_level_id')->nullable()->after('department_id');
            
            $table->foreign('certification_level_id')
                ->references('id')
                ->on('certification_levels')
                ->onDelete('set null');

            // Optionally, we could remove certification_type eventually, 
            // but let's keep it for now to avoid breaking existing data.
            $table->string('certification_type')->nullable()->change();
            $table->string('duration')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['certification_level_id']);
            $table->dropColumn('certification_level_id');
        });
    }
};
