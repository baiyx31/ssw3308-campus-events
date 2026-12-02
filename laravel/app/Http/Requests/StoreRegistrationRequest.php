<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                // Friendly duplicate check; the database unique key is the final guard.
                Rule::unique('registrations', 'email')->where('event_id', (int) $this->input('event_id')),
            ],
            'event_id' => [
                'required', 'integer',
                Rule::exists('events', 'id')->where('status', 'published'),
            ],
            'attendance_mode' => ['required', Rule::in(Registration::ATTENDANCE_MODES)],
            'accessibility_needs' => ['nullable', 'string', 'max:300'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered for this event.',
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

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
        ]);
    }
}
