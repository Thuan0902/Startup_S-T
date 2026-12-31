<?php

namespace Tests\Feature;

use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\User;
use App\Services\PostingEntitlementService;
use App\Services\SubscriptionPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubscriptionPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_approval_activates_a_subscription_once_using_order_snapshot(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();
        $order = $this->createPendingOrder($user, $plan);
        $plan->update(['duration_value' => 60, 'post_limit' => 200]);
        $payments = app(SubscriptionPaymentService::class);
        $payments->submitTransfer($order, $user, 'FT-123456');
        $payments->approveTransfer($order, $admin, 'Verified incoming transfer', 'BANK-98765');

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('BANK-98765', $order->fresh()->provider_transaction_id);
        $this->assertSame(1, PostingSubscription::count());
        $subscription = PostingSubscription::firstOrFail();
        $this->assertSame(90, $subscription->post_limit);
        $this->assertSame(30, $subscription->duration_value);
        $this->assertSame('content_creator', $user->fresh()->role);

        try {
            $payments->approveTransfer($order, $admin, 'Duplicate approval');
            $this->fail('A paid order must not create another subscription.');
        } catch (ValidationException $exception) {
            $this->assertSame('paid', $order->fresh()->status);
        }
    }

    public function test_regular_user_cannot_approve_a_transfer_order(): void
    {
        $user = User::factory()->create();
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();
        $order = $this->createPendingOrder($user, $plan);
        app(SubscriptionPaymentService::class)->submitTransfer($order, $user, 'FT-123456');

        $this->actingAs($user)
            ->post(route('admin.payment-orders.approve', $order), [
                'review_note' => 'Verified incoming transfer',
                'bank_transaction_id' => 'BANK-12345',
                'confirmed' => 'yes',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame('awaiting_review', $order->fresh()->status);
        $this->assertSame(0, PostingSubscription::count());
    }

    public function test_purchased_subscription_queues_after_the_current_subscription(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $pro = PostingPlan::where('code', 'pro')->firstOrFail();
        $plus = PostingPlan::where('code', 'plus')->firstOrFail();
        $currentOrder = $this->createPendingOrder($user, $pro);
        $currentOrder->update(['status' => 'paid', 'paid_at' => now()]);
        $currentEnd = now()->addDays(18);
        PostingSubscription::create([
            'user_id' => $user->id,
            'posting_plan_id' => $pro->id,
            'payment_order_id' => $currentOrder->id,
            'plan_code' => $pro->code,
            'plan_name' => $pro->name,
            'price_paid_vnd' => $pro->price_vnd,
            'duration_unit' => $pro->duration_unit,
            'duration_value' => $pro->duration_value,
            'post_limit' => $pro->post_limit,
            'status' => 'active',
            'starts_at' => now()->subDays(12),
            'ends_at' => $currentEnd,
        ]);
        $nextOrder = $this->createPendingOrder($user, $plus);
        $payments = app(SubscriptionPaymentService::class);
        $payments->submitTransfer($nextOrder, $user, 'FT-PLUS-01');
        $payments->approveTransfer($nextOrder, $admin, 'Verified incoming transfer');

        $nextSubscription = PostingSubscription::where('payment_order_id', $nextOrder->id)->firstOrFail();
        $this->assertSame($currentEnd->toDateTimeString(), $nextSubscription->starts_at->toDateTimeString());
        $summary = app(PostingEntitlementService::class)->summary($user);
        $this->assertSame('pro', $summary['plan']->code);
        $this->assertSame('plus', $summary['upcoming_subscription']->plan_code);
    }

    public function test_plus_subscription_has_no_post_limit(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $plan = PostingPlan::where('code', 'plus')->firstOrFail();
        $order = $this->createPendingOrder($user, $plan);
        $payments = app(SubscriptionPaymentService::class);
        $payments->submitTransfer($order, $user, 'FT-PLUS-02');
        $payments->approveTransfer($order, $admin, 'Verified incoming transfer');

        $summary = app(PostingEntitlementService::class)->summary($user);

        $this->assertTrue($summary['unlimited']);
        $this->assertTrue($summary['can_publish']);
        $this->assertNull($summary['remaining_posts']);
        $this->assertNull($summary['post_limit']);
    }

    public function test_rejected_transfer_does_not_activate_a_subscription(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();
        $order = $this->createPendingOrder($user, $plan);
        $payments = app(SubscriptionPaymentService::class);
        $payments->submitTransfer($order, $user, 'FT-NOT-FOUND');
        $payments->rejectTransfer($order, $admin, 'No matching incoming transfer found.');

        $this->assertSame('rejected', $order->fresh()->status);
        $this->assertSame(0, PostingSubscription::count());
    }

    public function test_recorded_refund_revokes_subscription_without_deleting_it(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();
        $order = $this->createPendingOrder($user, $plan);
        $payments = app(SubscriptionPaymentService::class);
        $payments->submitTransfer($order, $user, 'FT-REFUND-01');
        $payments->approveTransfer($order, $admin, 'Verified incoming transfer');

        $payments->recordRefund($order->fresh(), $admin, 'Refund confirmed externally');

        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('revoked', $order->subscription()->firstOrFail()->status);
        $this->assertSame(1, PostingSubscription::count());
    }

    private function createPendingOrder(User $user, PostingPlan $plan): PaymentOrder
    {
        return PaymentOrder::create([
            'user_id' => $user->id,
            'posting_plan_id' => $plan->id,
            'plan_code' => $plan->code,
            'plan_name' => $plan->name,
            'amount_vnd' => $plan->price_vnd,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'post_limit' => $plan->post_limit,
            'currency' => 'VND',
            'provider' => 'vietqr_manual',
            'order_id' => (string) Str::uuid(),
            'request_id' => (string) Str::uuid(),
            'status' => 'pending',
        ]);
    }
}
