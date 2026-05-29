<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create("courses", function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("department_id");
            $table->string("name"); // e.g., "Solar PV Technology"
            $table->string("duration"); // e.g., "2 Years"
            $table->enum("certification_type", ["NITA", "KNEC"]); // Matches prototype badge filters
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table
                ->foreign("department_id")
                ->references("id")
                ->on("departments")
                ->onDelete("cascade");
            
            $table->index('department_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("courses");
    }
};
