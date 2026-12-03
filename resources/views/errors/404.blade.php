@extends('layouts.app')

@section('title', 'Not found')

@section('content')
<div class="card" style="max-width:560px;margin:48px auto;text-align:center">
    <h1>404 · Not found</h1>
    <p class="lede" style="margin:12px auto 20px">That page does not exist, or the workflow was discarded.</p>
    <a class="btn btn-primary" href="{{ route('dashboard') }}">Back to the dashboard</a>
</div>
@endsection
