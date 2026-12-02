<?php

namespace App\Http\Requests;

use App\Support\EventCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Anyone may register in Lab 3 (no accounts yet).
     */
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
            'email' => ['required', 'string', 'email', 'max:255'],
            'event_id' => ['required', 'integer', Rule::in(EventCatalog::ids())],
            'attendance_mode' => ['required', Rule::in(['in_person', 'online'])],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_id.in' => 'Please choose one of the listed events.',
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
        ];
    }

    /**
     * Trim text before validation so "   " counts as empty.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? trim($this->email) : $this->email,
        ]);
    }
}
