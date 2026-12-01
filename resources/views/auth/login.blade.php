<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Campus Portal</title>
</head>
<body>
    <main>
        <h1>Secure Campus SSO &amp; Student Portal</h1>
        <p>Sign in with your Institutional ID (e.g., S26001, LEC001, ADMIN001) or campus email.</p>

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

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div>
                <label for="identifier">User Code or Campus Email</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autocomplete="username">
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>

            <button type="submit">Continue to 2FA Verification</button>
        </form>

        <p>New pre-provisioned user? <a href="{{ route('activate.show') }}">Activate your campus account</a>.</p>
    </main>
</body>
</html>
