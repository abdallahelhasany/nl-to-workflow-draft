<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use App\Models\WorkflowUnparsedSpan;
use App\Services\Workflow\WorkflowEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class SpanController extends Controller
{
    public function resolve(Workflow $workflow, WorkflowUnparsedSpan $span, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('update', $workflow);
        abort_unless($span->workflow_id === $workflow->id, 404);

        $editor->resolveSpan($span);

        return back()->with('status', 'Marked as handled. It stays in the record but no longer needs review.');
    }
}
