<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(
        private readonly SecurityLogger $securityLogger,
    ) {}

    /**
     * Display only the courses assigned to the authenticated lecturer.
     */
    public function index(Request $request): View
    {
        $lecturer = $request->user();

        $courses = Course::withCount('enrollments')
            ->where('lecturer_id', $lecturer->id)
            ->orderBy('course_code')
            ->get();

        return view('lecturer.courses', [
            'lecturer' => $lecturer,
            'courses' => $courses,
        ]);
    }

    /**
     * Display enrolled students and grades for a course owned by the lecturer.
     */
    public function grades(Request $request, Course $course): View
    {
        Gate::authorize('viewTeaching', $course);

        $enrollments = Enrollment::with('student')
            ->where('course_id', $course->id)
            ->get()
            ->sortBy(fn (Enrollment $enrollment): string => $enrollment->student?->user_code ?? '')
            ->values();

        $gradesByStudent = Grade::where('course_id', $course->id)
            ->get()
            ->keyBy('student_id');

        return view('lecturer.course-grades', [
            'lecturer' => $request->user(),
            'course' => $course,
            'enrollments' => $enrollments,
            'gradesByStudent' => $gradesByStudent,
        ]);
    }

    /**
     * Create or update a grade for an enrolled student in a lecturer-owned course.
     */
    public function updateGrade(Request $request, Course $course, User $student): RedirectResponse
    {
        Gate::authorize('updateForCourse', [Grade::class, $course]);

        $isEnrolled = $student->role === 'student'
            && Enrollment::where('course_id', $course->id)
                ->where('student_id', $student->id)
                ->exists();

        if (! $isEnrolled) {
            abort(422, 'The selected student is not enrolled in this course.');
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $score = (int) $validated['score'];
        $gradeLetter = self::computeGradeLetter($score);
        $lecturer = $request->user();

        Grade::updateOrCreate(
            [
                'student_id' => $student->id,
                'course_id' => $course->id,
            ],
            [
                'score' => $score,
                'grade_letter' => $gradeLetter,
                'updated_by' => $lecturer->id,
            ]
        );

        $this->securityLogger->log(
            'GRADE_UPDATED',
            'info',
            $lecturer->id,
            (string) $request->ip(),
            "Lecturer {$lecturer->user_code} updated grade for {$student->user_code} in {$course->course_code} ({$score} / {$gradeLetter})."
        );

        return redirect()
            ->route('lecturer.courses.grades', $course)
            ->with('status', "Grade updated for {$student->name} ({$student->user_code}): {$score} ({$gradeLetter}).");
    }

    /**
     * Convert a numeric score (0-100) into the campus portal letter grade.
     */
    public static function computeGradeLetter(int $score): string
    {
        return match (true) {
            $score >= 80 => 'A',
            $score >= 75 => 'A-',
            $score >= 70 => 'B+',
            $score >= 65 => 'B',
            $score >= 60 => 'B-',
            $score >= 50 => 'C',
            default => 'F',
        };
    }
}
