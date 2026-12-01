<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades - Campus Portal</title>
</head>
<body>
    <header>
        <h1>My Academic Grades</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a> |
            <a href="{{ route('student.timetable') }}">My Timetable</a> |
            <a href="{{ route('student.grades.index') }}">My Grades</a>
        </nav>
    </header>

    <main>
        <p>Student: <strong>{{ $student->name }}</strong> ({{ $student->user_code }})</p>

        @if ($grades->isEmpty())
            <p>No grades have been recorded for your courses yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Score</th>
                        <th>Grade</th>
                        <th>Updated By</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grades as $grade)
                        <tr>
                            <td>{{ $grade->course?->course_code }}</td>
                            <td>{{ $grade->course?->course_name }}</td>
                            <td>{{ $grade->score }}</td>
                            <td>{{ $grade->grade_letter }}</td>
                            <td>{{ $grade->updatedBy?->name ?? 'Lecturer' }}</td>
                            <td><a href="{{ route('student.grades.show', $grade) }}">View Details</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</body>
</html>
