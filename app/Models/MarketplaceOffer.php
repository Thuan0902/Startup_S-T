<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketplaceOffer extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'marketplace', 'external_product_id', 'title', 'product_url',
        'affiliate_url', 'price', 'original_price', 'currency', 'rating_average',
        'reviews_count', 'inventory', 'last_synced_at', 'last_failed_at', 'last_sync_error',
        'sync_status', 'sync_attempts', 'mock_data',
        'tracking_enabled', 'tracking_status', 'approved_usage_count', 'next_sync_at',
        'tracking_paused',
    ];

    protected $casts = [
        'price' => 'decimal:2', 'original_price' => 'decimal:2', 'rating_average' => 'decimal:2',
        'last_synced_at' => 'datetime', 'last_failed_at' => 'datetime',
        'sync_attempts' => 'integer', 'mock_data' => 'boolean',
        'tracking_enabled' => 'boolean', 'approved_usage_count' => 'integer',
        'tracking_paused' => 'boolean',
        'next_sync_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function reviews()
    {
        return $this->hasMany(MarketplaceReview::class);
    }
}
