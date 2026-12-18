@php
    use App\Models\Setting;
    use App\Support\Brand;
    use App\Support\PaymentGateway;

    $brand = e(Brand::name());
    $jam = Setting::int('payment_window_hours');
    $link = fn (string $route, string $text) => '<a href="'.route($route).'" class="font-semibold underline underline-offset-4">'.$text.'</a>';

    $sections = [
        ['Akun', [
            'Belanja di website ini memerlukan akun. Kamu bisa daftar dengan email atau masuk lewat Google.',
            'Pastikan nama, nomor HP, dan alamat pengiriman benar. Kami mengirim paket sesuai alamat yang kamu pilih saat checkout.',
            'Jaga kerahasiaan password akunmu. Pesanan yang dibuat dari akunmu dianggap dibuat olehmu.',
        ]],
        ['Produk dan harga', [
            "{$brand} menjual parfum original dalam bentuk decant (share in bottle) dan full size.",
            'Decant berisi cairan asli yang dipindahkan dari botol original ke botol kaca, tanpa tambahan alkohol, dan disegel sebelum dikirim.',
            'Harga dalam Rupiah. Harga yang berlaku adalah harga di halaman produk saat pesanan dibuat. Harga flash sale hanya berlaku selama jadwal flash sale.',
            'Beberapa produk punya batas beli per pesanan. Batasnya tampil di halaman produk dan diperiksa saat checkout.',
        ]],
        ['Pesanan dan pembayaran', [
            'Setelah pesanan dibuat, stok disimpan untukmu sampai dibayar.',
            "Pesanan harus dibayar dalam {$jam} jam. Lewat dari itu, pesanan batal otomatis dan stok kembali.",
            PaymentGateway::active() === PaymentGateway::NOTIVGO
                ? 'Pembayaran lewat QRIS: scan kode QR di halaman pembayaran dari aplikasi bank atau e-wallet apa pun. Nominal sudah terisi, termasuk potongan kode unik beberapa rupiah.'
                : 'Pembayaran online diproses oleh '.e(PaymentGateway::label()).' (virtual account bank, e-wallet, QRIS, dan metode lain yang tersedia di halaman pembayaran). Website ini tidak menyimpan data kartu.',
            'Status pesanan berubah menjadi Lunas otomatis setelah pembayaran diterima, dan kamu mendapat email konfirmasi.',
        ]],
        ['Pengiriman', [
            'Ongkos kirim dihitung dari berat paket dan alamat tujuan, dan tampil di checkout sebelum kamu membayar.',
            'Kamu bisa menambah extra dus dan bubble wrap saat checkout dengan biaya '.e(\App\Support\Rupiah::format(Setting::int('packaging_fee'))).'.',
            'Nomor resi dikirim lewat email dan tampil di halaman pesanan begitu paket dikirim.',
        ]],
        ['Hadiah dan promo', [
            'Hadiah otomatis dan promo yang sedang berlaku ditampilkan di keranjang dan checkout, berikut syarat minimal belanjanya.',
            'Hadiah tercatat Rp0 di pesanan dan diberikan selama stok hadiah tersedia.',
        ]],
        ['Komplain dan pengembalian', [
            'Komplain diterima maksimal 1×24 jam sejak paket diterima, dengan video unboxing. Rinciannya ada di '.$link('pengembalian', 'Kebijakan Pengembalian').'.',
        ]],
        ['Data pribadi', [
            'Cara kami mengelola data pribadimu dijelaskan di '.$link('privasi', 'Kebijakan Privasi').'.',
        ]],
        ['Perubahan ketentuan', [
            'Ketentuan ini bisa diperbarui sewaktu-waktu. Pesanan mengikuti ketentuan yang berlaku saat pesanan dibuat.',
            'Pertanyaan tentang ketentuan ini bisa disampaikan lewat halaman '.$link('kontak', 'Kontak').'.',
        ]],
    ];
@endphp

<x-info-page title="Syarat & Ketentuan" since="16 Desember 2026"
             :description="'Syarat dan ketentuan belanja di website '.Brand::name().': akun, harga, pembayaran, pengiriman, dan komplain.'"
             :intro="'Dengan membuat pesanan di website '.Brand::name().', kamu menyetujui ketentuan berikut.'"
             :sections="$sections" />
