@extends('layouts.app')
@section('title', 'Create an account')
@section('content')
<section class="auth-shell">
    <div class="auth-intro"><x-cat class="auth-cat" kind="calico" /><h1>Create your account</h1><p>Keep your trails, scores and cat buddies when you switch devices.</p></div>
    <form class="panel auth-form" method="post" action="{{ route('register') }}" data-busy-form>
        @csrf
        <div class="field"><label for="name">Player name</label><input id="name" type="text" name="name" value="{{ old('name', session('guest_name')) }}" maxlength="30" required autocomplete="nickname" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>@error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="254" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" @error('password') aria-invalid="true" @enderror><p class="field-help" id="password-help">At least 8 characters.</p>@error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        @include('auth.guest-progress')
        <button class="button button-full" type="submit">Create account <span aria-hidden="true">→</span></button>
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        <a class="guest-link" href="{{ route('home') }}#play">Or play as a guest</a>
    </form>
</section>
@endsection
