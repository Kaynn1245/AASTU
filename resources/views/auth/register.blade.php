@extends('layouts.app')

@section('title', 'Register — ' . config('app.name'))

@section('content')
    <section class="auth">
        <h1>CREATE ACCOUNT</h1>

        <form method="post" action="{{ route('register.submit') }}" novalidate>
            @csrf

            <label for="name">FULL NAME</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required>
            @error('name')<p class="field-err">{{ $message }}</p>@enderror

            <label for="email">EMAIL</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')<p class="field-err">{{ $message }}</p>@enderror

            <label for="phone">PHONE (OPTIONAL)</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel">
            @error('phone')<p class="field-err">{{ $message }}</p>@enderror

            <label for="password">PASSWORD (MIN. 8 CHARACTERS)</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            @error('password')<p class="field-err">{{ $message }}</p>@enderror

            <label for="password_confirmation">CONFIRM PASSWORD</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>

            <button type="submit" class="btn-black">REGISTER</button>
        </form>

        <p class="auth-alt">ALREADY HAVE AN ACCOUNT? <a href="{{ route('login') }}" class="ul">LOGIN</a></p>
    </section>
@endsection