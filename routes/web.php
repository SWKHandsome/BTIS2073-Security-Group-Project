<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MockInboxController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Lecturer\CourseController as LecturerCourseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\GradeController as StudentGradeController;
use App\Http\Controllers\Student\TimetableController as StudentTimetableController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (Auth::check() && $request->session()->get('2fa_verified') === true) {
        return redirect('/dashboard');
    }

    return redirect()->route('login');
});

Route::get('/activate', [ActivationController::class, 'show'])->name('activate.show');
Route::post('/activate', [ActivationController::class, 'store'])->name('activate.store');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/otp', [TwoFactorController::class, 'show'])->name('otp.show');
Route::post('/otp', [TwoFactorController::class, 'verify'])->name('otp.verify');
Route::post('/otp/resend', [TwoFactorController::class, 'resend'])->name('otp.resend');

Route::get('/mock-inbox', [MockInboxController::class, 'index'])->name('mock-inbox.index');

Route::middleware(['auth', '2fa.verified', 'not.banned', 'idle.timeout'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/reveal', [ProfileController::class, 'reveal'])->name('profile.reveal');
    Route::match(['post', 'patch'], '/profile/phone', [ProfileController::class, 'updatePhone'])->name('profile.phone.update');
    Route::match(['post', 'patch'], '/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');

    Route::middleware(['role:student'])->prefix('student')->name('student.')->group(function (): void {
        Route::get('/timetable', [StudentTimetableController::class, 'index'])->name('timetable');
        Route::get('/grades', [StudentGradeController::class, 'index'])->name('grades.index');
        Route::get('/grades/{grade}', [StudentGradeController::class, 'show'])->name('grades.show');
    });

    Route::middleware(['role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function (): void {
        Route::get('/courses', [LecturerCourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}/grades', [LecturerCourseController::class, 'grades'])->name('courses.grades');
        Route::post('/courses/{course}/grades/{student}', [LecturerCourseController::class, 'updateGrade'])->name('courses.grades.update');
    });
});
