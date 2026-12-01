<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mock Campus Inbox - Campus Portal</title>
</head>
<body>
    <main>
        <h1>Mock Campus Email Inbox</h1>
        <p>Messages shown here are strictly scoped to your current verification or authenticated session.</p>

        @forelse ($emails as $email)
            <article>
                <h2>{{ $email->subject }}</h2>
                <p>To: {{ $email->recipient_email }} | Sent: {{ $email->created_at }}</p>
                <pre>{{ $email->body }}</pre>
            </article>
        @empty
            <p>No messages available in your inbox.</p>
        @endforelse
    </main>
</body>
</html>
