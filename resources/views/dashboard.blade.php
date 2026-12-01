<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Campus Portal Dashboard</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a>
            @if ($user->role === 'student')
                | <a href="{{ route('student.timetable') }}">My Timetable</a>
                | <a href="{{ route('student.grades.index') }}">My Grades</a>
            @elseif ($user->role === 'admin')
                | <a href="{{ route('admin.users.index') }}">User Management</a>
                | <a href="{{ route('admin.courses.index') }}">Course Management</a>
                | <a href="{{ route('admin.announcements.index') }}">Manage Announcements</a>
                | <a href="{{ route('admin.security.index') }}">Security &amp; IDS Dashboard</a>
            @endif
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign Out</button>
        </form>
    </header>

    <main>
        <section aria-label="Account Summary">
            <h2>Welcome, {{ $user->name }}</h2>
            <p>User Code: <strong>{{ $user->user_code }}</strong> | Role: <strong>{{ ucfirst($user->role) }}</strong>@if ($user->programme) | Programme: <strong>{{ $user->programme }}</strong>@endif</p>
        </section>

        @if ($user->role === 'student')
            <section aria-label="Student Quick Overview">
                <h2>Academic Overview</h2>
                <ul>
                    <li>Enrolled Courses: <strong>{{ $enrolledCount }}</strong> &mdash; <a href="{{ route('student.timetable') }}">View Timetable</a></li>
                    <li>Published Grades: <strong>{{ $gradesCount }}</strong> &mdash; <a href="{{ route('student.grades.index') }}">View Grades</a></li>
                </ul>
            </section>
        @endif

        <section aria-label="Latest Announcements">
            <h2>Latest Campus Announcements</h2>
            @forelse ($announcements as $announcement)
                <article>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ $announcement->content }}</p>
                    <p><small>Posted by {{ $announcement->author?->name ?? 'Campus Administration' }} on {{ $announcement->created_at }}</small></p>
                </article>
            @empty
                <p>No campus announcements available.</p>
            @endforelse
            <p><a href="{{ route('announcements.index') }}">View All Announcements</a></p>
        </section>
    </main>
</body>
</html>
