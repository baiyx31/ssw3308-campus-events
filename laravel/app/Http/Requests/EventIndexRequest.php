<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Allowlist for GET /api/v1/events (Lab 7 Task 2). Anything not listed here
 * is rejected with 422 instead of being silently ignored.
 */
class EventIndexRequest extends FormRequest
{
    public const SORTS = ['starts_at', '-starts_at', 'title', '-title', 'remaining', '-remaining'];

    public const ALLOWED_PARAMETERS = ['filter', 'sort', 'page', 'per_page'];

    public function authorize(): bool
    {
        return true; // public list (EventPolicy::viewAny allows guests)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:q,category,availability'],
            'filter.q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'filter.category' => ['sometimes', 'nullable', Rule::in(Event::CATEGORIES)],
            'filter.availability' => ['sometimes', 'nullable', Rule::in(['open', 'full'])],
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sort.in' => 'Unsupported sort field. Allowed: '.implode(', ', self::SORTS).'.',
            'filter.array' => 'Unsupported filter. Allowed: filter[q], filter[category], filter[availability].',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $unknown = array_diff(array_keys($this->query()), self::ALLOWED_PARAMETERS);
                foreach ($unknown as $name) {
                    $validator->errors()->add((string) $name, 'Unsupported query parameter "'.$name.'".');
                }
            },
        ];
    }
}
