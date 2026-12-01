<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden - Campus Portal</title>
</head>
<body>
    <main>
        <h1>403 &mdash; Access Denied</h1>
        <p>You do not have permission to access this resource. This unauthorized access attempt has been recorded.</p>
        <p>
            @auth
                <a href="{{ route('dashboard') }}">Return to Dashboard</a>
            @else
                <a href="{{ route('login') }}">Return to Sign In</a>
            @endauth
        </p>
    </main>
</body>
</html>
