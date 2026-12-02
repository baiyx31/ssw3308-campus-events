<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const STATUSES = ['draft', 'published', 'cancelled', 'completed'];

    public const CATEGORIES = ['Coding', 'Music', 'Sports', 'Arts', 'Career', 'Wellness'];

    /**
     * remaining_capacity is NOT fillable: only the server changes it.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'venue',
        'category',
        'capacity',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
            'remaining_capacity' => 'integer',
        ];
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @param  Builder<Event>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public function isOpenForRegistration(): bool
    {
        return $this->status === 'published' && $this->remaining_capacity > 0;
    }
}
