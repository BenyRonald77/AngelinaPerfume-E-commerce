<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Brand;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Midtrans Snap (mode redirect): pembeli dibawa ke halaman bayar Midtrans (VA, e-wallet, QRIS, kartu).
 * Toko tidak menyimpan data kartu; status lunas datang dari notifikasi HTTP yang ditandatangani.
 */
class Midtrans
{
    public static function enabled(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    public static function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private static function snapUrl(): string
    {
        return self::isProduction() ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * @return array{token: string, redirect_url: string}
     */
    public function createTransaction(Order $order): array
    {
        $order->loadMissing(['items', 'user']);
        $minutes = max(5, (int) ceil(now()->diffInSeconds($order->payment_due_at, false) / 60));

        $items = $order->items->where('is_gift', false)->map(fn (OrderItem $i) => [
            'id' => Str::limit($i->sku, 50, ''),
            'price' => $i->price,
            'quantity' => $i->quantity,
            'name' => Str::limit(trim("{$i->product_name} {$i->aroma_name} {$i->size_label}"), 50, ''),
        ])->values();

        if ($order->shipping_cost) {
            $items->push(['id' => 'ONGKIR', 'price' => $order->shipping_cost, 'quantity' => 1, 'name' => 'Ongkos kirim']);
        }
        if ($order->packaging_fee) {
            $items->push(['id' => 'PACKING', 'price' => $order->packaging_fee, 'quantity' => 1, 'name' => 'Extra dus/bubble wrap']);
        }

        // Midtrans menolak bila jumlah rincian tidak sama dengan total; selisih (bila ada) dicatat sebagai penyesuaian
        $diff = $order->total - $items->sum(fn (array $i) => $i['price'] * $i['quantity']);
        if ($diff !== 0) {
            $items->push(['id' => 'ADJ', 'price' => $diff, 'quantity' => 1, 'name' => 'Penyesuaian']);
        }

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->post(self::snapUrl(), [
                'transaction_details' => ['order_id' => $order->code, 'gross_amount' => $order->total],
                'item_details' => $items->all(),
                'customer_details' => [
                    'first_name' => Str::limit($order->recipient_name, 255, ''),
                    'email' => $order->user->email,
                    'phone' => $order->phone,
                    'shipping_address' => [
                        'first_name' => Str::limit($order->recipient_name, 255, ''),
                        'phone' => $order->phone,
                        'address' => Str::limit(trim("{$order->address_line}, {$order->district}"), 200, ''),
                        'city' => $order->city,
                        'postal_code' => $order->postal_code,
                        'country_code' => 'IDN',
                    ],
                ],
                'expiry' => ['start_time' => now()->format('Y-m-d H:i:s O'), 'unit' => 'minute', 'duration' => $minutes],
                'callbacks' => ['finish' => route('pesanan.bayar', $order)],
                'custom_field1' => Brand::name(),
            ]);

        if (! $response->successful() || ! $response->json('redirect_url')) {
            throw new RuntimeException('Midtrans menolak pembuatan transaksi: '.$response->status().' '.$response->body());
        }

        return ['token' => (string) $response->json('token'), 'redirect_url' => (string) $response->json('redirect_url')];
    }

    /** Notifikasi sah bila signature_key = SHA512(order_id + status_code + gross_amount + server key) */
    public static function validSignature(array $payload): bool
    {
        $key = (string) config('services.midtrans.server_key');
        $signature = (string) ($payload['signature_key'] ?? '');
        if ($key === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$key);

        return hash_equals($expected, $signature);
    }
}
