<?php

namespace App\Http\Controllers;

use App\Models\PaymentBankAccount;
use App\Models\PaymentOrder;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminPaymentOrderController extends Controller
{
    public function index()
    {
        $orders = PaymentOrder::with(['user', 'subscription'])
            ->where('provider', 'vietqr_manual')
            ->latest()
            ->paginate(30);

        return view('Admin.payment-orders', compact('orders'));
    }

    public function bankSettings()
    {
        $bankAccount = PaymentBankAccount::find(1);

        return view('Admin.payment-settings', compact('bankAccount'));
    }

    public function updateBankSettings(Request $request)
    {
        $validated = $request->validate([
            'bank_bin' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,32}$/'],
            'account_name' => ['required', 'string', 'max:100'],
            'qr_template' => ['required', Rule::in(config('payment.vietqr.templates'))],
            'is_active' => ['required', 'boolean'],
        ]);

        PaymentBankAccount::updateOrCreate(
            ['id' => 1],
            $validated
        );

        return redirect()->route('admin.payment-settings')->with('success', 'Đã cập nhật tài khoản nhận VietQR.');
    }

    public function approveTransfer(Request $request, PaymentOrder $order, SubscriptionPaymentService $payments)
    {
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
            'bank_transaction_id' => ['nullable', 'string', 'max:100'],
            'confirmed' => ['accepted'],
        ]);

        $payments->approveTransfer(
            $order,
            Auth::user(),
            $validated['review_note'],
            $validated['bank_transaction_id'] ?? null
        );

        return redirect()->route('admin.payment-orders')->with('success', 'Đã xác nhận tiền vào và kích hoạt gói.');
    }

    public function rejectTransfer(Request $request, PaymentOrder $order, SubscriptionPaymentService $payments)
    {
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
        ]);

        $payments->rejectTransfer($order, Auth::user(), $validated['review_note']);

        return redirect()->route('admin.payment-orders')->with('success', 'Đã từ chối yêu cầu thanh toán.');
    }

    public function recordRefund(Request $request, PaymentOrder $order, SubscriptionPaymentService $payments)
    {
        $validated = $request->validate([
            'refund_note' => ['required', 'string', 'max:2000'],
            'confirmed' => ['accepted'],
        ]);

        $payments->recordRefund($order, Auth::user(), $validated['refund_note']);

        return redirect()->route('admin.payment-orders')->with('success', 'Đã ghi nhận hoàn tiền và thu hồi quyền đăng bài.');
    }
}
