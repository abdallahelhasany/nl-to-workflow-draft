@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Sign in</h1>
        <p class="lede">Describe a process in Arabic or English and get an editable workflow draft.</p>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-primary" type="submit">Sign in</button>
        </form>

        <p class="auth-foot">
            Demo accounts: <strong>demo@workflow.test</strong> and <strong>admin@workflow.test</strong> / <strong>password</strong>.
            New here? <a href="{{ route('register') }}">Create an account</a>.
        </p>
    </div>
</div>
@endsection
