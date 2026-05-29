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
        Schema::create("counselling_sessions", function (Blueprint $table) {
            $table->id();
            $table->string("student_id");
            $table->date("session_date");
            $table->string("session_type");
            $table->text("confidential_notes");
            $table->date("follow_up_date")->nullable();
            $table->enum("status", ["Open", "Follow-up", "Closed"])->default("Open");
            $table->unsignedBigInteger("counsellor_staff_id")->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->foreign("counsellor_staff_id")->references("id")->on("staff")->onDelete("set null");
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("counselling_sessions");
    }
};
