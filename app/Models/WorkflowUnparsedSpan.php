<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['workflow_id', 'text', 'reason', 'position', 'resolved_at'])]
class WorkflowUnparsedSpan extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workflow, $this> */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'no_action' => 'No action recognised in this phrase',
            'unknown_terms' => 'Some words were not recognised',
            'unplaced' => 'This phrase was not turned into a step',
            'no_trigger' => 'Trigger phrase not recognised',
            default => 'Not understood',
        };
    }
}
