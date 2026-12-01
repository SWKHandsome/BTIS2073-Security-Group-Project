<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Teaching Courses - Campus Portal</title>
</head>
<body>
    <header>
        <h1>My Teaching Courses &amp; Timetable</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a> |
            <a href="{{ route('lecturer.courses.index') }}">My Teaching Courses</a>
        </nav>
    </header>

    <main>
        <p>Lecturer: <strong>{{ $lecturer->name }}</strong> ({{ $lecturer->user_code }})</p>

        @if ($courses->isEmpty())
            <p>You are not assigned to any courses yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Programme</th>
                        <th>Schedule</th>
                        <th>Enrolled Students</th>
                        <th>Grades</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $course)
                        <tr>
                            <td>{{ $course->course_code }}</td>
                            <td>{{ $course->course_name }}</td>
                            <td>{{ $course->programme }}</td>
                            <td>{{ $course->schedule_info }}</td>
                            <td>{{ $course->enrollments_count }}</td>
                            <td><a href="{{ route('lecturer.courses.grades', $course) }}">Manage Grades</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</body>
</html>
