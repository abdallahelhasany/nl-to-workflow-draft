<?php

namespace App\Http\Requests;

use App\Enums\StepType;
use App\Services\Workflow\WorkflowEditor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('workflow')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(StepType::class)],
            'title' => ['required', 'string', 'max:160'],
            'field' => ['required_if:type,condition', Rule::in(WorkflowEditor::FIELDS)],
            'operator' => ['required_if:type,condition', Rule::in(WorkflowEditor::OPERATORS)],
            'value' => ['required_if:type,condition', 'nullable', 'max:80'],
            'approver' => ['required_if:type,approval', Rule::in(WorkflowEditor::ROLES)],
            'channel' => ['required_if:type,notification', Rule::in(WorkflowEditor::CHANNELS)],
            'recipient' => ['required_if:type,notification', Rule::in(WorkflowEditor::ROLES)],
            'template' => ['nullable', Rule::in(WorkflowEditor::TEMPLATES)],
            'assignee' => ['required_if:type,task', Rule::in(WorkflowEditor::ROLES)],
            'instruction' => ['nullable', 'string', 'max:200'],
            'amount' => ['required_if:type,delay', 'nullable', 'integer', 'min:1', 'max:365'],
            'unit' => ['required_if:type,delay', Rule::in(WorkflowEditor::UNITS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Choose a step type.',
            'title.required' => 'Every step needs a title.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => trim((string) $this->input('title'))]);
    }
}
