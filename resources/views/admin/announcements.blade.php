<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - Campus Portal</title>
</head>
<body>
    <header>
        <h1>Admin Portal &mdash; Manage Campus Announcements</h1>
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

        <section aria-label="Publish Announcement">
            <h2>Publish New Announcement</h2>
            <form method="POST" action="{{ route('admin.announcements.store') }}">
                @csrf

                <div>
                    <label for="title">Title</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="255">
                </div>

                <div>
                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="4" required maxlength="5000">{{ old('content') }}</textarea>
                </div>

                <button type="submit">Publish Announcement</button>
            </form>
        </section>

        <section aria-label="Published Announcements">
            <h2>Published Campus Announcements</h2>
            @forelse ($announcements as $announcement)
                <article>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ $announcement->content }}</p>
                    <p><small>Posted by {{ $announcement->author?->name ?? 'Administrator' }} on {{ $announcement->created_at }}</small></p>

                    <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="title-{{ $announcement->id }}">Edit Title</label>
                            <input id="title-{{ $announcement->id }}" name="title" type="text" value="{{ $announcement->title }}" required maxlength="255">
                        </div>

                        <div>
                            <label for="content-{{ $announcement->id }}">Edit Content</label>
                            <textarea id="content-{{ $announcement->id }}" name="content" rows="3" required maxlength="5000">{{ $announcement->content }}</textarea>
                        </div>

                        <button type="submit">Save Changes</button>
                    </form>

                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Delete Announcement</button>
                    </form>
                </article>
            @empty
                <p>No announcements have been published yet.</p>
            @endforelse
        </section>
    </main>
</body>
</html>
