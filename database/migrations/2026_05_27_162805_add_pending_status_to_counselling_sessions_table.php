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
        // For SQLite, modifying enums is tricky, but Laravel's table() handle it mostly
        // For this project we can just use string or update the enum if supported
        Schema::table('counselling_sessions', function (Blueprint $table) {
            $table->string('status')->default('Pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('counselling_sessions', function (Blueprint $table) {
            $table->enum('status', ['Open', 'Follow-up', 'Closed'])->default('Open')->change();
        });
    }
};
