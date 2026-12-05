<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function owned(Blueprint $t): void
    {
        $t->id();
        $t->foreignId('user_id')->constrained()->cascadeOnDelete();
    }

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('pending_approval')->default(false);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->string('value');
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('description');
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20);
            $t->string('name', 100);
            $t->timestamps();
            $t->unique(['type', 'name']);
        });

        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('category', 100);
            $t->timestamps();
        });

        Schema::create('careers', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150)->unique();
            $t->text('description');
            $t->text('learning_tips')->nullable();
            $t->foreignId('work_area_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('career_skill', function (Blueprint $t) {
            $t->id();
            $t->foreignId('career_id')->constrained()->cascadeOnDelete();
            $t->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('required_level');
            $t->boolean('is_required')->default(true);
            $t->unique(['career_id', 'skill_id']);
        });

        Schema::create('career_category', function (Blueprint $t) {
            $t->foreignId('career_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->primary(['career_id', 'category_id']);
        });

        Schema::create('student_profiles', function (Blueprint $t) {
            $this->owned($t);
            $t->unique('user_id');
            $t->string('headline', 150)->nullable();
            $t->text('bio')->nullable();
            $t->string('program', 150)->nullable();
            $t->string('year_level', 50)->nullable();
            $t->unsignedSmallInteger('expected_graduation')->nullable();
            $t->string('visibility', 10)->default('private');
            $t->string('public_token', 64)->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('academic_records', function (Blueprint $t) {
            $this->owned($t);
            $t->string('school', 150);
            $t->string('program', 150);
            $t->unsignedSmallInteger('start_year');
            $t->unsignedSmallInteger('end_year')->nullable();
            $t->string('honors', 150)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $this->owned($t);
            $t->string('title', 150);
            $t->text('description');
            $t->string('role', 100)->nullable();
            $t->string('technologies')->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('link')->nullable();
            $t->string('file_path')->nullable();
            $t->string('file_name')->nullable();
            $t->timestamps();
        });

        Schema::create('achievements', function (Blueprint $t) {
            $this->owned($t);
            $t->string('type', 20);
            $t->string('title', 150);
            $t->string('issuer', 150)->nullable();
            $t->date('date_awarded')->nullable();
            $t->text('description')->nullable();
            $t->string('file_path')->nullable();
            $t->string('file_name')->nullable();
            $t->timestamps();
        });

        Schema::create('student_skills', function (Blueprint $t) {
            $this->owned($t);
            $t->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('proficiency');
            $t->string('evidence')->nullable();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'skill_id']);
        });

        Schema::create('career_preferences', function (Blueprint $t) {
            $this->owned($t);
            $t->unique('user_id');
            $t->json('interests');
            $t->json('work_areas');
            $t->unsignedTinyInteger('weight_skills')->default(3);
            $t->unsignedTinyInteger('weight_interests')->default(2);
            $t->unsignedTinyInteger('weight_work_area')->default(1);
            $t->timestamps();
        });

        Schema::create('career_goals', function (Blueprint $t) {
            $this->owned($t);
            $t->foreignId('career_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20);
            $t->date('target_date')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'career_id']);
        });

        Schema::create('development_activities', function (Blueprint $t) {
            $this->owned($t);
            $t->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 150);
            $t->string('status', 20);
            $t->date('due_date')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['development_activities', 'career_goals', 'career_preferences', 'student_skills', 'achievements',
            'projects', 'academic_records', 'student_profiles', 'career_category', 'career_skill', 'careers',
            'skills', 'categories', 'audit_logs', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('pending_approval'));
    }
};
