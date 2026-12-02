@extends('layouts.invitation')

@section('title', 'Complete registration · '.\App\Support\FilamentStyling::brandName())

@section('content')
<section class="inv-card">
    <h1 class="inv-title">Complete your registration</h1>
    <p class="inv-description">Create your account using the invitation sent to you.</p>

    <form method="POST" action="{{ route('invitations.register.store', ['token' => $token]) }}">
        @csrf
        <div class="inv-field">
            <label class="inv-label" for="email">Invited email address</label>
            <input class="inv-input" id="email" type="email" value="{{ $invitation->email }}" readonly>
            <p class="inv-hint">This email address is linked to your invitation and cannot be changed.</p>
        </div>
        <div class="inv-field">
            <label class="inv-label" for="name">Full name</label>
            <input class="inv-input" id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus>
            @error('name')<p class="inv-error">{{ $message }}</p>@enderror
        </div>
        <div class="inv-field">
            <label class="inv-label" for="password">Password</label>
            <input class="inv-input" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            <p class="inv-hint">Use at least 12 characters.</p>
            @error('password')<p class="inv-error">{{ $message }}</p>@enderror
        </div>
        <div class="inv-field">
            <label class="inv-label" for="password_confirmation">Confirm password</label>
            <input class="inv-input" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
        </div>
        <button class="inv-button" type="submit">Create account</button>
    </form>
</section>
@endsection
