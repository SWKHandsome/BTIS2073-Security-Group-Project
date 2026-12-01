<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Timetable - Campus Portal</title>
</head>
<body>
    <header>
        <h1>My Course Timetable</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a> |
            <a href="{{ route('student.timetable') }}">My Timetable</a> |
            <a href="{{ route('student.grades.index') }}">My Grades</a>
        </nav>
    </header>

    <main>
        <p>Student: <strong>{{ $student->name }}</strong> ({{ $student->user_code }}) &mdash; Programme: <strong>{{ $student->programme }}</strong></p>

        @if ($enrollments->isEmpty())
            <p>You are not enrolled in any courses yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Programme</th>
                        <th>Schedule</th>
                        <th>Lecturer</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($enrollments as $enrollment)
                        <tr>
                            <td>{{ $enrollment->course?->course_code }}</td>
                            <td>{{ $enrollment->course?->course_name }}</td>
                            <td>{{ $enrollment->course?->programme }}</td>
                            <td>{{ $enrollment->course?->schedule_info }}</td>
                            <td>{{ $enrollment->course?->lecturer?->name ?? 'TBA' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</body>
</html>
