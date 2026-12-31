<?php

namespace App\Services;

use App\Models\PaymentOrder;

class VietQrService
{
    public function imageUrl(PaymentOrder $order): string
    {
        if (! $order->bank_bin || ! $order->bank_account_number || ! $order->bank_account_name) {
            throw new \LogicException('The payment order has no receiving bank account snapshot.');
        }

        $template = $order->qr_template;
        if (! in_array($template, config('payment.vietqr.templates'), true)) {
            throw new \LogicException('The configured VietQR template is not supported.');
        }

        $file = implode('-', [
            rawurlencode($order->bank_bin),
            rawurlencode($order->bank_account_number),
            rawurlencode($template),
        ]).'.png';
        $query = http_build_query([
            'amount' => $order->amount_vnd,
            'addInfo' => $order->order_id,
            'accountName' => $order->bank_account_name,
        ], '', '&', PHP_QUERY_RFC3986);

        return rtrim(config('payment.vietqr.image_endpoint'), '/').'/'.$file.'?'.$query;
    }
}
