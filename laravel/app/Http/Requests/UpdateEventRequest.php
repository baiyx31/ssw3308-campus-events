<?php

namespace App\Http\Requests;

/**
 * Same field rules as create. The "capacity cannot drop below the people
 * already registered" rule lives in EventService::update(), inside the
 * transaction, so the Blade form and the API share one rule.
 */
class UpdateEventRequest extends StoreEventRequest
{
    /**
     * PATCH from the API may send only some fields.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        if ($this->isMethod('PATCH')) {
            foreach ($rules as $field => $fieldRules) {
                $rules[$field] = array_map(fn ($rule) => $rule === 'required' ? 'sometimes' : $rule, $fieldRules);
            }
        }

        return $rules;
    }
}
