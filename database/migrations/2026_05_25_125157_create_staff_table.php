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
        Schema::create('staff', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('department_id');
                $table->string('name'); // e.g., "Ms. Akinyi Grace"
                $table->string('role_title')->default('Teacher'); // Teacher, HOD, Counsellor, etc.
                $table->string('phone')->nullable();
                $table->string('email')->unique();
                $table->string('specialisation')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                // Foreign key constraint
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
                
                // Index frequently queried columns
                $table->index('email');
                $table->index('department_id');
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
