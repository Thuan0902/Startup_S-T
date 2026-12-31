<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostingSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'posting_plan_id',
        'payment_order_id',
        'plan_code',
        'plan_name',
        'price_paid_vnd',
        'duration_unit',
        'duration_value',
        'post_limit',
        'status',
        'starts_at',
        'ends_at',
        'revoked_at',
        'revoked_reason',
    ];

    protected $casts = [
        'price_paid_vnd' => 'integer',
        'duration_value' => 'integer',
        'post_limit' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(PostingPlan::class, 'posting_plan_id');
    }

    public function paymentOrder()
    {
        return $this->belongsTo(PaymentOrder::class);
    }

    public function usages()
    {
        return $this->hasMany(ArticlePostUsage::class);
    }
}
