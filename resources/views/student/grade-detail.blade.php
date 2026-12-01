<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Details - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Grade Record Details</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('student.grades.index') }}">Back to My Grades</a>
        </nav>
    </header>

    <main>
        <dl>
            <dt>Course Code</dt>
            <dd>{{ $grade->course?->course_code }}</dd>

            <dt>Course Name</dt>
            <dd>{{ $grade->course?->course_name }}</dd>

            <dt>Score</dt>
            <dd>{{ $grade->score }}</dd>

            <dt>Grade Letter</dt>
            <dd>{{ $grade->grade_letter }}</dd>

            <dt>Lecturer</dt>
            <dd>{{ $grade->course?->lecturer?->name ?? 'TBA' }}</dd>

            <dt>Updated By</dt>
            <dd>{{ $grade->updatedBy?->name ?? 'Lecturer' }}</dd>

            <dt>Last Updated</dt>
            <dd>{{ $grade->updated_at }}</dd>
        </dl>
    </main>
</body>
</html>
