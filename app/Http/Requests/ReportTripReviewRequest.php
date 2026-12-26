<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportTripReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('report', $this->route('review'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(['untrue', 'abusive', 'private_information', 'other'])],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
