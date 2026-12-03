<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request' => [
                'required',
                'string',
                'min:'.config('workflows.limits.request_min', 10),
                'max:'.config('workflows.limits.request_max', 2000),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request.required' => 'Write the process you want in a sentence or two.',
            'request.min' => 'Add a little more detail, at least a few words, so there is something to work with.',
            'request.max' => 'Keep the request under 2000 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['request' => trim((string) $this->input('request'))]);
    }
}
