<?php

namespace App\Http\Requests;

class UpdateEventRequest extends StoreEventRequest
{
    /**
     * Same rules as create, plus: capacity cannot drop below the number of
     * people who already registered.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $taken = $this->route('event')->registrations()->count();
        $rules['capacity'][] = 'min:'.max(1, $taken);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $taken = $this->route('event')->registrations()->count();

        return [
            'capacity.min' => 'Capacity cannot be lower than the '.$taken.' people already registered.',
        ];
    }
}
