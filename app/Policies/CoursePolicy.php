<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /**
     * Determine whether the lecturer is assigned to teach the given course.
     */
    public function viewTeaching(User $user, Course $course): bool
    {
        return $user->role === 'lecturer'
            && (int) $course->lecturer_id === (int) $user->id;
    }
}
