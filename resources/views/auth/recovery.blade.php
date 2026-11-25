@extends('layouts.app')
@section('title', 'Account recovery')
@section('content')
<section class="auth-shell">
    <div class="auth-intro">
        <x-cat class="auth-cat" kind="silver" />
        <h1>Account recovery</h1>
        <p>Save a single-use code so you can reset your password with your account email, even when email delivery is unavailable.</p>
    </div>
    <section class="panel auth-form">
        @if($issuedCode)
            <h2>Save your recovery code</h2>
            <p>Copy or write this code down now and keep it somewhere private. It appears here once.</p>
            <label for="issued-code">Your code</label>
            <textarea id="issued-code" rows="2" readonly spellcheck="false">{{ $issuedCode }}</textarea>
            <a class="button button-full" href="{{ route('home') }}">I’ve saved my code</a>
        @else
            <h2>{{ $hasCode ? 'Replace your recovery code' : 'Create a recovery code' }}</h2>
            @if($hasCode)<p>You already have a code. Creating another will retire the previous one.</p>@endif
            <form action="{{ route('account.recovery.generate') }}" method="post" class="adventure-setup" data-busy-form>
                @csrf
                <div class="field">
                    <label for="current-password">Current password</label>
                    <input type="password" id="current-password" name="current_password" required autocomplete="current-password"
                        @error('current_password') aria-invalid="true" aria-describedby="current-error" @enderror>
                    @error('current_password')<p id="current-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="button button-full" type="submit">{{ $hasCode ? 'Replace recovery code' : 'Create recovery code' }}</button>
            </form>
        @endif
    </section>
</section>
@endsection
