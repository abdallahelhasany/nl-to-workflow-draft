<?php

namespace App\Http\Controllers;

use App\Enums\WorkflowStatus;
use App\Http\Requests\StoreDraftRequest;
use App\Models\Workflow;
use App\Services\Drafting\DrafterUnavailableException;
use App\Services\Workflow\DraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DraftController extends Controller
{
    public function index(Request $request): View
    {
        $drafts = Workflow::query()
            ->where('user_id', $request->user()->id)
            ->where('status', WorkflowStatus::Draft)
            ->with(['steps', 'unparsedSpans'])
            ->latest('updated_at')
            ->paginate(12);

        return view('drafts.index', ['drafts' => $drafts]);
    }

    public function store(StoreDraftRequest $request, DraftService $drafts): RedirectResponse
    {
        try {
            $workflow = $drafts->create($request->user(), $request->string('request')->toString());
        } catch (DrafterUnavailableException $e) {
            return back()
                ->withInput()
                ->withErrors(['request' => 'The drafter could not answer right now. '.$e->getMessage()]);
        }

        $count = $workflow->steps->count();
        $unparsed = $workflow->unparsedSpans->count();

        $message = $count === 0
            ? 'The drafter could not find any step in that request. Add the steps by hand below.'
            : "Drafted {$count} step".($count === 1 ? '' : 's').'. Review it, edit what is wrong, then save it.';

        if ($unparsed > 0) {
            $message .= ' '.$unparsed.' phrase'.($unparsed === 1 ? ' was' : 's were').' not understood and '.($unparsed === 1 ? 'is' : 'are').' listed below.';
        }

        return redirect()
            ->route('workflows.edit', $workflow)
            ->with('status', $message);
    }
}
