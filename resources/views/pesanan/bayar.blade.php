@php
    use App\Enums\OrderStatus;
    use App\Support\Rupiah;
    use App\Support\Waktu;
    use App\Support\WhatsApp;

    $status = $order->status;
    $payment = $order->payment;
    // QRIS NotivGo: pembeli membayar nominal unik (total dikurangi kode unik, ditanggung toko)
    $qris = $gateway === \App\Support\PaymentGateway::NOTIVGO && $status === OrderStatus::MenungguPembayaran && $payment;
    // Nominal yang dibayar (atau sudah dibayar) pembeli, juga setelah lunas
    $bayar = $gateway === \App\Support\PaymentGateway::NOTIVGO && $payment && $payment->unique_code > 0 ? $payment->amount : $order->total;
@endphp

<x-layouts.shop :title="'Pembayaran '.$order->code">
    <div class="mx-auto flex max-w-2xl flex-col gap-6 px-4 pb-20 pt-10 sm:px-6">
        <div class="flex flex-col gap-6 rounded-3xl bg-white p-6 sm:p-10">
            <div class="flex flex-col gap-2">
                <p class="text-[15px] text-ink-soft">Kode pesanan <span class="font-bold tracking-wide text-ink">{{ $order->code }}</span></p>
                <h1 class="font-display text-[30px] leading-tight sm:text-[36px]">{{ match ($status) {
                    OrderStatus::MenungguPembayaran => 'Selesaikan pembayaran',
                    OrderStatus::Kedaluwarsa => 'Batas bayar terlewat',
                    OrderStatus::Dibatalkan => 'Pesanan dibatalkan',
                    default => 'Pembayaran diterima',
                } }}</h1>
            </div>

            <dl class="flex flex-col gap-2 rounded-2xl bg-cream p-5 text-[15px]">
                <div class="flex justify-between gap-4"><dt>Total bayar</dt><dd class="text-2xl font-bold">{{ Rupiah::format($bayar) }}</dd></div>
                @if ($bayar !== $order->total)
                    <p class="text-sm text-ink-soft">Total pesanan {{ Rupiah::format($order->total) }} dikurangi kode unik {{ Rupiah::format($payment->unique_code) }} agar pembayaranmu langsung dikenali.</p>
                @endif
                @if ($status === OrderStatus::MenungguPembayaran && $order->payment_due_at)
                    <div class="flex flex-wrap justify-between gap-x-4"><dt>Bayar sebelum</dt><dd class="font-semibold">{{ Waktu::lengkap($order->payment_due_at) }}</dd></div>
                @endif
            </dl>

            @if ($status === OrderStatus::MenungguPembayaran)
                @if ($qris && $payment->qris_payload)
                    <div x-data="{
                            cek: false,
                            async muat(manual = false) {
                                if (manual) this.cek = true;
                                try {
                                    const r = await fetch(@js(route('pesanan.status', $order)) + (manual ? '?cek=1' : ''), { headers: { Accept: 'application/json' } });
                                    const d = await r.json();
                                    if (d.status !== @js(OrderStatus::MenungguPembayaran->value)) location.reload();
                                } catch (e) {}
                                if (manual) setTimeout(() => this.cek = false, 3000);
                            },
                         }"
                         x-init="setInterval(() => muat(), 5000)"
                         class="flex flex-col items-center gap-4 rounded-2xl border border-dusty-pink p-5 text-center">
                        <p class="text-[15px] font-semibold">Scan QRIS ini dari aplikasi bank atau e-wallet apa pun</p>
                        @if ($payment->qris_png)
                            <img src="data:image/png;base64,{{ $payment->qris_png }}" alt="Kode QRIS pembayaran {{ $order->code }} sebesar {{ Rupiah::format($bayar) }}"
                                 width="280" height="280" class="h-[280px] w-[280px] rounded-xl bg-white p-2 [image-rendering:pixelated]">
                        @endif
                        <p class="text-sm text-ink-soft">Nominal sudah terisi otomatis: <span class="font-bold text-ink">{{ Rupiah::format($bayar) }}</span>. Pastikan nominal di aplikasimu sama persis.</p>
                        <p class="text-sm text-ink-soft">Halaman ini berubah sendiri setelah pembayaran diterima, biasanya kurang dari 1 menit.</p>
                        <button type="button" @click="muat(true)" :disabled="cek" class="btn-outline h-12 w-full">
                            <span x-show="! cek">Saya sudah bayar, cek status</span>
                            <span x-show="cek" x-cloak>Mengecek…</span>
                        </button>
                    </div>
                @elseif ($qris)
                    <form method="post" action="{{ route('pesanan.bayar.mulai', $order) }}" class="flex flex-col gap-3">
                        @csrf
                        <button type="submit" class="btn-primary h-14 w-full">Tampilkan kode QRIS</button>
                        <p class="text-sm text-ink-soft">Kode QRIS belum berhasil dibuat. Tekan tombol di atas untuk mencoba lagi.</p>
                    </form>
                @elseif ($gateway)
                    <form method="post" action="{{ route('pesanan.bayar.mulai', $order) }}" class="flex flex-col gap-3">
                        @csrf
                        <button type="submit" class="btn-primary h-14 w-full">Bayar sekarang</button>
                        <p class="text-sm text-ink-soft">Kamu diarahkan ke halaman pembayaran {{ \App\Support\PaymentGateway::label($gateway) }}: virtual account bank, e-wallet, atau QRIS. Setelah bayar, status pesanan berubah otomatis dalam beberapa menit.</p>
                    </form>
                @else
                    {{-- Kunci gateway belum dipasang: pembayaran dikonfirmasi admin secara manual --}}
                    <div class="card-dashed flex flex-col items-start gap-3 p-5">
                        <p class="text-[15px]">Pembayaran online sedang disiapkan. Hubungi admin via WhatsApp dan sebutkan kode pesanan untuk mendapatkan cara pembayaran. Stok sudah kami simpan untukmu sampai batas bayar.</p>
                        @if ($wa = WhatsApp::link('Halo '.\App\Support\Brand::name().", saya mau bayar pesanan {$order->code} sebesar ".Rupiah::format($order->total).'.'))
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn-primary">Hubungi admin via WhatsApp</a>
                        @else
                            <p class="text-[15px] font-semibold">WhatsApp {{ WhatsApp::display() }}</p>
                        @endif
                    </div>
                @endif
            @elseif ($status->releasesStock())
                <p class="text-[15px]">
                    {{ $order->cancel_reason ?: 'Pesanan ini dibatalkan.' }} Barang sudah dikembalikan ke stok; silakan pesan lagi bila masih berminat.
                </p>
                <form method="post" action="{{ route('akun.pesanan.beli-lagi', $order) }}">
                    @csrf
                    <button type="submit" class="btn-primary">Masukkan lagi ke keranjang</button>
                </form>
            @else
                <p class="text-[15px]">Terima kasih. Pesananmu kami siapkan; nomor resi dikirim lewat email dan tampil di halaman pesanan begitu paket dikirim.</p>
            @endif

            <a href="{{ route('akun.pesanan.show', $order) }}" class="inline-flex min-h-[44px] items-center self-start text-[15px] font-semibold underline underline-offset-4">Lihat detail pesanan</a>
        </div>
    </div>
</x-layouts.shop>
