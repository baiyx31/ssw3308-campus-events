<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape of an event in /api/v1. Dates are ISO 8601. The organizer is
 * shown by name only (no email).
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'venue' => $this->venue,
            'category' => $this->category,
            'status' => $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'capacity' => $this->capacity,
            'remaining' => $this->remaining_capacity,
            'is_full' => $this->remaining_capacity < 1,
            'organizer' => $this->whenLoaded('organizer', fn () => $this->organizer ? ['id' => $this->organizer->id, 'name' => $this->organizer->name] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
