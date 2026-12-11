<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links a career to the courses (categories of type "course") it fits. A career with no rows here applies
 * to every course. Career matching does not read this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_course', function (Blueprint $t) {
            $t->foreignId('career_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->primary(['career_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_course');
    }
};
