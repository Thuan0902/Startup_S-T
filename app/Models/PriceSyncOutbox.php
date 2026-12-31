<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceSyncOutbox extends Model
{
    protected $table = 'price_sync_outbox';

    protected $fillable = [
        'event_id',
        'event_type',
        'payload',
        'status',
        'attempts',
        'available_at',
        'processed_at',
        'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'available_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}
