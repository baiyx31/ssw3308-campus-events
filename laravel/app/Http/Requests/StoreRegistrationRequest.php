<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only these fields are accepted. Name and email are NOT inputs any more:
 * they come from the logged-in student's account (Lab 7).
 * The Blade form sends event_id; the API takes the event from the URL.
 */
class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Role checks happen in the controller through RegistrationPolicy.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'attendance_mode' => ['required', Rule::in(Registration::ATTENDANCE_MODES)],
            'accessibility_needs' => ['nullable', 'string', 'max:300'],
            'terms' => ['accepted'],
        ];

        if ($this->route('event') === null) {
            $rules['event_id'] = ['required', 'integer', Rule::exists('events', 'id')->where('status', 'published')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_id.exists' => 'Please choose one of the open events.',
            'attendance_mode.in' => 'Please choose in person or online.',
            'terms.accepted' => 'You must accept the terms to register.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'event_id' => 'event',
            'attendance_mode' => 'attendance mode',
            'accessibility_needs' => 'accessibility needs',
        ];
    }
}
