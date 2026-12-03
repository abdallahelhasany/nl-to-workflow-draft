@extends('layouts.app')

@section('title', 'Workflows')

@section('content')
<div class="page-head">
    <div>
        <h1>Workflows</h1>
        <p class="lede">Saved definitions. Each one is a real record: trigger, ordered steps, conditions and approvers.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Draft a new workflow</a>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2>Active</h2>
        <span class="meta">{{ $active->count() }} active</span>
    </div>

    @if ($active->isEmpty())
        <p class="empty">No active workflow yet. Save a draft to make it active.</p>
    @else
        <table class="table">
            <thead>
            <tr>
                <th>Workflow</th>
                <th>Trigger</th>
                <th>Steps</th>
                <th>Confidence</th>
                <th>Updated</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($active as $workflow)
                <tr>
                    <td class="name"><a href="{{ route('workflows.show', $workflow) }}"><bdi>{{ $workflow->name }}</bdi></a></td>
                    <td class="muted"><bdi>{{ $workflow->trigger_label }}</bdi></td>
                    <td class="num">{{ $workflow->stepCount() }}</td>
                    <td class="num">{{ $workflow->confidencePercent() !== null ? $workflow->confidencePercent().'%' : '—' }}</td>
                    <td class="muted">{{ $workflow->updated_at->diffForHumans() }}</td>
                    <td><a class="btn btn-secondary btn-sm" href="{{ route('workflows.show', $workflow) }}">View</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>

<section class="card">
    <div class="card-head">
        <h2>Archived</h2>
        <span class="meta">{{ $archived->count() }} archived</span>
    </div>

    @if ($archived->isEmpty())
        <p class="empty">Nothing archived.</p>
    @else
        <table class="table">
            <thead>
            <tr>
                <th>Workflow</th>
                <th>Trigger</th>
                <th>Steps</th>
                <th>Archived</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($archived as $workflow)
                <tr>
                    <td class="name"><a href="{{ route('workflows.show', $workflow) }}"><bdi>{{ $workflow->name }}</bdi></a></td>
                    <td class="muted"><bdi>{{ $workflow->trigger_label }}</bdi></td>
                    <td class="num">{{ $workflow->stepCount() }}</td>
                    <td class="muted">{{ $workflow->archived_at?->diffForHumans() }}</td>
                    <td>
                        <form method="POST" action="{{ route('workflows.restore', $workflow) }}">
                            @csrf
                            <button class="btn btn-quiet btn-sm" type="submit">Restore</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
