<?php

namespace Tests\Feature;

use App\Models\PaymentBankAccount;
use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostingPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_posting_plans_are_public_and_include_the_configured_prices(): void
    {
        $this->getJson('/api/posting-plans')
            ->assertOk()
            ->assertJsonPath('data.1.code', 'pro')
            ->assertJsonPath('data.1.price_vnd', 299000)
            ->assertJsonPath('data.1.post_limit', 90)
            ->assertJsonPath('data.2.code', 'plus')
            ->assertJsonPath('data.2.price_vnd', 3200000);
    }

    public function test_package_selection_page_offers_vietqr_transfer(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Gói đăng bài')
            ->assertSee('299.000 đ')
            ->assertSee('3.200.000 đ')
            ->assertSee('Chuyển khoản VietQR');
    }

    public function test_only_admin_can_update_the_receiving_bank_account(): void
    {
        $payload = [
            'bank_bin' => '970436',
            'account_number' => '1234567890',
            'account_name' => 'TEST RECEIVER',
            'qr_template' => 'compact2',
            'is_active' => true,
        ];

        $this->actingAs(User::factory()->create())
            ->put(route('admin.payment-settings.update'), $payload)
            ->assertRedirect(route('home'));

        $this->assertSame(0, PaymentBankAccount::count());

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('admin.payment-settings.update'), $payload)
            ->assertRedirect(route('admin.payment-settings'));

        $this->assertDatabaseHas('payment_bank_accounts', [
            'bank_bin' => '970436',
            'account_number' => '1234567890',
            'account_name' => 'TEST RECEIVER',
            'is_active' => true,
        ]);
    }

    public function test_checkout_requires_authentication(): void
    {
        $this->postJson('/api/payments/vietqr/orders', [
            'plan_code' => 'pro',
        ])->assertUnauthorized();
    }

    public function test_checkout_returns_qr_details_and_reuses_an_idempotency_key(): void
    {
        $user = User::factory()->create();
        $this->createBankAccount();
        $payload = ['plan_code' => 'pro'];
        $headers = ['Idempotency-Key' => 'vietqr-order-01'];

        $first = $this->actingAs($user, 'sanctum')
            ->postJson('/api/payments/vietqr/orders', $payload, $headers);
        $first->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount_vnd', 299000)
            ->assertJsonPath('data.bank_account.bank_bin', '970436')
            ->assertJsonPath('data.bank_account.account_number', '1234567890')
            ->assertJsonPath('data.transfer_description', $first->json('data.order_id'));

        $qr = parse_url($first->json('data.qr_image_url'));
        parse_str($qr['query'], $query);
        $this->assertSame('https', $qr['scheme']);
        $this->assertSame('img.vietqr.io', $qr['host']);
        $this->assertSame('299000', $query['amount']);
        $this->assertSame($first->json('data.order_id'), $query['addInfo']);

        $this->postJson('/api/payments/vietqr/orders', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('data.order_id', $first->json('data.order_id'));

        $this->assertSame(1, PaymentOrder::count());
        $this->assertSame('vietqr_manual', PaymentOrder::firstOrFail()->provider);
        $this->assertSame('970436', PaymentOrder::firstOrFail()->bank_bin);
        $this->assertSame('1234567890', PaymentOrder::firstOrFail()->bank_account_number);
    }

    public function test_transfer_submission_waits_for_manual_admin_review(): void
    {
        $user = User::factory()->create();
        $order = $this->createPendingOrder($user);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/payments/'.$order->order_id.'/submit-transfer', [
                'transfer_reference' => 'FT-123456',
                'transfer_confirmed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'awaiting_review')
            ->assertJsonPath('data.order_id', $order->order_id);

        $this->assertSame('awaiting_review', $order->fresh()->status);
        $this->assertSame(0, PostingSubscription::count());
    }

    private function createBankAccount(): PaymentBankAccount
    {
        return PaymentBankAccount::create([
            'bank_bin' => '970436',
            'account_number' => '1234567890',
            'account_name' => 'TEST RECEIVER',
            'qr_template' => 'compact2',
            'is_active' => true,
        ]);
    }

    private function createPendingOrder(User $user): PaymentOrder
    {
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();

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
