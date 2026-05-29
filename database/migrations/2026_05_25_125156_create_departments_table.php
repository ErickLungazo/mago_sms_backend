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
        Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g., "Engineering & Technology"
                $table->string('code')->unique(); // e.g., "ENG"
                $table->unsignedBigInteger('hod_id')->nullable(); // Reference to the HOD (Staff)
                $table->string('color')->default('#0a6e4e'); // Hex color code from your UI
                $table->unsignedBigInteger('created_by')->nullable(); // Track who created
                $table->unsignedBigInteger('updated_by')->nullable(); // Track who last updated
                $table->timestamps();
                $table->softDeletes(); // For audit trail
                
                // Index frequently queried columns
                $table->index('code');
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
