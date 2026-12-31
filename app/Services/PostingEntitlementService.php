<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticlePostUsage;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PostingEntitlementService
{
    public function currentSubscription(User $user, bool $lockForUpdate = false): ?PostingSubscription
    {
        $query = $user->postingSubscriptions()
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->with('plan')
            ->orderByDesc('starts_at');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function upcomingSubscription(User $user): ?PostingSubscription
    {
        return $user->postingSubscriptions()
            ->where('status', 'active')
            ->where('starts_at', '>', now())
            ->with('plan')
            ->orderBy('starts_at')
            ->first();
    }

    public function usageCount(PostingSubscription $subscription): int
    {
        return ArticlePostUsage::where('posting_subscription_id', $subscription->id)->count();
    }

    public function reserveArticlePost(User $user, Article $article): ?PostingSubscription
    {
        if ($user->isAdmin()) {
            return null;
        }

        if ($user->isContentCreator() && $user->isVip()) {
            return null;
        }

        $subscription = $this->currentSubscription($user, true);
        if (! $subscription) {
            throw ValidationException::withMessages([
                'posting_plan' => 'Bạn cần có gói Pro hoặc Plus còn hiệu lực để đăng bài.',
            ]);
        }

        $used = $this->usageCount($subscription);
        if ($subscription->post_limit !== null && $used >= $subscription->post_limit) {
            throw ValidationException::withMessages([
                'posting_plan' => 'Bạn đã sử dụng hết số lượt đăng của gói hiện tại.',
            ]);
        }

        $subscription->usages()->create([
            'user_id' => $user->id,
            'article_id' => $article->id,
            'article_title' => $article->title,
            'used_at' => now(),
        ]);

        return $subscription;
    }

    public function summary(User $user): array
    {
        if ($user->isAdmin()) {
            return [
                'plan' => null,
                'subscription' => null,
                'upcoming_subscription' => null,
                'used_posts' => 0,
                'post_limit' => null,
                'remaining_posts' => null,
                'unlimited' => true,
                'can_publish' => true,
                'can_create_product' => true,
                'is_admin' => true,
            ];
        }

        $subscription = $this->currentSubscription($user);
        $upcoming = $this->upcomingSubscription($user);
        $plan = $subscription?->plan ?? PostingPlan::where('code', 'free')->first();
        $used = $subscription ? $this->usageCount($subscription) : 0;
        $limit = $subscription ? $subscription->post_limit : 0;
        $unlimited = $subscription !== null && $limit === null;
        $planCode = $subscription?->plan_code ?? $plan?->code;
        $canCreateProduct = in_array($planCode, ['pro', 'plus'], true);
        $vipEntitlement = $user->isContentCreator() && $user->isVip() && $subscription === null;
        $canPublish = $vipEntitlement || ($subscription !== null && ($unlimited || $used < $limit));

        if ($vipEntitlement) {
            $unlimited = true;
            $limit = null;
            $used = 0;
        }

        return [
            'plan' => $plan,
            'subscription' => $subscription,
            'upcoming_subscription' => $upcoming,
            'used_posts' => $used,
            'post_limit' => $limit,
            'remaining_posts' => $unlimited ? null : max(0, $limit - $used),
            'unlimited' => $unlimited,
            'can_publish' => $canPublish,
            'can_create_product' => $canCreateProduct || $vipEntitlement,
            'vip_entitlement' => $vipEntitlement,
            'is_admin' => false,
        ];
    }
}
