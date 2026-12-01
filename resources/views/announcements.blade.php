<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Announcements - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Campus Announcements</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a>
            @if (auth()->user()?->role === 'student')
                | <a href="{{ route('student.timetable') }}">My Timetable</a>
                | <a href="{{ route('student.grades.index') }}">My Grades</a>
            @endif
        </nav>
    </header>

    <main>
        @forelse ($announcements as $announcement)
            <article>
                <h2>{{ $announcement->title }}</h2>
                <p>{{ $announcement->content }}</p>
                <p><small>Posted by {{ $announcement->author?->name ?? 'Campus Administration' }} on {{ $announcement->created_at }}</small></p>
            </article>
        @empty
            <p>No campus announcements have been posted yet.</p>
        @endforelse
    </main>
</body>
</html>
