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
        Schema::create("clubs", function (Blueprint $table) {
            $table->id();
            $table->string("name");
            $table->string("department_scope")->default("All departments");
            $table->unsignedBigInteger("patron_staff_id")->nullable();
            $table->string("student_leader_id")->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table
                ->foreign("patron_staff_id")
                ->references("id")
                ->on("staff")
                ->onDelete("set null");
            $table
                ->foreign("student_leader_id")
                ->references("id")
                ->on("students")
                ->onDelete("set null");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists("clubs");
    }
};
