<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const ATTENDANCE_MODES = ['in_person', 'online'];

    /**
     * event_id is set through the relationship, never from raw form input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'attendance_mode',
        'accessibility_needs',
    ];

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
