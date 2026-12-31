<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentOrder extends Model
{
    protected $fillable = [
        'user_id',
        'posting_plan_id',
        'plan_code',
        'plan_name',
        'amount_vnd',
        'duration_unit',
        'duration_value',
        'post_limit',
        'currency',
        'provider',
        'bank_bin',
        'bank_account_number',
        'bank_account_name',
        'qr_template',
        'order_id',
        'request_id',
        'provider_transaction_id',
        'status',
        'checkout_url',
        'transfer_reference',
        'transfer_submitted_at',
        'reviewed_at',
        'review_actor_user_id',
        'review_note',
        'provider_payload',
        'failure_code',
        'idempotency_key',
        'expires_at',
        'paid_at',
        'refunded_at',
        'refund_actor_user_id',
        'refund_note',
    ];

    protected $casts = [
        'amount_vnd' => 'integer',
        'duration_value' => 'integer',
        'post_limit' => 'integer',
        'provider_payload' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'transfer_submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(PostingPlan::class, 'posting_plan_id');
    }

    public function subscription()
    {
        return $this->hasOne(PostingSubscription::class);
    }
}
