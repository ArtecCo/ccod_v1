<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registration Complete · CCOD</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #080b12; color: #e5e7eb; font: 15px/1.6 Arial, sans-serif; }
        main { width: min(100%, 460px); padding: 32px; border: 1px solid #263244; border-radius: 12px; background: #101827; text-align: center; }
        h1 { margin-top: 0; font-size: 24px; } p { color: #9ca3af; } a { display: inline-block; margin-top: 14px; padding: 10px 18px; border-radius: 7px; background: #2563eb; color: white; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <h1>Account created successfully</h1>
    <p>Welcome, {{ $user->name }}. Your CCOD account has been created.</p>
    <p>Your team and role access will be assigned separately by an authorized administrator.</p>
    <a href="{{ url('/admin/login') }}">Continue to sign in</a>
</main>
</body>
</html>
