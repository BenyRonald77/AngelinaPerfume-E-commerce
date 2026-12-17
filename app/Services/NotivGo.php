<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Brand;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * NotivGo (notivgo.com): QRIS dinamis dari QRIS statis toko. Uang masuk langsung ke pemilik QRIS;
 * NotivGo hanya meneruskan notifikasi "uang masuk" dari HP toko ke /webhooks/notivgo.
 * Pencocokan memakai nominal, jadi tiap pesanan terbuka dibayar dengan nominal unik (total dikurangi kode unik).
 */
class NotivGo
{
    /** Kode unik 1..MAX_CODE rupiah, ditanggung toko */
    public const MAX_CODE = 499;

    /** Batas selisih jam HP dan server (detik), sesuai dokumentasi NotivGo */
    public const CLOCK_SKEW = 300;

    public static function enabled(): bool
    {
        return filled(config('services.notivgo.api_key')) && filled(config('services.notivgo.webhook_secret'));
    }

    /** Selama masa uji (NOTIVGO_TEST_EMAILS terisi) hanya akun tertentu yang melihat QRIS */
    public static function availableFor(?User $user): bool
    {
        if (! self::enabled()) {
            return false;
        }

        $emails = collect(explode(',', (string) config('services.notivgo.test_emails')))
            ->map(fn (string $e) => Str::lower(trim($e)))
            ->filter();

        return $emails->isEmpty() || ($user !== null && $emails->contains(Str::lower($user->email)));
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) config('services.notivgo.api_key'))
            ->baseUrl(rtrim((string) config('services.notivgo.base_url'), '/'))
            ->acceptJson()
            ->timeout(20);
    }

    /**
     * Membuat QRIS dinamis untuk pesanan. order_ref = kode pesanan, jadi permintaan ulang mengembalikan QR yang sama tanpa biaya.
     *
     * @return array{payload: string, png: ?string, ref: string}
     */
    public function generate(Order $order, int $amount): array
    {
        $seconds = max(300, (int) now()->diffInSeconds($order->payment_due_at, false));

        $response = $this->http()->post('/v1/generate', array_filter([
            'order_ref' => $order->code,
            'amount' => $amount,
            'qris_id' => config('services.notivgo.qris_id') ?: null,
            'format' => 'png',
            'create_order' => true,
            'expires_in' => $seconds,
            'note' => Str::limit('Pesanan '.$order->code.' di '.Brand::name(), 200, ''),
        ], fn ($v) => $v !== null));

        if (! $response->successful() || ! $response->json('qris_payload')) {
            throw new RuntimeException('NotivGo menolak pembuatan QRIS: '.$response->status().' '.$response->body());
        }

        return [
            'payload' => (string) $response->json('qris_payload'),
            'png' => $response->json('qris_png_base64'),
            'ref' => (string) ($response->json('order_id') ?? $response->json('generate_id')),
        ];
    }

    /** Status order di NotivGo (open, paid, expired, canceled), dipakai saat pembeli menekan "Cek status" */
    public function orderStatus(Order $order): ?string
    {
        $response = $this->http()->get('/v1/orders/'.rawurlencode($order->code));

        return $response->successful() ? $response->json('status') : null;
    }

    /**
     * Kode unik agar nominal pesanan tidak kembar dengan pesanan QRIS lain yang masih menunggu pembayaran.
     */
    public static function uniqueCode(int $total): int
    {
        $taken = Payment::query()
            ->where('gateway', 'notivgo')
            ->where('status', Payment::PENDING)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::MenungguPembayaran))
            ->pluck('amount')
            ->flip();

        $max = min(self::MAX_CODE, $total - 1);
        foreach (collect(range(1, max(1, $max)))->shuffle() as $code) {
            if (! $taken->has($total - $code)) {
                return $code;
            }
        }

        return random_int(1, max(1, $max));
    }

    /**
     * Tanda tangan webhook: X-Signature = "sha256=" + HMAC-SHA256(secret, timestamp + "." + nonce + "." + raw body).
     */
    public static function validSignature(string $rawBody, ?string $timestamp, ?string $nonce, ?string $signature): bool
    {
        $secret = (string) config('services.notivgo.webhook_secret');
        if ($secret === '' || blank($timestamp) || blank($nonce) || blank($signature)) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$rawBody, $secret);

        return hash_equals($expected, $signature);
    }
}
