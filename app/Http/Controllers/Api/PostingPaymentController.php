<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentBankAccount;
use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Services\PostingEntitlementService;
use App\Services\SubscriptionPaymentService;
use App\Services\VietQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostingPaymentController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json([
            'data' => PostingPlan::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['code', 'name', 'price_vnd', 'duration_unit', 'duration_value', 'post_limit']),
        ]);
    }

    public function subscription(PostingEntitlementService $entitlements): JsonResponse
    {
        $summary = $entitlements->summary(Auth::user());

        return response()->json([
            'data' => [
                'plan' => $summary['plan'] ? [
                    'code' => $summary['plan']->code,
                    'name' => $summary['plan']->name,
                ] : null,
                'subscription' => $summary['subscription'] ? [
                    'starts_at' => $summary['subscription']->starts_at->toIso8601String(),
                    'ends_at' => $summary['subscription']->ends_at->toIso8601String(),
                ] : null,
                'upcoming_subscription' => $summary['upcoming_subscription'] ? [
                    'plan_code' => $summary['upcoming_subscription']->plan_code,
                    'plan_name' => $summary['upcoming_subscription']->plan_name,
                    'starts_at' => $summary['upcoming_subscription']->starts_at->toIso8601String(),
                    'ends_at' => $summary['upcoming_subscription']->ends_at->toIso8601String(),
                ] : null,
                'used_posts' => $summary['used_posts'],
                'post_limit' => $summary['post_limit'],
                'remaining_posts' => $summary['remaining_posts'],
                'unlimited' => $summary['unlimited'],
                'can_publish' => $summary['can_publish'],
            ],
        ]);
    }

    public function checkout(
        Request $request,
        SubscriptionPaymentService $payments,
        VietQrService $vietQr
    ): JsonResponse {
        $validated = $request->validate([
            'plan_code' => ['required', 'string', 'exists:posting_plans,code'],
        ]);
        $plan = PostingPlan::where('code', $validated['plan_code'])
            ->where('is_active', true)
            ->firstOrFail();
        $bankAccount = PaymentBankAccount::active()->first();
        if (! $bankAccount) {
            return response()->json([
                'message' => 'The receiving bank account has not been configured.',
            ], 503);
        }

        $idempotencyKey = $request->header('Idempotency-Key') ?: (string) Str::uuid();
        if (strlen($idempotencyKey) > 80) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => 'The idempotency key may not exceed 80 characters.',
            ]);
        }

        $order = $payments->createCheckout(Auth::user(), $plan, $bankAccount, $idempotencyKey);

        return response()->json([
            'data' => [
                'order_id' => $order->order_id,
                'status' => $order->status,
                'amount_vnd' => $order->amount_vnd,
                'currency' => $order->currency,
                'transfer_description' => $order->order_id,
                'qr_image_url' => $vietQr->imageUrl($order),
                'bank_account' => [
                    'bank_bin' => $order->bank_bin,
                    'account_number' => $order->bank_account_number,
                    'account_name' => $order->bank_account_name,
                ],
                'transfer_reference' => $order->transfer_reference,
            ],
        ], $order->wasRecentlyCreated ? 201 : 200);
    }

    public function submitTransfer(
        Request $request,
        string $orderId,
        SubscriptionPaymentService $payments
    ): JsonResponse {
        $validated = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:100'],
            'transfer_confirmed' => ['accepted'],
        ]);
        $order = PaymentOrder::where('provider', 'vietqr_manual')
            ->where('order_id', $orderId)
            ->firstOrFail();
        $order = $payments->submitTransfer($order, Auth::user(), $validated['transfer_reference']);

        return response()->json([
            'data' => [
                'order_id' => $order->order_id,
                'status' => $order->status,
                'transfer_submitted_at' => $order->transfer_submitted_at?->toIso8601String(),
            ],
        ]);
    }

    public function order(PaymentOrder $order): JsonResponse
    {
        abort_unless((int) $order->user_id === (int) Auth::id(), 404);

        return response()->json([
            'data' => [
                'order_id' => $order->order_id,
                'plan_code' => $order->plan_code,
                'plan_name' => $order->plan_name,
                'amount_vnd' => $order->amount_vnd,
                'currency' => $order->currency,
                'status' => $order->status,
                'transfer_reference' => $order->transfer_reference,
                'review_note' => $order->review_note,
                'created_at' => $order->created_at?->toIso8601String(),
                'transfer_submitted_at' => $order->transfer_submitted_at?->toIso8601String(),
                'paid_at' => $order->paid_at?->toIso8601String(),
            ],
        ]);
    }
}
