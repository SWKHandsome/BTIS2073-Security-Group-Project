<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Admin Portal &mdash; Lightweight Course Management</h1>
        <nav aria-label="Admin Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('admin.users.index') }}">User Management</a> |
            <a href="{{ route('admin.courses.index') }}">Course Management</a> |
            <a href="{{ route('admin.announcements.index') }}">Manage Announcements</a> |
            <a href="{{ route('admin.security.index') }}">Security &amp; IDS Dashboard</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign Out</button>
        </form>
    </header>

    <main>
        <p>Signed in as Administrator: <strong>{{ $admin->name }}</strong> ({{ $admin->user_code }})</p>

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

        <section aria-label="Create Course">
            <h2>Create New Course &amp; Auto-Enroll Students</h2>
            <form method="POST" action="{{ route('admin.courses.store') }}">
                @csrf

                <div>
                    <label for="course_code">Course Code</label>
                    <input id="course_code" name="course_code" type="text" value="{{ old('course_code') }}" required maxlength="20" placeholder="e.g. BTIS2093">
                </div>

                <div>
                    <label for="course_name">Course Name</label>
                    <input id="course_name" name="course_name" type="text" value="{{ old('course_name') }}" required maxlength="255">
                </div>

                <div>
                    <label for="programme">Programme</label>
                    <select id="programme" name="programme" required>
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                        <option value="ALL" @selected(old('programme') === 'ALL')>ALL (All Programmes)</option>
                    </select>
                </div>

                <div>
                    <label for="lecturer_id">Assigned Lecturer</label>
                    <select id="lecturer_id" name="lecturer_id" required>
                        @foreach ($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected((string) old('lecturer_id') === (string) $lecturer->id)>
                                {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="schedule_info">Schedule &amp; Venue</label>
                    <input id="schedule_info" name="schedule_info" type="text" value="{{ old('schedule_info') }}" required maxlength="255" placeholder="e.g. Fri 14:00-17:00, Lab B301">
                </div>

                <button type="submit">Create Course</button>
            </form>
        </section>

        <section aria-label="Existing Courses">
            <h2>Campus Courses</h2>
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Programme</th>
                        <th>Enrolled Students</th>
                        <th>Assigned Lecturer &amp; Schedule</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($courses as $course)
                        <tr>
                            <td>{{ $course->course_code }}</td>
                            <td>{{ $course->course_name }}</td>
                            <td>{{ $course->programme }}</td>
                            <td>{{ $course->enrollments_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.courses.update', $course) }}">
                                    @csrf
                                    @method('PATCH')

                                    <label for="lecturer-{{ $course->id }}">Lecturer</label>
                                    <select id="lecturer-{{ $course->id }}" name="lecturer_id" required>
                                        @foreach ($lecturers as $lecturer)
                                            <option value="{{ $lecturer->id }}" @selected((int) $course->lecturer_id === (int) $lecturer->id)>
                                                {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <label for="schedule-{{ $course->id }}">Schedule</label>
                                    <input id="schedule-{{ $course->id }}" name="schedule_info" type="text" value="{{ $course->schedule_info }}" required maxlength="255">

                                    <button type="submit">Update Assignment</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
