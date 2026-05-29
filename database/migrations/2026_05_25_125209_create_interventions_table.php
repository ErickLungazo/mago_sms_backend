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
        Schema::create("interventions", function (Blueprint $table) {
            $table->id();
            $table->string("student_id");
            $table->enum("type", [
                "One-on-one counselling",
                "Course transfer request",
                "Referral to HOD",
                "Peer mentorship",
                "Financial support review",
            ]);
            $table->text("action_notes");
            $table->unsignedBigInteger("logged_by_staff_id")->nullable();
            $table->enum("status", ["Pending", "In Progress", "Resolved"])->default("Pending");
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->foreign("logged_by_staff_id")->references("id")->on("staff")->onDelete("set null");
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("interventions");
    }
};
