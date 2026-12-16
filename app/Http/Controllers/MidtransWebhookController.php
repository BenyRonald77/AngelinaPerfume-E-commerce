<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Midtrans;
use App\Services\OrderWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi pembayaran dari Midtrans (Payment Notification URL di dashboard Midtrans).
 * Aman dipanggil berulang: pesanan yang sudah lunas atau batal tidak diubah lagi.
 */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, OrderWorkflow $workflow): JsonResponse
    {
        $payload = $request->all();
        if (! Midtrans::validSignature($payload)) {
            return response()->json(['message' => 'Signature tidak sah'], 401);
        }

        $order = Order::where('code', (string) $request->input('order_id'))->first();
        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        $status = (string) $request->input('transaction_status');
        $fraud = (string) $request->input('fraud_status', 'accept');
        $paid = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');

        if ($paid && $order->isAwaitingPayment()) {
            $amount = (int) round((float) $request->input('gross_amount'));
            if ($amount < $order->total) {
                Log::warning("Midtrans: pembayaran {$order->code} kurang ({$amount} < {$order->total})", $payload);

                return response()->json(['message' => 'Jumlah tidak sesuai'], 422);
            }

            $workflow->transition($order, OrderStatus::Lunas, data: [
                'method' => trim('Midtrans '.str_replace('_', ' ', (string) $request->input('payment_type'))),
            ]);
        } elseif ($paid && $order->status->releasesStock() && ! str_contains((string) $order->admin_note, 'Dibayar setelah batal')) {
            // Dibayar tepat saat pesanan kedaluwarsa: stok sudah kembali, admin perlu menindaklanjuti
            Log::warning("Midtrans: {$order->code} dibayar setelah {$order->status->label()}", $payload);
            $order->update(['admin_note' => trim($order->admin_note."\nDibayar setelah batal (Midtrans ".now()->format('d/m H.i').'): kembalikan dana atau buat ulang pesanan.')]);
        } elseif ($status === 'expire' && $order->isAwaitingPayment()) {
            $workflow->transition($order, OrderStatus::Kedaluwarsa);
        }

        return response()->json(['message' => 'OK']);
    }
}
