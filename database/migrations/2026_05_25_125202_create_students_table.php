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
        Schema::create("students", function (Blueprint $table) {
            $table->string("id")->primary(); // Alphanumeric custom ID string
            $table->unsignedBigInteger("course_id");
            $table->string("name");
            $table->string("national_id_or_birth_cert");
            $table->string("phone");
            $table->string("county"); // Extracted directly for dashboard geographic charts
            $table->enum("gender", ["Male", "Female", "Other"]);
            $table->integer("intake_year");
            $table
                ->enum("satisfaction", ["Happy", "Neutral", "Unhappy"])
                ->default("Neutral");
            $table
                ->enum("status", ["Active", "Suspended", "Graduated"])
                ->default("Active");
            $table->text("special_needs_notes")->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table
                ->foreign("course_id")
                ->references("id")
                ->on("courses")
                ->onDelete("cascade");
            
            $table->index('course_id');
            $table->index('status');
            $table->index('intake_year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("students");
    }
};
