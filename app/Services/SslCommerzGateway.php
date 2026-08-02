<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SslCommerzGateway
{
    public function isDemo(): bool
    {
        return $this->mode() === 'demo';
    }

    public function isConfigured(): bool
    {
        return filled(config('services.sslcommerz.store_id')) && filled(config('services.sslcommerz.store_password'));
    }

    public function mode(): string
    {
        return (string) config('services.sslcommerz.mode', 'demo');
    }

    public function createSession(Payment $payment, Appointment $appointment, User $patient): array
    {
        if ($this->isDemo()) {
            return [
                'status' => 'SUCCESS',
                'sessionkey' => 'demo-'.$payment->transaction_id,
                'GatewayPageURL' => route('payments.demo', $appointment),
            ];
        }

        $this->ensureConfigured();

        $response = Http::asForm()->timeout(30)->post($this->baseUrl().'/gwprocess/v4/api.php', [
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => $payment->currency,
            'tran_id' => $payment->transaction_id,
            'success_url' => route('payments.sslcommerz.success'),
            'fail_url' => route('payments.sslcommerz.fail'),
            'cancel_url' => route('payments.sslcommerz.cancel'),
            'ipn_url' => route('payments.sslcommerz.ipn'),
            'cus_name' => $patient->name,
            'cus_email' => $patient->email,
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $patient->phone ?: '01700000000',
            'shipping_method' => 'NO',
            'product_name' => 'MediBridge video consultation',
            'product_category' => 'Healthcare',
            'product_profile' => 'non-physical-goods',
            'value_a' => $appointment->public_id,
        ]);

        $response->throw();
        $data = $response->json();

        if (! is_array($data) || empty($data['GatewayPageURL'])) {
            throw new RuntimeException($data['failedreason'] ?? 'SSLCOMMERZ did not return a checkout URL.');
        }

        return $data;
    }

    public function validate(string $validationId): array
    {
        $this->ensureConfigured();

        $response = Http::timeout(30)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
            'val_id' => $validationId,
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
            'v' => 1,
            'format' => 'json',
        ]);

        $response->throw();

        return $response->json() ?: [];
    }

    private function baseUrl(): string
    {
        if (! in_array($this->mode(), ['sandbox', 'live'], true)) {
            throw new RuntimeException('SSLCOMMERZ_MODE must be demo, sandbox, or live.');
        }

        return $this->mode() === 'sandbox'
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('SSLCOMMERZ merchant credentials are not configured.');
        }
    }
}
