<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(
        private readonly CourseService $courseService,
    ) {}

    /**
     * Display all courses, lecturer assignments, and course creation/update forms.
     */
    public function index(Request $request): View
    {
        $courses = Course::with('lecturer')
            ->withCount('enrollments')
            ->orderBy('course_code')
            ->get();

        $lecturers = User::where('role', 'lecturer')
            ->orderBy('user_code')
            ->get();

        return view('admin.courses', [
            'admin' => $request->user(),
            'courses' => $courses,
            'lecturers' => $lecturers,
        ]);
    }

    /**
     * Create a new course and auto-enroll eligible active and pending students.
     */
    public function store(Request $request): RedirectResponse
    {
        $result = $this->courseService->create(
            $request->only(['course_code', 'course_name', 'programme', 'lecturer_id', 'schedule_info']),
            $request->user(),
            (string) $request->ip()
        );

        $course = $result['course'];

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Course {$course->course_code} created with {$result['enrolled_count']} enrolled students.");
    }

    /**
     * Update only the assigned lecturer and schedule for an existing course.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $updated = $this->courseService->updateScheduleAndLecturer(
            $course,
            $request->only(['lecturer_id', 'schedule_info']),
            $request->user(),
            (string) $request->ip()
        );

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Course {$updated->course_code} schedule and lecturer updated successfully.");
    }
}
