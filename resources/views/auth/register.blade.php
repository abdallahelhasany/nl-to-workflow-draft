@extends('layouts.app')

@section('title', 'Create an account')

@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Create an account</h1>
        <p class="lede">Every workflow you draft belongs to your account only.</p>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <label>
                <span>Name</span>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            </label>
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" required autocomplete="new-password">
            </label>
            <label>
                <span>Confirm password</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password">
            </label>
            <button class="btn btn-primary" type="submit">Create account</button>
        </form>

        <p class="auth-foot">Already have an account? <a href="{{ route('login') }}">Sign in</a>.</p>
    </div>
</div>
@endsection
