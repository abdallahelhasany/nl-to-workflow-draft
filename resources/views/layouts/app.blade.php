<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
        <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Literata:wght@400;500;600;700&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workflow Draft') · Abdallah Elhasany</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            <span class="wordmark">Abdallah Elhasany</span>
            <span class="product">Workflow Draft</span>
        </a>
        @auth
            <nav class="nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @php($editingDraft = isset($workflow) && $workflow->isDraft() && request()->routeIs('workflows.edit'))
                <a href="{{ route('workflows.index') }}" class="{{ request()->routeIs('workflows.*') && ! $editingDraft ? 'active' : '' }}">Workflows</a>
                <a href="{{ route('drafts.index') }}" class="{{ request()->routeIs('drafts.*') || $editingDraft ? 'active' : '' }}">Drafts</a>
            </nav>
            <div class="userbox">
                <span class="user-name">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-quiet btn-sm" type="submit">Sign out</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="shell page">
    @if (session('status'))
        <div class="flash flash-ok">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash flash-error">
            <strong>Check this</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="shell">Abdallah Elhasany | عبدالله الحسني</div>
</footer>
<script>
document.querySelectorAll('table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
            if (td.tagName === 'TD' && heads[i] && td.colSpan < 2) { td.setAttribute('data-label', heads[i]); }
        });
    });
});
</script>
</body>
</html>
