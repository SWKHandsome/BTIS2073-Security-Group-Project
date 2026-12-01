<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Verification - Campus Portal</title>
</head>
<body>
    <main>
        <h1>Two-Factor Authentication (2FA)</h1>
        <p>Enter the 6-digit verification code sent to <strong>{{ $user->email }}</strong>.</p>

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

        <form method="POST" action="{{ route('otp.verify') }}">
            @csrf

            <div>
                <label for="otp">6-Digit Verification Code</label>
                <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" required autocomplete="one-time-code">
            </div>

            <button type="submit">Verify &amp; Sign In</button>
        </form>

        <form method="POST" action="{{ route('otp.resend') }}">
            @csrf
            <button type="submit">Resend Verification Code</button>
        </form>

        <section aria-label="Mock Campus Email Inbox">
            <h2>Mock Campus Email Inbox</h2>
            <p><a href="{{ route('mock-inbox.index') }}">Open Full Mock Inbox</a></p>

            @forelse ($emails as $email)
                <article>
                    <h3>{{ $email->subject }}</h3>
                    <p>To: {{ $email->recipient_email }} | Sent: {{ $email->created_at }}</p>
                    <pre>{{ $email->body }}</pre>
                </article>
            @empty
                <p>No verification emails found for this session.</p>
            @endforelse
        </section>
    </main>
</body>
</html>
