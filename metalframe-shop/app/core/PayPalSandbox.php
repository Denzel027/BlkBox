<?php

final class PayPalSandbox
{
    private const API = 'https://api-m.sandbox.paypal.com';
    private string $token;

    public function __construct(string $client, string $secret)
    {
        [$status, $data] = $this->request('/v1/oauth2/token', [
            CURLOPT_USERPWD => "$client:$secret",
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        ]);
        if ($status !== 200 || empty($data['access_token'])) {
            throw new RuntimeException('Sandbox authentication failed');
        }
        $this->token = $data['access_token'];
    }

    private function request(string $path, array $options): array
    {
        $curl = curl_init(self::API . $path);
        curl_setopt_array($curl, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new RuntimeException('Sandbox connection error ' . curl_errno($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if ($status >= 400) {
            error_log('PayPal Sandbox HTTP ' . $status . ' debug ID ' . ($data['debug_id'] ?? 'unknown'));
        }
        return [$status, $data];
    }

    public function orders(string $path, ?array $body = null, string $key = ''): array
    {
        $headers = ['Authorization: Bearer ' . $this->token, 'Content-Type: application/json', 'Prefer: return=representation'];
        $options = [];
        if ($body !== null) {
            $headers[] = 'PayPal-Request-Id: ' . $key;
            $options[CURLOPT_POSTFIELDS] = json_encode((object)$body, JSON_THROW_ON_ERROR);
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        return $this->request('/v2/checkout/orders' . $path, $options);
    }

    public function create(array $order): array
    {
        return $this->orders('', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $order['payment_id'],
                'description' => 'BLKBOX print order #' . $order['order_id'],
                'amount' => ['currency_code' => 'USD', 'value' => $order['total']],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW',
                'brand_name' => 'BLKBOX Print',
            ]]],
        ], $order['payment_id']);
    }

    public function details(array $order): array
    {
        [$status, $data] = $this->orders('/' . rawurlencode($order['paypal_order_id']));
        if ($status !== 200) throw new RuntimeException('Payment lookup failed');
        $units = $data['purchase_units'] ?? [];
        $unit = $units[0] ?? [];
        if (($data['id'] ?? '') !== $order['paypal_order_id'] || count($units) !== 1
            || ($unit['custom_id'] ?? '') !== $order['payment_id']
            || ($unit['amount']['currency_code'] ?? '') !== 'USD'
            || ($unit['amount']['value'] ?? '') !== $order['total']) {
            throw new RuntimeException('PayPal order mismatch');
        }
        return $data;
    }
}
