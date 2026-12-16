@php
    use App\Models\Setting;
    use App\Support\Brand;

    $jam = Setting::int('payment_window_hours');
    $hari = e(Setting::orPlaceholder('refund_hari', '[JUMLAH HARI]'));
    $link = fn (string $route, string $text) => '<a href="'.route($route).'" class="font-semibold underline underline-offset-4">'.$text.'</a>';

    $sections = [
        ['Komplain yang kami terima', [
            'Produk yang diterima tidak sesuai dengan pesanan (aroma, ukuran, atau jumlah).',
            'Botol pecah atau bocor saat diterima.',
            'Produk tidak original.',
        ]],
        ['Syarat komplain', [
            'Komplain diajukan maksimal 1×24 jam sejak paket diterima.',
            'Wajib ada video unboxing dari paket masih tersegel sampai produk terlihat jelas, tanpa jeda atau potongan.',
            'Sertakan kode pesanan (tertera di email dan halaman Pesanan saya) dan foto produk yang dikomplain.',
        ]],
        ['Cara mengajukan komplain', [
            'Hubungi kami lewat WhatsApp atau email yang tercantum di halaman '.$link('kontak', 'Kontak').', lalu kirim kode pesanan, video unboxing, dan foto.',
            'Kami memeriksa komplain dan memberi jawaban lewat WhatsApp atau email.',
        ]],
        ['Penyelesaian', [
            'Bila komplain disetujui, kami mengirim ulang produk yang sesuai atau mengembalikan dana untuk produk tersebut.',
            "Pengembalian dana ditransfer ke rekening bank atau e-wallet atas nama pembeli paling lambat {$hari} hari kerja setelah komplain disetujui.",
        ]],
        ['Pembatalan pesanan', [
            "Pesanan yang belum dibayar batal otomatis setelah {$jam} jam, tanpa biaya.",
            'Pesanan yang sudah dibayar tidak bisa dibatalkan sendiri dari website. Hubungi kami sebelum pesanan dikirim.',
            'Bila pembayaran masuk setelah pesanan batal otomatis, kami menghubungimu untuk mengembalikan dana atau membuat ulang pesanan.',
        ]],
    ];
@endphp

<x-info-page title="Kebijakan Pengembalian" since="16 Desember 2026"
             :description="'Syarat komplain, pengembalian barang, dan pengembalian dana di '.Brand::name().'.'"
             :intro="'Kebijakan ini mengatur komplain, pengembalian produk, dan pengembalian dana untuk pesanan di website '.Brand::name().'.'"
             :sections="$sections" />
