<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Grade;
use App\Models\User;

class GradePolicy
{
    /**
     * Determine whether the user can view a specific grade record.
     */
    public function view(User $user, Grade $grade): bool
    {
        if ($user->role === 'student') {
            return (int) $grade->student_id === (int) $user->id;
        }

        if ($user->role === 'lecturer') {
            return (int) $grade->course()->value('lecturer_id') === (int) $user->id;
        }

        return $user->role === 'admin';
    }

    /**
     * Determine whether the lecturer can update grades for the given course.
     */
    public function updateForCourse(User $user, Course $course): bool
    {
        return $user->role === 'lecturer'
            && (int) $course->lecturer_id === (int) $user->id;
    }
}
