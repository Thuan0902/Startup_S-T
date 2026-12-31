<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticlePostUsage extends Model
{
    protected $fillable = [
        'posting_subscription_id',
        'user_id',
        'article_id',
        'article_title',
        'used_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(PostingSubscription::class, 'posting_subscription_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class);
    }
}
