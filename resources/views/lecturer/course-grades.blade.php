<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->course_code }} Grade Management - Campus Portal</title>
</head>
<body>
    <header>
        <h1>{{ $course->course_code }} &mdash; {{ $course->course_name }}</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('lecturer.courses.index') }}">Back to My Teaching Courses</a>
        </nav>
    </header>

    <main>
        <p>
            Lecturer: <strong>{{ $lecturer->name }}</strong> ({{ $lecturer->user_code }}) |
            Programme: <strong>{{ $course->programme }}</strong> |
            Schedule: <strong>{{ $course->schedule_info }}</strong>
        </p>

        @if (session('status'))
            <div role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($enrollments->isEmpty())
            <p>No students are enrolled in this course yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Programme</th>
                        <th>Current Score</th>
                        <th>Grade Letter</th>
                        <th>Update Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($enrollments as $enrollment)
                        @php
                            $student = $enrollment->student;
                            $grade = $student ? $gradesByStudent->get($student->id) : null;
                        @endphp
                        @if ($student)
                            <tr>
                                <td>{{ $student->user_code }}</td>
                                <td>{{ $student->name }}</td>
                                <td>{{ $student->programme ?? 'N/A' }}</td>
                                <td>{{ $grade !== null ? $grade->score : 'Not graded' }}</td>
                                <td>{{ $grade !== null ? $grade->grade_letter : '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('lecturer.courses.grades.update', [$course, $student]) }}">
                                        @csrf
                                        <label for="score-{{ $student->id }}">Score (0-100)</label>
                                        <input id="score-{{ $student->id }}" name="score" type="number" min="0" max="100" value="{{ $grade?->score }}" required>
                                        <button type="submit">Save Grade</button>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
</body>
</html>
