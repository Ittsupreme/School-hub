<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'title',
        'description',
        'event_date',
        'start_time',
        'end_time',
        'location',
        'type',
        'calcom_event_id',
        'synced_at',
    ];

    protected $casts = [
        'event_date' => 'date',
        'synced_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isSynced(): bool
    {
        return $this->calcom_event_id !== null;
    }
}
