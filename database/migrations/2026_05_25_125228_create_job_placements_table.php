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
        Schema::create("job_placements", function (Blueprint $table) {
            $table->id();
            $table->string("student_id");
            $table->string("employer_name");
            $table->string("position_role");
            $table->date("start_date");
            $table->decimal("salary", 10, 2)->nullable();
            $table->enum("placement_type", ["Employment", "Self-Employed"]);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->index(['student_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("job_placements");
    }
};
