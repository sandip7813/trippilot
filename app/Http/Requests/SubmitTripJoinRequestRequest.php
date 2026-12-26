<?php

namespace App\Http\Requests;

use App\Concerns\ProfileValidationRules;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;

class SubmitTripJoinRequestRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        /** @var Trip $trip */
        $trip = $this->route('trip');

        return $this->user() !== null && $this->user()->can('requestToJoin', $trip);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'travelers_count' => ['required', 'integer', 'min:1', 'max:20'],
            'mobile_country_code' => $this->mobileCountryCodeRules(),
            'mobile_number' => $this->mobileNumberRules($this->string('mobile_country_code')->toString()),
            'message' => ['nullable', 'string', 'max:2000'],
            'accepts_terms' => ['accepted'],
        ];
    }
}
