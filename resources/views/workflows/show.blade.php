@extends('layouts.app')

@section('title', $workflow->name)

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('workflows.index') }}">← Workflows</a>
        <h1><bdi>{{ $workflow->name }}</bdi></h1>
        <p class="meta">
            Trigger: <strong><bdi>{{ $workflow->trigger_label }}</bdi></strong>
            · {{ $workflow->stepCount() }} step{{ $workflow->stepCount() === 1 ? '' : 's' }}
            · saved {{ $workflow->activated_at?->format('j M Y, H:i') ?? $workflow->updated_at->format('j M Y, H:i') }}
        </p>
    </div>
    <div class="page-actions">
        <span class="badge badge-status-{{ $workflow->status->value }}">{{ $workflow->status->label() }}</span>
        @if ($workflow->confidencePercent() !== null)
            <span class="badge badge-muted">Confidence {{ $workflow->confidencePercent() }}%</span>
        @endif
        <a class="btn btn-secondary btn-sm" href="{{ route('workflows.edit', $workflow) }}">Edit</a>
        @if ($workflow->isActive())
            <form method="POST" action="{{ route('workflows.archive', $workflow) }}">
                @csrf
                <button class="btn btn-quiet btn-sm" type="submit">Archive</button>
            </form>
        @else
            <form method="POST" action="{{ route('workflows.restore', $workflow) }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="submit">Restore</button>
            </form>
        @endif
    </div>
</div>

<div class="grid-2">
    <div class="col-main">
        <section class="card">
            <div class="card-head">
                <h2>Definition</h2>
                <span class="meta">In the order they run</span>
            </div>

            @forelse ($workflow->steps as $step)
                <article class="step">
                    <div class="step-pos">{{ $step->position }}</div>
                    <div class="step-main">
                        <div class="step-head">
                            <span class="badge badge-type badge-{{ $step->type->value }}">{{ $step->type->label() }}</span>
                            <h3>{{ $step->title }}</h3>
                            @if ($step->needs_review)
                                <span class="badge badge-warn">Needs review</span>
                            @endif
                        </div>
                        <p class="step-summary">{{ $step->summary() }}</p>
                        @if ($step->source_text)
                            <blockquote class="source" @if (preg_match('/[\x{0600}-\x{06FF}]/u', $step->source_text)) dir="rtl" @endif>{{ $step->source_text }}</blockquote>
                        @endif
                    </div>
                </article>
            @empty
                <p class="empty">This workflow has no steps.</p>
            @endforelse
        </section>

        <section class="card">
            <h2>Where it came from</h2>
            <p class="lede" style="margin-top:10px" @if (preg_match('/[\x{0600}-\x{06FF}]/u', $workflow->source_text)) dir="rtl" @endif>{{ $workflow->source_text }}</p>
            <p class="meta" style="margin-top:12px">
                Drafted {{ $workflow->created_at->format('j M Y, H:i') }} by {{ $workflow->parser === 'local' ? 'the local rule-based parser' : $workflow->parser }}.
                Every step above links back to the words that produced it.
            </p>
        </section>
    </div>

    <aside class="col-side">
        @include('partials.unparsed', ['workflow' => $workflow])

        @if (! empty($workflow->notes))
            <section class="card">
                <h2>Assumptions</h2>
                <ul class="list-plain" style="margin-top:10px">
                    @foreach ($workflow->notes as $note)
                        <li><span class="meta" @if (preg_match('/[\x{0600}-\x{06FF}]/u', $note)) dir="rtl" @endif>{{ $note }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('partials.preview', ['workflow' => $workflow])
    </aside>
</div>
@endsection
