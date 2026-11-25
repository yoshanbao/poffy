@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<section class="auth-shell">
    <div class="auth-intro"><x-cat class="auth-cat" kind="silver" /><h1>Log in to Poffy</h1><p>Pick up your saved trail and visit the buddies you’ve collected.</p></div>
    <form class="panel auth-form" method="post" action="{{ route('login') }}" data-busy-form>
        @csrf
        <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>@error('password')<p id="password-error" class="field-error">{{ $message }}</p>@enderror</div>
        <a href="{{ route('password.request') }}">Forgot your password?</a>
        <label class="checkbox-label"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in</label>
        @include('auth.guest-progress')
        <button class="button button-full" type="submit">Log in <span aria-hidden="true">→</span></button>
        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
        <a class="guest-link" href="{{ route('home') }}#play">Or play as a guest</a>
    </form>
</section>
@endsection
