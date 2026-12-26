<?php

namespace App\Http\Requests;

use App\Concerns\TripValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class CopyTripRequest extends FormRequest
{
    use TripValidationRules;

    /**
     * The controller decides who may copy which trip.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return Arr::only($this->tripRules(), ['title', 'start_date', 'travelers']);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Pick a start date.',
        ];
    }
}
