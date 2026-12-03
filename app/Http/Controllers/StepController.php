<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStepRequest;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Services\Workflow\WorkflowEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StepController extends Controller
{
    public function store(StoreStepRequest $request, Workflow $workflow, WorkflowEditor $editor): RedirectResponse
    {
        $editor->addStep($workflow, $request->validated());

        return back()->with('status', 'Step added at the end of the workflow.');
    }

    public function update(StoreStepRequest $request, Workflow $workflow, WorkflowStep $step, WorkflowEditor $editor): RedirectResponse
    {
        abort_unless($step->workflow_id === $workflow->id, 404);

        $editor->updateStep($step, $request->validated());

        return back()->with('status', 'Step updated.');
    }

    public function destroy(Workflow $workflow, WorkflowStep $step, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('update', $workflow);
        abort_unless($step->workflow_id === $workflow->id, 404);

        $editor->deleteStep($step);

        return back()->with('status', 'Step removed.');
    }

    public function move(Request $request, Workflow $workflow, WorkflowStep $step, WorkflowEditor $editor): RedirectResponse
    {
        Gate::authorize('update', $workflow);
        abort_unless($step->workflow_id === $workflow->id, 404);

        $direction = $request->string('direction')->toString();

        if (! in_array($direction, ['up', 'down'], true)) {
            return back()->withErrors(['direction' => 'Move a step up or down.']);
        }

        $editor->moveStep($step, $direction);

        return back()->with('status', 'Step order updated.');
    }
}
