<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('student_number')->unique(); // STU-YYYY-XXXX
            $table->string('grade');                    // e.g. Grade 11
            $table->string('class')->nullable();        // e.g. 11B
            $table->enum('seller_level', ['bronze', 'silver', 'gold'])->default('bronze');
            $table->boolean('is_verified')->default(false);
            $table->integer('total_sales')->default(0);
            $table->decimal('seller_rating', 3, 2)->default(0.00);
            $table->integer('events_participated')->default(0);
            $table->string('phone')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
