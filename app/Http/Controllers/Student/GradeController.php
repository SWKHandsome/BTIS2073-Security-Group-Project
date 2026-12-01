<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GradeController extends Controller
{
    /**
     * Display only the authenticated student's own grades.
     */
    public function index(Request $request): View
    {
        $grades = Grade::with(['course', 'updatedBy'])
            ->where('student_id', $request->user()->id)
            ->get()
            ->sortBy(fn (Grade $grade): string => $grade->course?->course_code ?? '')
            ->values();

        return view('student.grades', [
            'student' => $request->user(),
            'grades' => $grades,
        ]);
    }

    /**
     * Display a single grade record after enforcing GradePolicy::view ownership checks.
     */
    public function show(Grade $grade): View
    {
        Gate::authorize('view', $grade);

        $grade->load(['course.lecturer', 'updatedBy']);

        return view('student.grade-detail', [
            'grade' => $grade,
        ]);
    }
}
