<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_experiences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 150);
            $t->string('organization', 150);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('resumes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete()->unique();
            $t->string('template', 20)->default('classic');
            $t->string('headline', 150)->nullable();
            $t->text('summary')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('location', 100)->nullable();
            $t->boolean('show_email')->default(false);
            $t->text('links')->nullable();
            // Ids of the records the student ticked for each section.
            $t->json('selection')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
        Schema::dropIfExists('work_experiences');
    }
};
