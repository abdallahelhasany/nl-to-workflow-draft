<?php

namespace App\Http\Controllers;

use App\Enums\WorkflowStatus;
use App\Http\Requests\PreviewRequest;
use App\Http\Requests\UpdateWorkflowRequest;
use App\Models\Workflow;
use App\Services\Workflow\Previewer;
use App\Services\Workflow\WorkflowEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WorkflowController extends Controller
{
    public function index(Request $request): View
    {
        $base = Workflow::query()->where('user_id', $request->user()->id);

        $active = (clone $base)
            ->where('status', WorkflowStatus::Active)
            ->with('steps')
            ->latest('updated_at')
            ->get();

        $archived = (clone $base)
            ->where('status', WorkflowStatus::Archived)
            ->with('steps')
            ->latest('archived_at')
            ->get();

        return view('workflows.index', [
            'active' => $active,
            'archived' => $archived,
        ]);
    }

    public function show(Workflow $workflow): View|RedirectResponse
    {
        Gate::authorize('view', $workflow);

        if ($workflow->isDraft()) {
            return redirect()->route('workflows.edit', $workflow);
        }

        $workflow->load(['steps', 'unparsedSpans']);

        return view('workflows.show', ['workflow' => $workflow]);
    }

    public function edit(Workflow $workflow): View
    {
        Gate::authorize('update', $workflow);

        $workflow->load(['steps', 'unparsedSpans']);

        return view('workflows.edit', ['workflow' => $workflow]);
    }

    public function update(UpdateWorkflowRequest $request, Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        $editor->rename($workflow, $request->string('name')->toString(), $request->input('trigger_label'));

        return back()->with('status', 'Workflow details saved.');
    }

    public function activate(Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('activate', $workflow);

        $editor->activate($workflow);

        return redirect()
            ->route('workflows.show', $workflow)
            ->with('status', 'Workflow saved and active. The preview below uses the saved definition.');
    }

    public function archive(Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('archive', $workflow);

        $editor->archive($workflow);

        return redirect()->route('workflows.index')->with('status', 'Workflow archived. It stays readable but no longer active.');
    }

    public function restore(Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('archive', $workflow);

        $editor->restore($workflow);

        return redirect()->route('workflows.show', $workflow)->with('status', 'Workflow restored to active.');
    }

    public function destroy(Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('delete', $workflow);

        if (! $workflow->isDraft()) {
            return back()->withErrors(['workflow' => 'Only drafts can be discarded. Archive an active workflow instead.']);
        }

        $editor->discard($workflow);

        return redirect()->route('drafts.index')->with('status', 'Draft discarded.');
    }

    public function preview(PreviewRequest $request, Workflow $workflow, Previewer $previewer): RedirectResponse
    {
        Gate::authorize('view', $workflow);

        $input = array_filter([
            'event' => $request->input('event'),
            'amount' => $request->input('amount'),
            'quantity' => $request->input('quantity'),
            'requester_role' => $request->input('requester_role'),
        ], fn ($value) => $value !== null && $value !== '');

        $result = $previewer->preview($workflow, $input);

        return back()->with('preview', $result->toArray());
    }
}
