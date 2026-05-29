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
        Schema::create("satisfaction_surveys", function (Blueprint $table) {
            $table->id();
            $table->string("student_id");
            $table->enum("satisfaction_rating", ["Happy", "Neutral", "Unhappy"]);
            $table->string("influencer"); // Enrollment Influencer [Self, Parent, etc]
            $table->enum("retention_intent", ["Yes", "No", "Uncertain"]);
            $table->string("alternative_course_id")->nullable();
            $table->string("primary_challenge"); // roadblock
            $table->text("reason_text")->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("satisfaction_surveys");
    }
};
