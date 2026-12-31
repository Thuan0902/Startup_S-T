<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostingPlan extends Model
{
    protected $fillable = [
        'code',
        'name',
        'price_vnd',
        'duration_unit',
        'duration_value',
        'post_limit',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_vnd' => 'integer',
        'duration_value' => 'integer',
        'post_limit' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function paymentOrders()
    {
        return $this->hasMany(PaymentOrder::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(PostingSubscription::class);
    }
}
