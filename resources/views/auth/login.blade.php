@extends('layouts.app')

@section('title', 'Login — ' . config('app.name'))

@section('content')
    <section class="auth">
        <h1>LOGIN</h1>

        <form method="post" action="{{ route('login.submit') }}" novalidate>
            @csrf

            <label for="email">EMAIL</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')<p class="field-err">{{ $message }}</p>@enderror

            <label for="password">PASSWORD</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            @error('password')<p class="field-err">{{ $message }}</p>@enderror

            <label class="check"><input type="checkbox" name="remember" value="1"> REMEMBER ME</label>

            <button type="submit" class="btn-black">LOGIN</button>
        </form>

        <p class="auth-alt">NO ACCOUNT? <a href="{{ route('register') }}" class="ul">REGISTER</a></p>
    </section>
@endsection