@extends('layouts.app')
@section('title', 'Choose a new password')
@section('content')
<section class="auth-shell"><form method="post" action="{{ route('password.update') }}" class="panel auth-form">
    @csrf
    <h1>Choose a new password</h1>
    <label for="email">Account email</label><input id="email" type="email" name="email" required autocomplete="email" value="{{ old('email', $email ?? '') }}">
    @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="password">New password (at least 8 characters)</label><input type="password" name="password" id="password" required minlength="8" maxlength="72" autocomplete="new-password">
    @error('password')<p class="field-error">{{ $message }}</p>@enderror
    <label for="confirm">Confirm new password</label><input type="password" name="password_confirmation" id="confirm" required autocomplete="new-password">
    <button type="submit" class="button">Save password</button>
    <a href="{{ route('login') }}">Back to login</a>
</form></section>
@endsection
