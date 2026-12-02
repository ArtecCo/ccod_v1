<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete CCOD Registration</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #080b12; color: #e5e7eb; font: 15px/1.5 Arial, sans-serif; }
        .panel { width: min(100%, 460px); padding: 32px; border: 1px solid #263244; border-radius: 12px; background: #101827; box-shadow: 0 20px 60px #0008; }
        h1 { margin: 0 0 6px; font-size: 25px; } .muted { color: #9ca3af; margin: 0 0 24px; }
        label { display: block; margin: 16px 0 6px; color: #cbd5e1; font-size: 13px; }
        input { width: 100%; padding: 11px 12px; color: #f8fafc; background: #080f1c; border: 1px solid #344256; border-radius: 7px; outline: none; }
        input:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px #3b82f633; } input[readonly] { color: #94a3b8; }
        button { width: 100%; margin-top: 24px; padding: 12px; border: 0; border-radius: 7px; background: #2563eb; color: white; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; } .error { color: #fca5a5; font-size: 13px; margin-top: 5px; }
        .hint { margin-top: 7px; color: #94a3b8; font-size: 12px; } .brand { margin-top: 24px; color: #64748b; font-size: 12px; text-align: center; }
    </style>
</head>
<body>
<main class="panel">
    <h1>Welcome to CCOD</h1>
    <p class="muted">Complete your account registration using the invitation you received.</p>

    <form method="POST" action="{{ route('invitations.register.store', ['token' => $token]) }}">
        @csrf
        <label for="email">Invited email address</label>
        <input id="email" type="email" value="{{ $invitation->email }}" readonly>
        <p class="hint">This address is fixed by the invitation and cannot be changed.</p>

        <label for="name">Full name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus>
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
        <p class="hint">Use at least 12 characters.</p>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>

        <button type="submit">Create account</button>
    </form>
    <div class="brand">CCOD · Account Registration</div>
</main>
</body>
</html>
