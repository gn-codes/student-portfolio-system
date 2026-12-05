<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Defaults are "visible" so portfolios that are already public look the same.
    private const PROFILE_FLAGS = ['show_about', 'show_program', 'show_academics'];

    private const ITEM_TABLES = ['projects', 'achievements', 'student_skills'];

    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $t) {
            foreach (self::PROFILE_FLAGS as $flag) {
                $t->boolean($flag)->default(true);
            }
        });

        foreach (self::ITEM_TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->boolean('is_public')->default(true));
        }

        Schema::create('project_student_skill', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_skill_id')->constrained()->cascadeOnDelete();
            $t->primary(['project_id', 'student_skill_id']);
        });

        // Carry over existing single-project links. The old column is left in place, unused.
        DB::table('project_student_skill')->insertUsing(
            ['project_id', 'student_skill_id'],
            DB::table('student_skills')->select('project_id', 'id')->whereNotNull('project_id')
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('project_student_skill');

        foreach (self::ITEM_TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('is_public'));
        }

        Schema::table('student_profiles', fn (Blueprint $t) => $t->dropColumn(self::PROFILE_FLAGS));
    }
};
