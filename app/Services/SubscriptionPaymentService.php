<?php

namespace App\Services;

use App\Models\PaymentBankAccount;
use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPaymentService
{
    public function createCheckout(
        User $user,
        PostingPlan $plan,
        PaymentBankAccount $bankAccount,
        ?string $idempotencyKey = null
    ): PaymentOrder {
        if (! $plan->is_active || $plan->code === 'free' || $plan->price_vnd < 1) {
            throw ValidationException::withMessages([
                'plan' => 'Gói này không thể thanh toán trực tuyến.',
            ]);
        }

        return DB::transaction(function () use ($user, $plan, $bankAccount, $idempotencyKey) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($idempotencyKey !== null) {
                $existing = PaymentOrder::where('user_id', $lockedUser->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing && (int) $existing->posting_plan_id !== (int) $plan->id) {
                    throw ValidationException::withMessages([
                        'Idempotency-Key' => 'This idempotency key has already been used for another plan.',
                    ]);
                }

                if ($existing) {
                    return $existing;
                }
            }

            $pending = PaymentOrder::where('user_id', $lockedUser->id)
                ->where('posting_plan_id', $plan->id)
                ->where('provider', 'vietqr_manual')
                ->whereIn('status', ['pending', 'awaiting_review'])
                ->latest('id')
                ->first();

            if ($pending) {
                return $pending;
            }

            return PaymentOrder::create([
                'user_id' => $lockedUser->id,
                'posting_plan_id' => $plan->id,
                'plan_code' => $plan->code,
                'plan_name' => $plan->name,
                'amount_vnd' => $plan->price_vnd,
                'duration_unit' => $plan->duration_unit,
                'duration_value' => $plan->duration_value,
                'post_limit' => $plan->post_limit,
                'currency' => 'VND',
                'provider' => 'vietqr_manual',
                'bank_bin' => $bankAccount->bank_bin,
                'bank_account_number' => $bankAccount->account_number,
                'bank_account_name' => $bankAccount->account_name,
                'qr_template' => $bankAccount->qr_template,
                'order_id' => (string) \Illuminate\Support\Str::uuid(),
                'request_id' => (string) \Illuminate\Support\Str::uuid(),
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    public function submitTransfer(PaymentOrder $order, User $user, string $transferReference): PaymentOrder
    {
        return DB::transaction(function () use ($order, $user, $transferReference) {
            $lockedOrder = PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $lockedOrder->user_id === (int) $user->id, 404);

            if ($lockedOrder->provider !== 'vietqr_manual' || $lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Đơn này không còn ở trạng thái chờ xác nhận chuyển khoản.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'awaiting_review',
                'transfer_reference' => $transferReference,
                'transfer_submitted_at' => now(),
            ]);

            return $lockedOrder->fresh();
        });
    }

    public function approveTransfer(
        PaymentOrder $order,
        User $actor,
        string $reviewNote,
        ?string $bankTransactionId = null
    ): PaymentOrder {
        return DB::transaction(function () use ($order, $actor, $reviewNote, $bankTransactionId) {
            $lockedOrder = PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->provider !== 'vietqr_manual' || $lockedOrder->status !== 'awaiting_review') {
                throw ValidationException::withMessages([
                    'payment' => 'Chỉ có thể duyệt đơn đã gửi thông tin chuyển khoản.',
                ]);
            }

            if (! $lockedOrder->user_id || ! User::whereKey($lockedOrder->user_id)->exists()) {
                throw ValidationException::withMessages([
                    'payment' => 'Tài khoản của đơn hàng không còn tồn tại.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'paid',
                'provider_transaction_id' => $bankTransactionId,
                'paid_at' => now(),
                'reviewed_at' => now(),
                'review_actor_user_id' => $actor->id,
                'review_note' => $reviewNote,
            ]);

            $this->activateSubscription($lockedOrder);

            return $lockedOrder->fresh();
        });
    }

    public function rejectTransfer(PaymentOrder $order, User $actor, string $reviewNote): PaymentOrder
    {
        return DB::transaction(function () use ($order, $actor, $reviewNote) {
            $lockedOrder = PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->provider !== 'vietqr_manual' || $lockedOrder->status !== 'awaiting_review') {
                throw ValidationException::withMessages([
                    'payment' => 'Chỉ có thể từ chối đơn đã gửi thông tin chuyển khoản.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'rejected',
                'reviewed_at' => now(),
                'review_actor_user_id' => $actor->id,
                'review_note' => $reviewNote,
            ]);

            return $lockedOrder->fresh();
        });
    }

    public function recordRefund(PaymentOrder $order, User $actor, string $note): PaymentOrder
    {
        return DB::transaction(function () use ($order, $actor, $note) {
            $lockedOrder = PaymentOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== 'paid') {
                throw ValidationException::withMessages([
                    'payment' => 'Chỉ có thể ghi nhận hoàn tiền cho giao dịch đã thanh toán.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_actor_user_id' => $actor->id,
                'refund_note' => $note,
            ]);
            $subscription = $lockedOrder->subscription()->lockForUpdate()->first();
            if ($subscription) {
                $subscription->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revoked_reason' => $note,
                ]);
            }

            return $lockedOrder->fresh();
        });
    }

    private function activateSubscription(PaymentOrder $order): void
    {
        $user = User::whereKey($order->user_id)->lockForUpdate()->firstOrFail();
        $lastSubscription = $user->postingSubscriptions()
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->lockForUpdate()
            ->first();
        $startsAt = $lastSubscription && $lastSubscription->ends_at->isFuture()
            ? $lastSubscription->ends_at->copy()
            : now();

        $unit = $order->duration_unit;
        $duration = (int) $order->duration_value;
        $endsAt = match ($unit) {
            'years' => $startsAt->copy()->addYears($duration),
            'days' => $startsAt->copy()->addDays($duration),
            default => throw ValidationException::withMessages([
                'payment' => 'Thời hạn gói của đơn hàng không hợp lệ.',
            ]),
        };

        PostingSubscription::create([
            'user_id' => $user->id,
            'posting_plan_id' => $order->posting_plan_id,
            'payment_order_id' => $order->id,
            'plan_code' => $order->plan_code,
            'plan_name' => $order->plan_name,
            'price_paid_vnd' => $order->amount_vnd,
            'duration_unit' => $unit,
            'duration_value' => $duration,
            'post_limit' => $order->post_limit,
            'status' => 'active',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        if (! $user->isAdmin()) {
            $user->update(['role' => 'content_creator']);
        }
    }
}
