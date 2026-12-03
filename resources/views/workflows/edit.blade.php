@extends('layouts.app')

@section('title', $workflow->name)

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('drafts.index') }}">← Drafts</a>
        <h1><bdi>{{ $workflow->name }}</bdi></h1>
        <p class="meta">
            Trigger: <strong><bdi>{{ $workflow->trigger_label }}</bdi></strong>
            · {{ strtoupper($workflow->language) }}
            · {{ $workflow->parser === 'local' ? 'local rule-based parser' : $workflow->parser }}
            · {{ $workflow->stepCount() }} step{{ $workflow->stepCount() === 1 ? '' : 's' }}
        </p>
    </div>
    <div class="page-actions">
        <span class="badge badge-status-{{ $workflow->status->value }}">{{ $workflow->status->label() }}</span>
        @if ($workflow->confidencePercent() !== null)
            <span class="badge {{ $workflow->confidencePercent() < 60 ? 'badge-warn' : 'badge-ok' }}">Draft confidence {{ $workflow->confidencePercent() }}%</span>
        @endif
    </div>
</div>

<div class="grid-2">
    <div class="col-main">
        <section class="card">
            <h2>Workflow details</h2>
            <form method="POST" action="{{ route('workflows.update', $workflow) }}" style="margin-top:12px">
                @csrf
                @method('PATCH')
                <div class="field-row">
                    <label>
                        <span>Name</span>
                        <input type="text" name="name" dir="auto" value="{{ old('name', $workflow->name) }}" maxlength="120" required>
                    </label>
                    <label>
                        <span>Trigger</span>
                        <input type="text" name="trigger_label" dir="auto" value="{{ old('trigger_label', $workflow->trigger_label) }}" maxlength="160">
                    </label>
                </div>
                <button class="btn btn-secondary btn-sm" type="submit">Save details</button>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Steps, in order</h2>
                <span class="meta">Reordering saves immediately</span>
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
                        @if ($step->review_note)
                            <p class="note">{{ $step->review_note }}</p>
                        @endif
                        @if ($step->source_text)
                            <blockquote class="source" @if (preg_match('/[\x{0600}-\x{06FF}]/u', $step->source_text)) dir="rtl" @endif>{{ $step->source_text }}</blockquote>
                        @endif

                        <div class="step-actions">
                            <form method="POST" action="{{ route('steps.move', [$workflow, $step]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button class="btn btn-quiet btn-sm" type="submit" @disabled($loop->first)>Move up</button>
                            </form>
                            <form method="POST" action="{{ route('steps.move', [$workflow, $step]) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button class="btn btn-quiet btn-sm" type="submit" @disabled($loop->last)>Move down</button>
                            </form>
                            <form method="POST" action="{{ route('steps.destroy', [$workflow, $step]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>

                        <details class="editor">
                            <summary>Edit this step</summary>
                            <form method="POST" action="{{ route('steps.update', [$workflow, $step]) }}" data-step-form>
                                @csrf
                                @method('PATCH')
                                @include('partials.step-fields', ['step' => $step])
                                <button class="btn btn-primary btn-sm" type="submit">Save step</button>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <p class="empty">No steps yet. Add one below, or discard this draft and try a clearer request.</p>
            @endforelse

            <details class="editor" style="margin-top:18px">
                <summary>Add a step</summary>
                <form method="POST" action="{{ route('steps.store', $workflow) }}" data-step-form>
                    @csrf
                    @include('partials.step-fields', ['step' => null])
                    <button class="btn btn-secondary btn-sm" type="submit">Add step</button>
                </form>
            </details>
        </section>
    </div>

    <aside class="col-side">
        @include('partials.unparsed', ['workflow' => $workflow])

        @if (! empty($workflow->notes))
            <section class="card">
                <h2>What the drafter assumed</h2>
                <ul class="list-plain" style="margin-top:10px">
                    @foreach ($workflow->notes as $note)
                        <li><span class="meta" @if (preg_match('/[\x{0600}-\x{06FF}]/u', $note)) dir="rtl" @endif>{{ $note }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('partials.preview', ['workflow' => $workflow])

        <section class="card">
            <h2>{{ $workflow->isDraft() ? 'Save this workflow' : 'Workflow actions' }}</h2>
            @if ($workflow->isDraft())
                <p class="meta" style="margin-bottom:14px">Saving makes this a real definition: it appears in your workflow list with these steps in this order.</p>
                <form method="POST" action="{{ route('workflows.activate', $workflow) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Save as active workflow</button>
                </form>
                <form method="POST" action="{{ route('workflows.destroy', $workflow) }}" style="margin-top:10px">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-quiet btn-sm" type="submit">Discard draft</button>
                </form>
            @else
                <p class="meta" style="margin-bottom:14px">This workflow is {{ strtolower($workflow->status->label()) }}. Edits save straight into the saved definition.</p>
                <div class="form-actions">
                    <a class="btn btn-secondary btn-sm" href="{{ route('workflows.show', $workflow) }}">View workflow</a>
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
            @endif

            <dl class="definition" style="margin-top:18px">
                <dt>Original request</dt>
                <dd @if (preg_match('/[\x{0600}-\x{06FF}]/u', $workflow->source_text)) dir="rtl" @endif>{{ $workflow->source_text }}</dd>
                <dt>Drafted</dt>
                <dd>{{ $workflow->created_at->format('j M Y, H:i') }}</dd>
                <dt>Parser</dt>
                <dd>{{ $workflow->parser }}</dd>
            </dl>
        </section>
    </aside>
</div>
@endsection
