<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management &amp; Provisioning - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Admin Portal &mdash; User Management &amp; Provisioning</h1>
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

        @if (session('provisioned_user'))
            @php($provisioned = session('provisioned_user'))
            <section aria-label="Provisioned Account Credentials" role="status">
                <h2>One-Time Activation Credentials</h2>
                <p>Share this one-time activation code securely with the user. It will not be shown again.</p>
                <ul>
                    <li>User Code: <strong>{{ $provisioned['user_code'] }}</strong></li>
                    <li>Campus Email: <strong>{{ $provisioned['email'] }}</strong></li>
                    <li>Role: <strong>{{ ucfirst($provisioned['role']) }}</strong></li>
                    @if (! empty($provisioned['programme']))
                        <li>Programme: <strong>{{ $provisioned['programme'] }}</strong></li>
                    @endif
                    <li>One-Time Activation Code: <code>{{ $provisioned['activation_code'] }}</code></li>
                </ul>
            </section>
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

        <section aria-label="Provision New Account">
            <h2>Provision New Campus Account</h2>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf

                <div>
                    <label for="name">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255">
                </div>

                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="student" @selected(old('role', 'student') === 'student')>Student</option>
                        <option value="lecturer" @selected(old('role') === 'lecturer')>Lecturer</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                    </select>
                </div>

                <div>
                    <label for="programme">Programme (Required for Students)</label>
                    <select id="programme" name="programme">
                        <option value="">Not Applicable (Lecturer / Admin)</option>
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                    </select>
                </div>

                <button type="submit">Provision Account</button>
            </form>
        </section>

        <section aria-label="Campus User Directory">
            <h2>Campus User Accounts</h2>
            <table>
                <thead>
                    <tr>
                        <th>User Code</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Programme</th>
                        <th>Status</th>
                        <th>Lockout State</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $account)
                        @php($isLocked = $account->locked_until !== null && $account->locked_until->isFuture())
                        <tr>
                            <td>{{ $account->user_code }}</td>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ ucfirst($account->role) }}</td>
                            <td>{{ $account->programme ?? '-' }}</td>
                            <td>
                                {{ ucfirst($account->status) }}
                                @if ($account->is_banned)
                                    (Banned)
                                @endif
                            </td>
                            <td>
                                @if ($isLocked)
                                    Locked until {{ $account->locked_until }}
                                @elseif ($account->failed_attempts > 0)
                                    {{ $account->failed_attempts }} failed attempt(s)
                                @else
                                    Normal
                                @endif
                            </td>
                            <td>
                                @if ((int) $account->id !== (int) $admin->id)
                                    @if ($account->is_banned)
                                        <form method="POST" action="{{ route('admin.users.unban', $account) }}">
                                            @csrf
                                            <button type="submit">Unban</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.ban', $account) }}">
                                            @csrf
                                            <button type="submit">Ban</button>
                                        </form>
                                    @endif
                                @else
                                    <span>Current Admin</span>
                                @endif

                                @if ($isLocked || $account->failed_attempts > 0)
                                    <form method="POST" action="{{ route('admin.users.unlock', $account) }}">
                                        @csrf
                                        <button type="submit">Unlock Account</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
