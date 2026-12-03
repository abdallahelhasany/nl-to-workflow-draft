@extends('layouts.app')

@section('title', 'Drafts')

@section('content')
<div class="page-head">
    <div>
        <h1>Drafts</h1>
        <p class="lede">Every request you drafted stays here until you save it as an active workflow or discard it.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Draft a new workflow</a>
    </div>
</div>

<section class="card">
    @if ($drafts->isEmpty())
        <p class="empty">No drafts open. Describe a process on the dashboard to start one.</p>
    @else
        <table class="table">
            <thead>
            <tr>
                <th>Draft</th>
                <th>Trigger</th>
                <th>Language</th>
                <th>Steps</th>
                <th>Not understood</th>
                <th>Confidence</th>
                <th>Updated</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($drafts as $draft)
                <tr>
                    <td class="name"><a href="{{ route('workflows.edit', $draft) }}"><bdi>{{ $draft->name }}</bdi></a></td>
                    <td class="muted"><bdi>{{ $draft->trigger_label }}</bdi></td>
                    <td class="muted">{{ strtoupper($draft->language) }}</td>
                    <td class="num">{{ $draft->stepCount() }}</td>
                    <td class="num">
                        @if ($draft->openSpanCount() > 0)
                            <span class="badge badge-warn">{{ $draft->openSpanCount() }}</span>
                        @else
                            <span class="muted">0</span>
                        @endif
                    </td>
                    <td class="num">{{ $draft->confidencePercent() !== null ? $draft->confidencePercent().'%' : '—' }}</td>
                    <td class="muted">{{ $draft->updated_at->diffForHumans() }}</td>
                    <td><a class="btn btn-secondary btn-sm" href="{{ route('workflows.edit', $draft) }}">Open editor</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div style="margin-top:16px">{{ $drafts->links() }}</div>
    @endif
</section>
@endsection
