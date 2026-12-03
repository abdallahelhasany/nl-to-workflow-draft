<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('workflow')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event' => ['nullable', 'string', 'max:160'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'requester_role' => ['nullable', 'string', 'max:60'],
        ];
    }
}
