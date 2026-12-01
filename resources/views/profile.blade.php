<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile &amp; Security - Campus Portal</title>
</head>
<body>
    <header>
        <h1>My Profile &amp; Security Settings</h1>
        <nav aria-label="Primary Navigation">
            <a href="{{ route('dashboard') }}">Dashboard</a> |
            <a href="{{ route('profile.show') }}">My Profile &amp; Security</a> |
            <a href="{{ route('announcements.index') }}">Announcements</a>
            @if ($user->role === 'student')
                | <a href="{{ route('student.timetable') }}">My Timetable</a>
                | <a href="{{ route('student.grades.index') }}">My Grades</a>
            @endif
        </nav>
    </header>

    <main>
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

        <section aria-label="Personal Details">
            <h2>Identity &amp; Encrypted PII</h2>
            <dl>
                <dt>Full Name</dt>
                <dd>{{ $user->name }}</dd>

                <dt>User Code</dt>
                <dd>{{ $user->user_code }}</dd>

                <dt>Campus Email</dt>
                <dd>{{ $user->email }}</dd>

                <dt>Role</dt>
                <dd>{{ ucfirst($user->role) }}</dd>

                @if ($user->programme)
                    <dt>Programme</dt>
                    <dd>{{ $user->programme }}</dd>
                @endif

                <dt>IC / Passport Number</dt>
                <dd>{{ $revealedIdNumber ?? $maskedIdNumber }}</dd>

                <dt>Phone Number</dt>
                <dd>{{ $revealedPhone ?? $maskedPhone }}</dd>
            </dl>

            @if ($revealedIdNumber === null && $revealedPhone === null)
                <form method="POST" action="{{ route('profile.reveal') }}">
                    @csrf
                    <button type="submit">Reveal Full PII</button>
                </form>
            @else
                <p><a href="{{ route('profile.show') }}">Mask PII Again</a></p>
            @endif
        </section>

        <section aria-label="Update Phone Number">
            <h2>Update Phone Number</h2>
            <form method="POST" action="{{ route('profile.phone.update') }}">
                @csrf

                <div>
                    <label for="phone">New Phone Number</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required autocomplete="tel">
                </div>

                <div>
                    <label for="phone_current_password">Current Password</label>
                    <input id="phone_current_password" name="current_password" type="password" required autocomplete="current-password">
                </div>

                <button type="submit">Update Phone Number</button>
            </form>
        </section>

        <section aria-label="Change Password">
            <h2>Change Password</h2>
            <p>Passwords must be at least 10 characters and include uppercase, lowercase, a digit, and a special character.</p>
            <form method="POST" action="{{ route('profile.password.update') }}">
                @csrf

                <div>
                    <label for="password_current_password">Current Password</label>
                    <input id="password_current_password" name="current_password" type="password" required autocomplete="current-password">
                </div>

                <div>
                    <label for="password">New Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password">
                </div>

                <div>
                    <label for="password_confirmation">Confirm New Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                </div>

                <button type="submit">Change Password</button>
            </form>
        </section>
    </main>
</body>
</html>
