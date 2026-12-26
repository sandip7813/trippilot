<?php

namespace App\Http\Requests;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveTripReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Trip $trip */
        $trip = $this->route('trip');
        /** @var User $reviewee */
        $reviewee = $this->route('reviewee');

        return $this->user()->can('reviewTraveler', [$trip, $reviewee]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['rating.required' => 'Choose 1 to 5 stars.'];
    }
}
