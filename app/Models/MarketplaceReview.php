<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketplaceReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'marketplace_offer_id', 'external_review_id', 'author_name', 'rating', 'content',
        'reviewed_at', 'source_payload', 'synced_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime', 'synced_at' => 'datetime', 'source_payload' => 'array',
    ];

    public function offer()
    {
        return $this->belongsTo(MarketplaceOffer::class, 'marketplace_offer_id');
    }
}
