<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [AccountController::class, 'showRegister'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1,register');
});

// Reachable with or without a session, so a one-time link always opens.
Route::get('/reset-password/{token}', [AccountController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:5,1,reset')->name('password.update');

Route::get('/p/{token}', [Student\PortfolioController::class, 'publicView'])->middleware('throttle:60,1,public')->name('portfolio.public');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account', [AccountController::class, 'settings'])->name('account');
    Route::get('/password', fn () => redirect()->route('account'));
    Route::put('/password', [AccountController::class, 'changePassword'])->middleware('throttle:5,1,password')->name('password.change');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/logs', [Admin\DashboardController::class, 'logs'])->name('logs');
    Route::get('/settings', [Admin\DashboardController::class, 'settings'])->name('settings');
    Route::put('/settings', [Admin\DashboardController::class, 'saveSettings'])->name('settings.save');
    Route::put('/settings/rules', [Admin\DashboardController::class, 'saveRules'])->name('settings.rules');

    Route::get('/students/export', [Admin\StudentController::class, 'export'])->name('students.export');
    Route::resource('students', Admin\StudentController::class)->except('destroy');
    Route::post('/students/{student}/toggle', [Admin\StudentController::class, 'toggle'])->name('students.toggle');
    Route::post('/students/{student}/reset', [Admin\StudentController::class, 'reset'])->name('students.reset');

    Route::controller(Admin\CareerSuggestionController::class)->group(function () {
        Route::post('/careers/suggest', 'store')->middleware('throttle:10,1,ai')->name('careers.suggest');
        Route::post('/careers/course-ideas', 'courseIdeas')->middleware('throttle:10,1,ai')->name('careers.course-ideas.request');
        Route::get('/careers/course-ideas', 'showCourseIdeas')->name('careers.course-ideas');
        Route::get('/careers/suggestion', 'show')->name('careers.suggestion');
        Route::post('/careers/suggestion', 'apply')->name('careers.suggestion.apply');
        Route::delete('/careers/suggestion', 'destroy')->name('careers.suggestion.discard');
    });
    Route::resource('careers', Admin\CareerController::class)->except('show');
    Route::post('/careers/{career}/skills', [Admin\CareerController::class, 'addSkill'])->name('careers.skills.add');
    Route::delete('/careers/{career}/skills/{skill}', [Admin\CareerController::class, 'removeSkill'])->name('careers.skills.remove');
    Route::resource('skills', Admin\SkillController::class)->except('show');
    Route::resource('categories', Admin\CategoryController::class)->except('show');
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    $portfolio = Student\PortfolioController::class;
    Route::get('/', [$portfolio, 'dashboard'])->name('dashboard');
    Route::get('/profile', [$portfolio, 'profile'])->name('profile');
    Route::put('/profile', [$portfolio, 'saveProfile'])->name('profile.save');
    Route::get('/preview', [$portfolio, 'preview'])->name('preview');
    Route::get('/feedback', [Student\FeedbackController::class, 'show'])->name('feedback');
    Route::post('/feedback', [Student\FeedbackController::class, 'store'])->middleware('throttle:5,10,ai-feedback')->name('feedback.request');
    Route::get('/resume', [Student\ResumeController::class, 'edit'])->name('resume');
    Route::put('/resume', [Student\ResumeController::class, 'save'])->name('resume.save');
    Route::get('/resume/preview', [Student\ResumeController::class, 'preview'])->name('resume.preview');
    Route::get('/resume/pdf', [Student\ResumeController::class, 'pdf'])->name('resume.pdf');
    Route::get('/resume/review', [Student\ResumeReviewController::class, 'show'])->name('review');
    Route::post('/resume/review/upload', [Student\ResumeReviewController::class, 'upload'])->middleware('throttle:10,10,ai-review-upload')->name('review.upload');
    Route::post('/resume/review', [Student\ResumeReviewController::class, 'store'])->middleware('throttle:10,10,ai-review')->name('review.request');
    Route::get('/jobs/{career}', [Student\JobFinderController::class, 'show'])->name('jobs');
    Route::post('/jobs/{career}', [Student\JobFinderController::class, 'store'])->middleware('throttle:5,10,ai-jobs')->name('jobs.request');
    Route::get('/jobs/{career}/open', [Student\JobFinderController::class, 'open'])->name('jobs.open');
    Route::get('/learning', [Student\LearningController::class, 'show'])->name('learning');
    Route::post('/learning', [Student\LearningController::class, 'store'])->middleware('throttle:5,10,ai-learning')->name('learning.request');
    Route::get('/learning/open', [Student\LearningController::class, 'open'])->name('learning.open');
    Route::post('/learning/activity', [Student\LearningController::class, 'addActivity'])->name('learning.activity');
    Route::get('/calibrate', [$portfolio, 'calibrate'])->name('calibrate');
    Route::put('/calibrate', [$portfolio, 'saveCalibration'])->name('calibrate.save');
    Route::get('/careers', [$portfolio, 'careers'])->name('careers');
    Route::get('/matches', [$portfolio, 'matches'])->name('matches');
    Route::post('/matches/goal', [$portfolio, 'addGoal'])->name('matches.goal');
    Route::get('/reports/portfolio', [$portfolio, 'portfolioPdf'])->name('reports.portfolio');
    Route::get('/reports/career', [$portfolio, 'careerPdf'])->name('reports.career');
    Route::get('/files/{type}/{id}', [$portfolio, 'file'])->name('files');

    Route::resource('academics', Student\AcademicController::class)->except('show');
    Route::resource('skills', Student\SkillController::class)->except('show');
    Route::resource('projects', Student\ProjectController::class)->except('show');
    Route::resource('achievements', Student\AchievementController::class)->except('show');
    Route::resource('experience', Student\ExperienceController::class)->except('show')->parameters(['experience' => 'experience']);
    Route::resource('goals', Student\GoalController::class)->except('show');
    Route::resource('activities', Student\ActivityController::class)->except('show');
});
