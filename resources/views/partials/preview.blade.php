@php($preview = session('preview'))

<section class="card">
    <h2>Preview with a sample input</h2>
    <p class="meta">Runs the saved definition with the numbers you give it. Nothing is stored and nothing is sent.</p>

    <form method="POST" action="{{ route('workflows.preview', $workflow) }}" style="margin-top:14px">
        @csrf
        <label>
            <span>Amount</span>
            <input type="number" name="amount" step="0.01" min="0" value="{{ old('amount', $preview['input']['amount'] ?? '') }}" placeholder="6000">
        </label>
        <label>
            <span>Quantity</span>
            <input type="number" name="quantity" min="0" value="{{ old('quantity', $preview['input']['quantity'] ?? '') }}" placeholder="1">
        </label>
        <label>
            <span>Requester role</span>
            <input type="text" name="requester_role" dir="auto" value="{{ old('requester_role', $preview['input']['requester_role'] ?? '') }}" placeholder="manager">
        </label>
        <label>
            <span>Event</span>
            <input type="text" name="event" dir="auto" value="{{ old('event', $preview['input']['event'] ?? $workflow->trigger_label) }}">
        </label>
        <button class="btn btn-secondary btn-sm" type="submit">Run preview</button>
    </form>

    @if ($preview)
        <div class="preview-result">
            <p class="verdict">{{ $preview['summary']['verdict'] }}</p>
            <ol class="trace">
                @foreach ($preview['trace'] as $row)
                    <li class="trace-row trace-{{ $row['outcome'] }}">
                        <span class="dot"></span>
                        <div>
                            <div class="trace-head">
                                <strong>{{ $row['position'] }}. {{ $row['title'] }}</strong>
                                <span class="badge badge-type badge-{{ $row['type'] }}">{{ $row['type_label'] }}</span>
                            </div>
                            <p class="trace-detail">{{ $row['detail'] }}</p>
                            <p class="meta">{{ $row['at'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="meta">
                {{ $preview['summary']['waiting_for_approval'] }} waiting for approval ·
                {{ $preview['summary']['delays'] }} delay{{ $preview['summary']['delays'] === 1 ? '' : 's' }} ·
                finished {{ \Illuminate\Support\Carbon::parse($preview['finished_at'])->format('D j M Y, H:i') }}
            </p>
        </div>
    @endif
</section>
