<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate Campus Account - Campus Portal</title>
</head>
<body>
    <main>
        <h1>Campus Account Activation</h1>
        <p>Activate your pre-provisioned student or staff account.</p>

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

        <form method="POST" action="{{ route('activate.store') }}">
            @csrf

            <div>
                <label for="user_code">User Code</label>
                <input id="user_code" name="user_code" type="text" value="{{ old('user_code') }}" required autocomplete="username">
            </div>

            <div>
                <label for="email">Campus Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
            </div>

            <div>
                <label for="activation_code">Activation Code</label>
                <input id="activation_code" name="activation_code" type="text" required>
            </div>

            <div>
                <label for="id_number">IC / Passport Number</label>
                <input id="id_number" name="id_number" type="text" value="{{ old('id_number') }}" required>
            </div>

            <div>
                <label for="phone">Phone Number</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required autocomplete="tel">
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
            </div>

            <div>
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <button type="submit">Activate Account</button>
        </form>
    </main>
</body>
</html>
