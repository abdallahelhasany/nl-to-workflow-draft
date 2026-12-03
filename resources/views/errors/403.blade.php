@extends('layouts.app')

@section('title', 'Not allowed')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center">
    <h1>403 · Not allowed</h1>
    <p class="lede" style="margin:12px auto 20px">This workflow belongs to someone else's account.</p>
    <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
</div>
@endsection
