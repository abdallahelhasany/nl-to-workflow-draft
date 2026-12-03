<?php

namespace App\Http\Controllers;

use App\Enums\WorkflowStatus;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $workflows = Workflow::query()
            ->where('user_id', $user->id)
            ->with(['steps', 'unparsedSpans'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $drafts = Workflow::query()
            ->where('user_id', $user->id)
            ->where('status', WorkflowStatus::Draft)
            ->with(['steps', 'unparsedSpans'])
            ->latest('updated_at')
            ->get();

        $stats = [
            'active' => Workflow::query()->where('user_id', $user->id)->where('status', WorkflowStatus::Active)->count(),
            'drafts' => $drafts->count(),
            'steps' => Workflow::query()->where('user_id', $user->id)->withCount('steps')->get()->sum('steps_count'),
            'unparsed' => $drafts->sum(fn (Workflow $workflow) => $workflow->unparsedSpans->count()),
        ];

        return view('dashboard', [
            'workflows' => $workflows,
            'drafts' => $drafts,
            'stats' => $stats,
        ]);
    }
}
