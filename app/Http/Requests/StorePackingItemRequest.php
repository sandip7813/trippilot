<?php

namespace App\Http\Requests;

use App\Models\Trip;
use App\Services\Trips\TripPackingList;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePackingItemRequest extends FormRequest
{
    private const int MAX_ITEMS = 150;

    public function authorize(): bool
    {
        return $this->user()->can('managePacking', $this->trip());
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'label' => ['bail', 'required', 'string', 'max:120', $this->fitsOnList(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['label.required' => 'Type what you want to pack.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['label' => $this->string('label')->squish()->toString()]);
    }

    private function fitsOnList(string $attribute, string $label, Closure $fail): void
    {
        $packingList = app(TripPackingList::class);
        $items = $packingList->items($this->trip(), $this->user());

        if (in_array($packingList->idFor($label), array_column($items, 'id'), true)) {
            $fail('This is already on your list.');
        } elseif (count($items) >= self::MAX_ITEMS) {
            $fail('Your list is full. Remove something first.');
        }
    }

    private function trip(): Trip
    {
        /** @var Trip */
        return $this->route('trip');
    }
}
