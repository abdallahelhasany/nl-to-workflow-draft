@php
    $open = $workflow->unparsedSpans->whereNull('resolved_at');
    $handled = $workflow->unparsedSpans->whereNotNull('resolved_at');
@endphp

@if ($open->isNotEmpty())
    <section class="card callout">
        <h2>Not understood</h2>
        <p class="meta">These phrases came from your request but were not turned into a step. Cover them with a step, or mark them as handled.</p>
        <ul class="unparsed-list">
            @foreach ($open as $span)
                <li>
                    <q @if (preg_match('/[\x{0600}-\x{06FF}]/u', $span->text)) dir="rtl" class="rtl" @endif>{{ $span->text }}</q>
                    <span class="meta">{{ $span->reasonLabel() }}</span>
                    <form method="POST" action="{{ route('spans.resolve', [$workflow, $span]) }}">
                        @csrf
                        <button class="btn btn-quiet btn-sm" type="submit">Mark as handled</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($handled->isNotEmpty())
    <details class="card">
        <summary class="meta">{{ $handled->count() }} phrase{{ $handled->count() === 1 ? '' : 's' }} marked as handled</summary>
        <ul class="unparsed-list">
            @foreach ($handled as $span)
                <li>
                    <q>{{ $span->text }}</q>
                    <span class="meta">Handled {{ $span->resolved_at->diffForHumans() }}</span>
                </li>
            @endforeach
        </ul>
    </details>
@endif
