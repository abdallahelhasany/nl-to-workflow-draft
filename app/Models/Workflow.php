<?php

namespace App\Models;

use App\Enums\StepType;
use App\Enums\TriggerKind;
use App\Enums\WorkflowStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'name', 'trigger_kind', 'trigger_label', 'source_text',
    'language', 'parser', 'status', 'confidence', 'notes', 'activated_at', 'archived_at',
])]
class Workflow extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_kind' => TriggerKind::class,
            'status' => WorkflowStatus::class,
            'confidence' => 'float',
            'notes' => 'array',
            'activated_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<WorkflowStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('position');
    }

    /** @return HasMany<WorkflowUnparsedSpan, $this> */
    public function unparsedSpans(): HasMany
    {
        return $this->hasMany(WorkflowUnparsedSpan::class)->orderBy('position');
    }

    /** @return HasMany<WorkflowUnparsedSpan, $this> */
    public function openUnparsedSpans(): HasMany
    {
        return $this->unparsedSpans()->whereNull('resolved_at');
    }

    /** @param Builder<Workflow> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', WorkflowStatus::Active);
    }

    /** @param Builder<Workflow> $query */
    public function scopeDraft(Builder $query): void
    {
        $query->where('status', WorkflowStatus::Draft);
    }

    /** @param Builder<Workflow> $query */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }

    public function isDraft(): bool
    {
        return $this->status === WorkflowStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === WorkflowStatus::Active;
    }

    public function openSpanCount(): int
    {
        if ($this->relationLoaded('unparsedSpans')) {
            return $this->unparsedSpans->whereNull('resolved_at')->count();
        }

        return $this->openUnparsedSpans()->count();
    }

    public function hasFlaggedSteps(): bool
    {
        return $this->steps->contains(fn (WorkflowStep $step) => $step->needs_review);
    }

    public function needsReview(): bool
    {
        return $this->hasFlaggedSteps() || $this->openSpanCount() > 0;
    }

    public function confidencePercent(): ?int
    {
        return $this->confidence === null ? null : (int) round($this->confidence * 100);
    }

    public function stepCount(): int
    {
        return $this->steps->count();
    }

    /** @return array<int, StepType> */
    public function stepTypes(): array
    {
        return $this->steps->map(fn (WorkflowStep $step) => $step->type)->all();
    }
}
