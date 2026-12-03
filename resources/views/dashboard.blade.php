@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <h1>Describe a process, get a workflow</h1>
        <p class="lede">Write what you want in plain Arabic or English. The drafter proposes a trigger, the steps in order, the conditions and the approvers, and it tells you which phrases it could not understand.</p>
    </div>
</div>

<section class="card composer">
    <form method="POST" action="{{ route('drafts.store') }}">
        @csrf
        <label>
            <span>What should happen?</span>
            <textarea id="request" name="request" placeholder="any invoice over 5000 needs my approval then finance checks it" required>{{ old('request') }}</textarea>
        </label>

        <div class="examples">
            <button type="button" class="chip" data-example="any invoice over 5000 needs my approval then finance checks it">any invoice over 5000 needs my approval then finance checks it</button>
            <button type="button" class="chip chip-ar" data-example="لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه">لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه</button>
            <button type="button" class="chip" data-example="when a support ticket is created, notify the team on slack, and escalate if the customer is angry">when a support ticket is created, notify the team on slack, and escalate if the customer is angry</button>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Draft workflow</button>
            <span class="meta">Arabic, English or a mix. Nothing is saved as active until you review it.</span>
        </div>
    </form>
</section>

<div class="stats">
    <div class="stat">
        <div class="label">Active workflows</div>
        <div class="value">{{ $stats['active'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Drafts in progress</div>
        <div class="value">{{ $stats['drafts'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Steps across workflows</div>
        <div class="value">{{ $stats['steps'] }}</div>
    </div>
    <div class="stat">
        <div class="label">Phrases still unexplained</div>
        <div class="value">{{ $stats['unparsed'] }}</div>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <h2>Recent workflows</h2>
            <a class="meta" href="{{ route('workflows.index') }}">All workflows</a>
        </div>

        @if ($workflows->isEmpty())
            <p class="empty">Nothing here yet. Draft your first workflow above.</p>
        @else
            <table class="table">
                <thead>
                <tr>
                    <th>Workflow</th>
                    <th>Trigger</th>
                    <th>Steps</th>
                    <th>Status</th>
                    <th>Updated</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($workflows as $workflow)
                    <tr>
                        <td class="name">
                            <a href="{{ $workflow->isDraft() ? route('workflows.edit', $workflow) : route('workflows.show', $workflow) }}"><bdi>{{ $workflow->name }}</bdi></a>
                        </td>
                        <td class="muted"><bdi>{{ $workflow->trigger_label }}</bdi></td>
                        <td class="num">{{ $workflow->stepCount() }}</td>
                        <td><span class="badge badge-status-{{ $workflow->status->value }}">{{ $workflow->status->label() }}</span></td>
                        <td class="muted">{{ $workflow->updated_at->diffForHumans() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Drafts waiting on you</h2>
            <a class="meta" href="{{ route('drafts.index') }}">All drafts</a>
        </div>

        @if ($drafts->isEmpty())
            <p class="empty">No drafts open. Every workflow you started has been saved or discarded.</p>
        @else
            <ul class="list-plain">
                @foreach ($drafts as $draft)
                    <li>
                        <div>
                            <a href="{{ route('workflows.edit', $draft) }}"><bdi>{{ $draft->name }}</bdi></a>
                            <div class="meta">
                                {{ $draft->stepCount() }} steps
                                @if ($draft->openSpanCount() > 0)
                                    · <span class="badge badge-warn">{{ $draft->openSpanCount() }} not understood</span>
                                @endif
                                @if ($draft->hasFlaggedSteps())
                                    · <span class="badge badge-warn">needs review</span>
                                @endif
                            </div>
                        </div>
                        <a class="btn btn-secondary btn-sm" href="{{ route('workflows.edit', $draft) }}">Open editor</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
