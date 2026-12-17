<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\NotivGoEvent;
use App\Models\Order;
use App\Models\Payment;
use App\Services\NotivGo;
use App\Services\OrderWorkflow;
use App\Support\PaymentGateway;
use App\Support\Rupiah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi "uang masuk" yang diteruskan HP toko lewat NotivGo. Dicocokkan ke pesanan QRIS yang menunggu
 * pembayaran dengan nominal unik yang sama. Kiriman ulang (event_id sama) tidak diproses dua kali.
 */
class NotivGoWebhookController extends Controller
{
    public function __invoke(Request $request, OrderWorkflow $workflow): JsonResponse
    {
        $timestamp = $request->header('X-Timestamp');
        if (! NotivGo::validSignature($request->getContent(), $timestamp, $request->header('X-Nonce'), $request->header('X-Signature'))) {
            return response()->json(['error' => 'invalid_signature'], 401);
        }
        // Selisih jam HP terlalu jauh: HP menyetel ulang jamnya dari server_time lalu mengirim ulang
        if (abs(time() - (int) $timestamp) > NotivGo::CLOCK_SKEW) {
            return response()->json(['error' => 'clock_skew', 'server_time' => time()], 401);
        }

        if ($request->input('event') === 'webhook.test') {
            return response()->json(['message' => 'OK']);
        }

        $eventId = (string) ($request->input('event_id') ?: $request->header('Idempotency-Key'));
        if ($eventId === '') {
            return response()->json(['message' => 'event_id kosong'], 422);
        }

        $amount = (int) round((float) $request->input('amount'));
        $capturedMs = (int) ($request->input('captured_at') ?: $request->input('post_time'));
        // Carbon 3 membuat waktu dari timestamp dalam UTC; samakan dengan zona waktu aplikasi sebelum dibandingkan di query
        $capturedAt = $capturedMs > 0 ? Carbon::createFromTimestampMs($capturedMs)->setTimezone(config('app.timezone')) : now();

        try {
            $event = NotivGoEvent::create([
                'event_id' => $eventId,
                'amount' => $amount ?: null,
                'app_name' => mb_substr((string) $request->input('app_name'), 0, 100) ?: null,
                'direction' => $request->input('direction'),
                'captured_at' => $capturedAt,
                'result' => 'diterima',
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Sudah diproses']);
        }

        // Hanya notifikasi uang masuk yang dianggap pembayaran (dokumentasi NotivGo)
        if ($request->input('direction') !== 'in' || $amount <= 0) {
            $event->update(['result' => 'bukan pembayaran']);

            return response()->json(['message' => 'OK']);
        }

        $candidates = Order::query()
            ->whereHas('payment', fn ($q) => $q->where('gateway', PaymentGateway::NOTIVGO)->where('status', Payment::PENDING)->where('amount', $amount))
            ->where('created_at', '<=', $capturedAt->copy()->addMinutes(2))
            ->whereIn('status', [OrderStatus::MenungguPembayaran, OrderStatus::Kedaluwarsa])
            ->where('payment_due_at', '>=', $capturedAt->copy()->subMinutes(2))
            ->with('payment')
            ->get();

        $waiting = $candidates->filter->isAwaitingPayment();

        if ($waiting->count() === 1) {
            $order = $waiting->first();
            $workflow->transition($order, OrderStatus::Lunas, data: [
                'method' => trim('QRIS '.$request->input('app_name')),
            ]);
            $event->update(['order_id' => $order->id, 'result' => 'lunas']);
        } elseif ($waiting->count() > 1) {
            // Nominal kembar: jangan menebak, admin yang memilih
            foreach ($waiting as $order) {
                $order->update(['admin_note' => trim($order->admin_note."\nPerlu dicek: uang masuk ".Rupiah::format($amount).' ('.$capturedAt->format('d/m H.i').') cocok dengan beberapa pesanan.')]);
            }
            $event->update(['result' => 'perlu dicek']);
            Log::warning("NotivGo: uang masuk {$amount} cocok dengan {$waiting->count()} pesanan", ['event_id' => $eventId]);
        } elseif ($candidates->isNotEmpty()) {
            // Dibayar sebelum batas, tetapi notifikasi tiba setelah pesanan kedaluwarsa (stok sudah kembali)
            $order = $candidates->first();
            $order->update(['admin_note' => trim($order->admin_note."\nDibayar setelah batal (QRIS ".$capturedAt->format('d/m H.i').'): kembalikan dana atau buat ulang pesanan.')]);
            $event->update(['order_id' => $order->id, 'result' => 'setelah batal']);
        } else {
            $event->update(['result' => 'tidak cocok']);
        }

        return response()->json(['message' => 'OK']);
    }
}
