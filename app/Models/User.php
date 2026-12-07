<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// role and is_active are intentionally not fillable.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STUDENT = 'student';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'pending_approval' => 'boolean',
        ];
    }

    public function homeRoute(): string
    {
        return $this->role === self::ROLE_ADMIN ? 'admin.dashboard' : 'student.dashboard';
    }

    public function resume()
    {
        return $this->hasOne(Resume::class);
    }

    public function workExperiences()
    {
        return $this->hasMany(WorkExperience::class);
    }

    public function profile()
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function preference()
    {
        return $this->hasOne(CareerPreference::class);
    }

    public function academicRecords()
    {
        return $this->hasMany(AcademicRecord::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function achievements()
    {
        return $this->hasMany(Achievement::class);
    }

    public function studentSkills()
    {
        return $this->hasMany(StudentSkill::class);
    }

    public function careerGoals()
    {
        return $this->hasMany(CareerGoal::class);
    }

    public function activities()
    {
        return $this->hasMany(DevelopmentActivity::class);
    }

    /** Role and status are set explicitly, never through mass assignment. */
    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function statusLabel(): string
    {
        return $this->pending_approval ? 'Pending approval' : ($this->is_active ? 'Active' : 'Inactive');
    }

    public function endSessions(): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
    }
}
