<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\NotivGo;
use App\Services\OrderService;
use App\Services\OrderWorkflow;
use App\Support\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

/** Halaman status bayar: menunggu pembayaran (QRIS atau tombol ke gateway), lunas, atau kedaluwarsa */
class PaymentController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load(['items', 'payment', 'shipment']);

        return view('pesanan.bayar', [
            'order' => $order,
            'gateway' => $order->payment?->gateway ?? PaymentGateway::for($request->user()),
        ]);
    }

    /** Membuka halaman bayar gateway (Midtrans/Xendit), atau membuat ulang QRIS yang gagal dibuat */
    public function pay(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if (! $order->isAwaitingPayment()) {
            return redirect()->route('pesanan.bayar', $order);
        }

        $orders->createInvoice($order);
        $payment = $order->payment()->first();

        if ($payment?->gateway === PaymentGateway::NOTIVGO) {
            return $payment->qris_payload
                ? redirect()->route('pesanan.bayar', $order)
                : redirect()->route('pesanan.bayar', $order)->with('flash_error', 'Kode QRIS belum bisa dibuat. Coba lagi beberapa saat lagi.');
        }

        return $payment?->invoice_url
            ? redirect()->away($payment->invoice_url)
            : redirect()->route('pesanan.bayar', $order)->with('flash_error', 'Halaman pembayaran belum bisa dibuka. Coba lagi beberapa saat lagi.');
    }

    /**
     * Status untuk halaman bayar QRIS (dicek berkala oleh browser). Dengan ?cek=1 (tombol "Saya sudah bayar")
     * status order di NotivGo ikut dicek, sebagai cadangan bila notifikasi dari HP toko belum sampai.
     */
    public function status(Request $request, Order $order, NotivGo $notivgo, OrderWorkflow $workflow): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($request->boolean('cek') && $order->isAwaitingPayment() && $order->payment?->gateway === PaymentGateway::NOTIVGO
            && Cache::add("notivgo-cek:{$order->id}", true, 20)) {
            try {
                if ($notivgo->orderStatus($order) === 'paid') {
                    $workflow->transition($order, OrderStatus::Lunas, data: ['method' => 'QRIS']);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        $order->refresh();

        return response()->json(['status' => $order->status->value, 'paid' => ! $order->isAwaitingPayment() && ! $order->status->releasesStock()]);
    }
}
