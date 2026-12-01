<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableController extends Controller
{
    /**
     * Display the authenticated student's enrolled courses and class schedule.
     */
    public function index(Request $request): View
    {
        $enrollments = Enrollment::with('course.lecturer')
            ->where('student_id', $request->user()->id)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->course?->course_code ?? '')
            ->values();

        return view('student.timetable', [
            'student' => $request->user(),
            'enrollments' => $enrollments,
        ]);
    }
}
