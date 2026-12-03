@php
    $config = $step?->config ?? [];
    $currentType = old('type', $step?->type->value ?? 'approval');
    $field = old('field', $config['field'] ?? 'amount');
    $operator = old('operator', $config['operator'] ?? 'gt');
    $value = old('value', $config['value'] ?? '');
    $approver = old('approver', $config['approver'] ?? 'owner');
    $channel = old('channel', $config['channel'] ?? 'in_app');
    $recipient = old('recipient', $config['recipient'] ?? 'requester');
    $template = old('template', $config['template'] ?? '');
    $assignee = old('assignee', $config['assignee'] ?? 'owner');
    $instruction = old('instruction', $config['instruction'] ?? '');
    $amount = old('amount', $config['amount'] ?? 1);
    $unit = old('unit', $config['unit'] ?? 'day');
@endphp

<div class="field-row">
    <label>
        <span>Type</span>
        <select name="type" data-step-type>
            @foreach (\App\Enums\StepType::cases() as $type)
                <option value="{{ $type->value }}" @selected($currentType === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Title</span>
        <input type="text" name="title" value="{{ old('title', $step?->title) }}" maxlength="160" required>
    </label>
</div>

<div data-type-group="condition">
    <div class="field-row">
        <label>
            <span>Field</span>
            <select name="field">
                @foreach (\App\Services\Workflow\WorkflowEditor::FIELDS as $option)
                    <option value="{{ $option }}" @selected($field === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Operator</span>
            <select name="operator">
                @foreach (\App\Services\Workflow\WorkflowEditor::OPERATORS as $option)
                    <option value="{{ $option }}" @selected($operator === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <label>
        <span>Value</span>
        <input type="text" name="value" value="{{ $value }}" maxlength="80" placeholder="5000">
    </label>
</div>

<div data-type-group="approval">
    <label>
        <span>Approver</span>
        <select name="approver">
            @foreach (\App\Services\Workflow\WorkflowEditor::ROLES as $option)
                <option value="{{ $option }}" @selected($approver === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </label>
</div>

<div data-type-group="notification">
    <div class="field-row">
        <label>
            <span>Channel</span>
            <select name="channel">
                @foreach (\App\Services\Workflow\WorkflowEditor::CHANNELS as $option)
                    <option value="{{ $option }}" @selected($channel === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Recipient</span>
            <select name="recipient">
                @foreach (\App\Services\Workflow\WorkflowEditor::ROLES as $option)
                    <option value="{{ $option }}" @selected($recipient === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <label>
        <span>Message kind (optional)</span>
        <select name="template">
            <option value="" @selected($template === '')>Plain message</option>
            @foreach (\App\Services\Workflow\WorkflowEditor::TEMPLATES as $option)
                <option value="{{ $option }}" @selected($template === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
            @endforeach
        </select>
    </label>
</div>

<div data-type-group="task">
    <label>
        <span>Assignee</span>
        <select name="assignee">
            @foreach (\App\Services\Workflow\WorkflowEditor::ROLES as $option)
                <option value="{{ $option }}" @selected($assignee === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Instruction (optional)</span>
        <input type="text" name="instruction" value="{{ $instruction }}" maxlength="200">
    </label>
</div>

<div data-type-group="delay">
    <div class="field-row">
        <label>
            <span>Wait for</span>
            <input type="number" name="amount" value="{{ $amount }}" min="1" max="365">
        </label>
        <label>
            <span>Unit</span>
            <select name="unit">
                @foreach (\App\Services\Workflow\WorkflowEditor::UNITS as $option)
                    <option value="{{ $option }}" @selected($unit === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
    </div>
</div>
