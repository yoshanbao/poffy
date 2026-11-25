@extends('layouts.app')
@section('title', 'Recover your account')
@section('content')
<section class="auth-shell">
    <div class="auth-intro">
        <x-cat class="auth-cat" kind="silver" />
        <h1>Recover your account</h1>
        <p>{{ $emailAvailable ? 'Choose a recovery method for your account.' : 'Email delivery is unavailable on this installation. Use a code you saved while signed in.' }}</p>
        <a href="{{ route('login') }}">Back to login</a>
    </div>
    <section class="panel auth-form">
        @if($emailAvailable)
            <form method="post" action="{{ route('password.email') }}" class="adventure-setup" data-busy-form>
                @csrf
                <h2>Get a password reset link</h2>
                <div class="field"><label for="link-email">Account email</label>
                    <input id="link-email" type="email" name="email" required autocomplete="email" value="{{ old('email') }}">
                    @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="button">Email reset link</button>
            </form>
            <details class="play-options" @if($errors->code->any()) open @endif><summary>Use my saved recovery code</summary>
        @endif
        <form method="post" action="{{ route('password.code') }}" class="adventure-setup" data-busy-form>
            @csrf
            <h2>Use a recovery code</h2>
            <div class="field">
                <label for="code-email">Account email</label>
                <input id="code-email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}">
                @error('email', 'code')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="recovery-code">Saved recovery code</label>
                <input id="recovery-code" name="recovery_code" type="password" maxlength="80" required autocomplete="off" spellcheck="false">
                @error('recovery_code', 'code')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="new-password">New password (at least 8 characters)</label>
                <input id="new-password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
                @error('password', 'code')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="confirm-password">Confirm new password</label>
                <input id="confirm-password" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="button">Reset with code</button>
        </form>
        @if($emailAvailable)</details>@endif
    </section>
</section>
@endsection
