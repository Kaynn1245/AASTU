<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Talks to ABA PayWay: creates a KHQR code, receives callbacks, and verifies transactions. */
class PayWay
{
    public static function enabled(): bool
    {
        return filled(config('payway.merchant_id')) && filled(config('payway.api_key'));
    }

    private static function base(): string
    {
        $configuredUrl = trim((string) config('payway.api_url'));
        if ($configuredUrl !== '') {
            $parts = parse_url($configuredUrl);
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $port = isset($parts['port']) ? ':' . $parts['port'] : '';
                return $parts['scheme'] . '://' . $parts['host'] . $port;
            }

            return rtrim($configuredUrl, '/');
        }

        return config('payway.env') === 'production'
            ? 'https://checkout.payway.com.kh'
            : 'https://checkout-sandbox.payway.com.kh';
    }

    /** PayWay hash: base64( HMAC-SHA512( fields joined with nothing, api key ) ) */
    private static function sign(array $fields): string
    {
        $key = (string) config('payway.api_key');
        $message = implode('', array_map(static fn ($v) => (string) $v, $fields));

        return base64_encode(hash_hmac('sha512', $message, $key, true));
    }

    /** Order total in VND converted to a USD string such as "12.34" (rounded up to the cent). */
    public static function usdAmount(int $vnd): string
    {
        $rate = max((float) config('payway.vnd_per_usd', 25000), 1.0);
        $usd = ceil(($vnd / $rate) * 100) / 100;

        return number_format(max(0.01, $usd), 2, '.', '');
    }

    /** Creates a KHQR code. Returns ['qr_image', 'deeplink', 'amount'] or throws RuntimeException. */
    public static function generateQr(Order $order, string $tranId): array
    {
        $reqTime = gmdate('YmdHis');
        $merchant = (string) config('payway.merchant_id');
        $amount = self::usdAmount((int) round((float) $order->total));

        $cleanName = trim((string) preg_replace('/[^\p{L}\s]/u', '', (string) $order->customer_name));
        $parts = $cleanName !== '' ? preg_split('/\s+/', $cleanName, 2) : [];
        $first = mb_substr($parts[0] ?? '', 0, 20) ?: 'Customer';
        $last = mb_substr($parts[1] ?? '', 0, 20);
        $phone = substr((string) preg_replace('/\D/', '', (string) $order->phone), 0, 20);

        // ABA requires callback_url to be base64-encoded
        $callbackUrl = base64_encode(route('payway.callback'));

        $body = [
            'req_time' => $reqTime,
            'merchant_id' => $merchant,
            'tran_id' => $tranId,
            'first_name' => $first,
            'email' => mb_substr((string) $order->email, 0, 50),
            'amount' => $amount,
            'currency' => 'USD',
            'purchase_type' => 'purchase',
            'payment_option' => 'abapay_khqr',
            'callback_url' => $callbackUrl,
            'lifetime' => max((int) config('payway.lifetime', 10), 1),
            'qr_image_template' => 'template3_color',
        ];
        if ($last !== '') {
            $body['last_name'] = $last;
        }
        if (strlen($phone) >= 8) {
            $body['phone'] = $phone;
        }

        // Hash field order is fixed by ABA. Fields we do not send count as empty text.
        $g = static fn (string $k) => (string) ($body[$k] ?? '');
        $body['hash'] = self::sign([
            $g('req_time'), $g('merchant_id'), $g('tran_id'), $g('amount'),
            '',                                   // items
            $g('first_name'), $g('last_name'), $g('email'), $g('phone'),
            $g('purchase_type'), $g('payment_option'),
            $g('callback_url'), '',               // callback_url, return_deeplink
            $g('currency'),
            '', '', '',                           // custom_fields, return_params, payout
            $g('lifetime'), $g('qr_image_template'),
        ]);

        $response = Http::acceptJson()->asJson()->timeout(20)
            ->post(self::base() . '/api/payment-gateway/v1/payments/generate-qr', $body);

        if (!$response->successful()) {
            throw new RuntimeException('PayWay did not answer (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new RuntimeException('PayWay returned an invalid response format.');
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

        return [
            'qr_image' => $image,
            'deeplink' => (string) ($json['abapay_deeplink'] ?? ''),
            'amount' => $amount,
        ];
    }

    /** Queries PayWay for full transaction status & metadata. */
    public static function checkTransaction(string $tranId): array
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

        if (!$response->successful()) {
            throw new RuntimeException('PayWay check-transaction-2 failed (HTTP ' . $response->status() . ').');
        }

        $json = $response->json();
        $result = is_array($json) ? $json : [];

        Log::debug('PayWay check-transaction-2 response', [
            'tran_id' => $tranId,
            'http_status' => $response->status(),
            'response' => $result,
        ]);

        return $result;
    }

    /** Returns true only when PayWay explicitly reports the transaction as approved/paid. */
    public static function isApproved(array $txResponse): bool
    {
        $code = data_get($txResponse, 'data.payment_status_code');
        if (is_numeric($code) && (int) $code === 0) {
            return true;
        }

        $statusText = strtoupper(trim((string) (
            data_get($txResponse, 'data.payment_status')
            ?? data_get($txResponse, 'payment_status')
            ?? ''
        )));

        return in_array($statusText, ['APPROVED', 'PAID', 'SUCCESS', 'COMPLETED'], true);
    }

    /** Returns 0 = approved, 2 = pending, 3 = declined, null = unknown. */
    public static function checkStatus(string $tranId): ?int
    {
        $json = self::checkTransaction($tranId);
        $code = data_get($json, 'data.payment_status_code');

        return is_numeric($code) ? (int) $code : null;
    }

    /** Extracts payer info, transaction IDs, amount, and paid timestamp from PayWay payload/response. */
    public static function extractReceiptData(array $payload): array
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        $first = trim((string) ($data['first_name'] ?? ''));
        $last = trim((string) ($data['last_name'] ?? ''));
        $fullName = trim($first . ' ' . $last);

        $rawAmount = $data['payment_amount'] ?? $data['total_amount'] ?? $data['amount'] ?? null;
        $paidAmount = is_numeric($rawAmount) ? (float) $rawAmount : null;

        $paidAt = null;
        $rawTime = $data['payment_date'] ?? $data['paid_at'] ?? $data['transaction_date'] ?? $data['datetime'] ?? null;
        if (is_string($rawTime) && trim($rawTime) !== '') {
            try {
                $paidAt = Carbon::parse($rawTime);
            } catch (Throwable) {
                $paidAt = null;
            }
        }

        return array_filter([
            'payer_name' => $fullName !== '' ? $fullName : ($data['payer_name'] ?? $data['customer_name'] ?? null),
            'payer_account' => $data['payer_account'] ?? $data['account_no'] ?? $data['from_account'] ?? null,
            'payer_bank' => $data['bank_name'] ?? $data['issuer_bank'] ?? $data['bank'] ?? null,
            'payway_trx_id' => $data['bank_ref'] ?? $data['trx_id'] ?? $data['transaction_id'] ?? $data['tran_id'] ?? null,
            'payway_apv' => $data['apv'] ?? $data['approval_code'] ?? null,
            'payment_type' => $data['payment_type'] ?? $data['payment_option'] ?? $data['payment_method'] ?? null,
            'paid_amount' => $paidAmount,
            'paid_currency' => $data['payment_currency'] ?? $data['currency'] ?? null,
            'paid_at' => $paidAt,
        ], static fn ($v) => $v !== null && $v !== '');
    }
}