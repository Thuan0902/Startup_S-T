<?php

namespace App\Http\Controllers;

use App\Models\PaymentBankAccount;
use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Services\SubscriptionPaymentService;
use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function checkout(PostingPlan $plan, SubscriptionPaymentService $payments)
    {
        $bankAccount = PaymentBankAccount::active()->first();
        if (! $bankAccount) {
            return redirect()->route('plans.index')->with('error', 'Quản trị viên chưa cấu hình tài khoản nhận VietQR.');
        }

        $order = $payments->createCheckout(Auth::user(), $plan, $bankAccount, (string) Str::uuid());

        return redirect()->route('payments.vietqr.show', ['orderId' => $order->order_id]);
    }

    public function showVietQr(string $orderId, VietQrService $vietQr)
    {
        $order = PaymentOrder::where('provider', 'vietqr_manual')
            ->where('order_id', $orderId)
            ->firstOrFail();
        abort_unless((int) $order->user_id === (int) Auth::id(), 404);

        $qrImageUrl = $order->bank_bin ? $vietQr->imageUrl($order) : null;

        return view('payments.status', compact('order', 'qrImageUrl'));
    }

    public function submitTransfer(Request $request, string $orderId, SubscriptionPaymentService $payments)
    {
        $validated = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:100'],
            'transfer_confirmed' => ['accepted'],
        ]);
        $order = PaymentOrder::where('provider', 'vietqr_manual')
            ->where('order_id', $orderId)
            ->firstOrFail();

        $payments->submitTransfer($order, Auth::user(), $validated['transfer_reference']);

        return redirect()->route('payments.vietqr.show', ['orderId' => $orderId])
            ->with('success', 'Đã gửi thông tin chuyển khoản. Gói sẽ được kích hoạt sau khi quản trị viên đối chiếu tiền vào tài khoản.');
    }
}
