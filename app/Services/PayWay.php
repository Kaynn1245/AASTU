<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Talks to ABA PayWay: creates a KHQR code and checks whether it was paid. */
class PayWay
{
    public static function enabled(): bool
    {
        return filled(config('payway.merchant_id')) && filled(config('payway.api_key'));
    }

    private static function base(): string
    {
        return config('payway.env') === 'production'
            ? 'https://checkout.payway.com.kh'
            : 'https://checkout-sandbox.payway.com.kh';
    }

    /** PayWay hash: base64( HMAC-SHA512( fields joined with nothing, api key ) ) */
    private static function sign(array $fields): string
    {
        return base64_encode(hash_hmac('sha512', implode('', $fields), (string) config('payway.api_key'), true));
    }

    /** Order total in VND converted to a USD string such as "12.34" (rounded up to the cent). */
    public static function usdAmount(int $vnd): string
    {
        $usd = ceil(($vnd / config('payway.vnd_per_usd')) * 100) / 100;
        return number_format(max(0.01, $usd), 2, '.', '');
    }

    /** Creates a KHQR code. Returns ['qr_image', 'deeplink', 'amount'] or throws RuntimeException. */
    public static function generateQr(Order $order, string $tranId): array
    {
        $reqTime = gmdate('YmdHis');
        $merchant = (string) config('payway.merchant_id');
        $amount = self::usdAmount((int) $order->total);

        $parts = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s]/u', '', $order->customer_name)), 2);
        $first = mb_substr($parts[0] ?? '', 0, 20) ?: 'Customer';
        $last = mb_substr($parts[1] ?? '', 0, 20);
        $phone = substr(preg_replace('/\D/', '', (string) $order->phone), 0, 20);

        $body = [
            'req_time' => $reqTime,
            'merchant_id' => $merchant,
            'tran_id' => $tranId,
            'first_name' => $first,
            'email' => mb_substr($order->email, 0, 50),
            'amount' => $amount,
            'currency' => 'USD',
            'purchase_type' => 'purchase',
            'payment_option' => 'abapay_khqr',
            'lifetime' => (int) config('payway.lifetime'),
            'qr_image_template' => 'template3_color',
        ];
        if ($last !== '') $body['last_name'] = $last;
        if (strlen($phone) >= 8) $body['phone'] = $phone;

        // Hash field order is fixed by ABA. Fields we do not send count as empty text.
        $g = fn (string $k) => (string) ($body[$k] ?? '');
        $body['hash'] = self::sign([
            $g('req_time'), $g('merchant_id'), $g('tran_id'), $g('amount'),
            '',                                   // items
            $g('first_name'), $g('last_name'), $g('email'), $g('phone'),
            $g('purchase_type'), $g('payment_option'),
            '', '',                               // callback_url, return_deeplink
            $g('currency'),
            '', '', '',                           // custom_fields, return_params, payout
            $g('lifetime'), $g('qr_image_template'),
        ]);

        $response = Http::acceptJson()->asJson()->timeout(20)
            ->post(self::base() . '/api/payment-gateway/v1/payments/generate-qr', $body);

        $json = $response->json();
        if (!is_array($json)) {
            throw new RuntimeException('PayWay did not answer (HTTP ' . $response->status() . ').');
        }

        $code = (string) ($json['status']['code'] ?? '');
        if ($code !== '0') {
            $msg = $json['status']['message'] ?? 'Unknown error';
            throw new RuntimeException("PayWay error {$code}: {$msg}");
        }

        $image = (string) ($json['qrImage'] ?? '');
        if (!str_starts_with($image, 'data:image/')) {
            throw new RuntimeException('PayWay returned no QR image.');
        }

        return ['qr_image' => $image, 'deeplink' => (string) ($json['abapay_deeplink'] ?? ''), 'amount' => $amount];
    }

    /** Asks PayWay about a transaction. Returns 0 = approved, 2 = pending, 3 = declined, null = unknown. */
    public static function checkStatus(string $tranId): ?int
    {
        $reqTime = gmdate('YmdHis');
        $merchant = (string) config('payway.merchant_id');

        $response = Http::acceptJson()->asJson()->timeout(15)
            ->post(self::base() . '/api/payment-gateway/v1/payments/check-transaction-2', [
                'req_time' => $reqTime,
                'merchant_id' => $merchant,
                'tran_id' => $tranId,
                'hash' => self::sign([$reqTime, $merchant, $tranId]),
            ]);

        $code = $response->json('data.payment_status_code');

        return is_numeric($code) ? (int) $code : null;
    }
}