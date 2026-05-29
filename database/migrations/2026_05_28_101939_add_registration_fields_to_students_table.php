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
        Schema::table('students', function (Blueprint $table) {
            $table->integer('age')->nullable()->after('gender');
            $table->string('home_address')->nullable()->after('county');
            $table->string('residence')->nullable()->after('home_address');
            $table->string('funding')->nullable()->after('residence');
            
            // Make existing fields nullable to allow registration from survey
            $table->string('national_id_or_birth_cert')->nullable()->change();
            $table->integer('intake_year')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['age', 'home_address', 'residence', 'funding']);
            $table->string('national_id_or_birth_cert')->nullable(false)->change();
            $table->integer('intake_year')->nullable(false)->change();
        });
    }
};
