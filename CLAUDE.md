# CLAUDE.md - Angelia Perfume (toko online)

Website toko sendiri untuk toko Shopee **Angelia Perfume** (https://shopee.co.id/angeliaperfume): decant (share in bottle) dan full size parfum original dari hampir 100 merek. Ada akun pembeli, keranjang, checkout, pembayaran online, dan panel admin.
Selalu balas pengguna dalam Bahasa Indonesia. Teks UI berbahasa Indonesia, harga dalam Rupiah.

## Sumber kebenaran
- **PRD** (Claude Docs): https://claude.ai/artifact/M48wB2NLwtGXuXFry4UmJr. Baca dengan tool Claude Docs (bukan web fetch) sebelum membuat fitur; bagian penting: Katalog & data produk, Varian/ukuran/foto, Desain & palet, Fitur pembeli, Panel admin, Aturan bisnis, Model data, Pertanyaan terbuka.
- **Desain** (kanvas Design): https://claude.ai/artifact/9LyocBwcQh1VivYg5T4sPH, artboard `Main.dc.html` (Beranda) dan `Produk.dc.html` (Detail produk, interaktif). Salinan lokal di `docs/design/`; gambar di file `.dc.html` memakai `/_blob/...` yang hanya jalan di kanvas, versi lokalnya di `docs/design/img/`.
- **Panduan daftar API kurir**: https://claude.ai/artifact/6NPVFdiFhpvaq5kwTw3twZ

## Data produk (di luar repo, jangan di-commit)
Folder `C:\Users\ASUS\Documents\JCP IA\shopee-media\` (sekitar 1,4 GB):
- 182 folder produk. Isi tiap folder: `00-sampul.*` (foto sampul), `01..` (foto produk), `panduan-ukuran*`, `varian-NN-<aroma>.*` (foto per aroma, berisi notes top/middle/base), `info.txt` (kode produk & variasi Shopee, harga/stok/berat per SKU), `deskripsi.txt`.
- `harga-stok-semua.csv`: 4.501 SKU dengan kolom folder, kode_produk, kode_variasi, nama_produk, aroma, ukuran, sku, harga, stok, berat_gram. Ini sumber utama impor/seeder.
- `rekap-penjualan.txt`, `produk-terlaris.csv`: rekap pesanan Shopee Juli–Oktober 2026 (tanpa data pribadi).
- `ekspor/`: file xlsx asli Seller Centre (Informasi Media, Penjualan, Pengiriman, Dasar).
- Skrip Python: `unduh_foto_shopee.py`, `tambah_harga_stok.py`, `rekap_penjualan.py`. File xlsx Shopee tidak bisa dibaca openpyxl; baca XML-nya lewat zipfile seperti di skrip itu.

## Stack
Laravel 12 (PHP 8.2+), MySQL/MariaDB, Filament (panel admin di `/admin`), Blade + Livewire + Tailwind CSS (tanpa server Node di produksi), Laravel Breeze + Socialite (login Google), Xendit (Invoice API + webhook).
- Pengembangan LOKAL dulu. Laptop: PHP 8.2 dan MariaDB dari XAMPP (`C:\xampp`, `mysql.exe` di `C:\xampp\mysql\bin`, belum di PATH), Composer, Node 24, Git, Python 3.12.
- Hosting nanti: DomaiNesia Nimbus Go (cPanel CloudLinux, Apache + Nginx). Dikonfirmasi support DomaiNesia: PHP 8.2/8.3 + ekstensi lewat Select PHP Version, inode unlimited, SSH key untuk deploy GitHub Actions, document root bisa ke `public`, symlink boleh, SMTP Gmail 587/465 tidak diblokir, **cron paling sering tiap 6 menit** (jadwal Laravel pakai everyMinute atau menit kelipatan 6). Jangan bergantung pada queue worker yang selalu jalan, `proc_open`, atau `mail()`; tugas berkala lewat cron (`schedule:run`), email lewat SMTP, build aset di GitHub Actions.

## Aturan bisnis (ringkas; detail di PRD)
1. Produk → aroma → ukuran. **SKU = aroma × ukuran**, masing-masing punya harga, stok, berat, batas beli. Harga bisa berbeda antar aroma pada ukuran yang sama.
2. Listing Shopee "PART 1/2/3" (MYKONOS dan CRUSITA decant) adalah **satu produk** di website.
3. Kode SKU dibuat saat impor: `AP-<nomor produk 4 digit>-<nomor aroma 2 digit>-<ml>ML`, misalnya `AP-0012-03-2ML`. Kode produk dan kode variasi Shopee tetap disimpan untuk pencocokan (sinkron stok nanti).
4. Ukuran tetap: 0,5 dan 1 ml (vial oles), 2/3/5/10 ml (spray), 15 ml (travel size), 37/50/100 ml (botol asli). Nama variasi Shopee "Aroma,Ukuran" dipecah di koma sebelum angka ukuran (ukuran memakai koma desimal, "Topaz,0,5mL (vial oles)").
5. Pembeli **wajib punya akun** (tidak ada guest checkout). Satu admin (pemilik); peran staf gudang disiapkan saja.
6. Hadiah otomatis: **hadiah random** (decant, gantungan, atau item lain; SKU "Mystery Gift") untuk belanja **decant** min. Rp100.000 (full size tidak dihitung, 1 hadiah per pesanan, tidak kelipatan), free tester untuk total belanja min. Rp400.000; tercatat Rp0 di pesanan. Aturan hadiah bisa dibatasi per jenis (`gift_rules.category_id`); bar progres di keranjang, checkout, dan halaman produk (`components/gift-progress`). Listing GWP Shopee bukan produk katalog.
7. Batas beli per SKU (full size MYKONOS 1 botol per pesanan). Extra dus/bubble wrap = opsi checkout Rp1.700.
8. Stok berkurang saat pesanan dibuat; pesanan tidak dibayar 24 jam batal otomatis dan stok kembali. Stok tidak boleh minus.
9. Jangan menampilkan data yang belum pasti. Stok habis tampil "Stok habis" dengan tombol tanya via WhatsApp. Data yang belum ada pakai placeholder, misalnya `[NOMOR TOKO]`.
10. Deskripsi decant di Shopee kebanyakan hanya aturan toko yang diulang: tampilkan di halaman Bantuan, bukan per produk. Deskripsi full size (notes, BPOM) tampil di halaman produk.

## Keputusan yang masih terbuka (jangan diasumsikan)
- **Ongkir/kurir**: perusahaan menolak Biteship berbayar. Pilihan: Biteship Starter (Rp0 sampai 100 kiriman/bulan), tabel ongkir manual per provinsi + admin mengetik resi, atau API langsung J&T/JNE. Buat modul ongkir sebagai interface/driver yang bisa diganti; mulai dengan **tabel ongkir manual**.
- **Xendit**: selama pengembangan memakai akun perusahaan developer dalam mode test; saat rilis akun atas nama toko. Kunci hanya di `.env`.
- **Midtrans** (gateway yang dipilih klien, Desember 2026): Snap mode redirect (`App\Services\Midtrans`), notifikasi di `/webhooks/midtrans` dengan signature SHA512. `App\Support\PaymentGateway` memilih Midtrans bila `MIDTRANS_SERVER_KEY` terisi, lalu Xendit, lalu konfirmasi manual. Sandbox selama uji (`MIDTRANS_IS_PRODUCTION=false`). Halaman Syarat & Ketentuan, Kebijakan Pengembalian, dan Kontak (syarat review Midtrans) membaca email, alamat, jam, dan lama refund dari Pengaturan toko → Kontak & kebijakan toko; kosong tampil `[placeholder]`.
- **QRIS lewat NotivGo** (uji coba Desember 2026, `App\Services\NotivGo`): QRIS dinamis dari QRIS statis toko, uang langsung ke pemilik QRIS; HP Android toko meneruskan notifikasi uang masuk ke `/webhooks/notivgo` (HMAC `timestamp.nonce.body`, batas jam 300 detik, `event_id` unik di `notivgo_events`). Pencocokan per nominal unik (total dikurangi kode unik 1–499, ditanggung toko); nominal kembar → catatan "Perlu dicek", tidak ditebak. `NOTIVGO_TEST_EMAILS` terisi = QRIS hanya untuk akun itu. Admin: Penjualan → Pembayaran QRIS masuk. Ganti ke DANA klien cukup lewat `.env` (`NOTIVGO_QRIS_ID`, kunci) dan portal NotivGo, tanpa ubah kode.
- COD, gratis ongkir, jam kirim/operasional, kurir pengganti SPX Hemat, sinkron stok dengan Shopee (arah sinkron belum diputuskan). Lihat "Pertanyaan terbuka" di PRD.
- **Shopee Open Platform**: akun developer atas nama perusahaan developer (PT) dengan Gmail perusahaan, jenis akun Third-party Partner Platform; toko klien terhubung lewat otorisasi pemilik toko. Kunci hanya di `.env`.

## Desain
- Palet (token Tailwind): `cream` #FFF4F3 (latar), `petal` #FCE4E6 (latar hero dan header), `blush` #F9B6BA (footer, chip terpilih), `dusty-pink` #DE9DA9 (garis kartu/filter), `ink` #3B2A25 (teks, judul, harga, tombol utama), `ink-soft` #5A4842 (teks sekunder), `white` (kartu, panel). **Jangan pakai** cocoa #551902 atau rose #DF7783 (pemilik menilai terlalu merah).
- Logo: gambar satu baris dari desain Canva toko (font TAN Songbird) di `public/images/logo/`; font itu tidak dipasang sebagai web font (lisensi Canva). Ikon tab dari huruf A logo (`public/favicon.ico`). Font Google: Fraunces versi lembut tebal 800 (judul & nama produk; tegak, klien tidak mau huruf miring, jadi Shrikhand diganti), League Spartan (teks, harga, tombol). Jangan pakai teks italic.
- Mobile-first, target sentuh minimal 44 px, kontras teks minimal 4.5:1. Ikuti tata letak kanvas, kecuali hero Beranda (keputusan klien): video botol parfum pink di kanan, teks di kiri + strip Terlaris, lingkaran Koleksi, grid produk dengan filter, halaman produk dengan chip aroma (foto kecil), pilihan ukuran, notes, bar progres hadiah, tab Deskripsi/Pengiriman/Garansi.
- Rating bintang tidak ditampilkan sampai ada ulasan nyata.
- Kartu produk (katalog, Terlaris, produk terkait) tidak menampilkan harga (keputusan klien); urutan dan filter harga tetap jalan, harga tampil di halaman produk. Kartu produk dan merek membesar saat hover (motion-safe).
- Tombol "Tanya Angelia" (logo A, pojok kanan bawah, `components/chat-widget`): chat langsung ke WhatsApp atau form Nama/Gender/Aroma/Acara (aroma dan acara boleh ditulis sendiri) yang disusun jadi pesan WhatsApp di browser; isian tidak dikirim ke server.
- Semua tautan wa.me dibuka lewat aplikasi WhatsApp dulu (`whatsapp://`, `resources/js/app.js`), wa.me hanya cadangan bila aplikasi tidak ada.
- Merek di navbar dan filter Merek katalog memakai `components/brand-picker` (contoh SOCO: tab Nama/Asal, cari, indeks A-Z); data dari `App\Support\BrandMenu` (cache 10 menit).
- Flash sale tanggal kembar (permintaan klien): admin Promo → Flash sale (jadwal + SKU + harga flash), seksi di Beranda (`components/flash-sale`, hitung mundur sebelum mulai bila `show_teaser`). Harga flash berlaku di halaman produk, keranjang, checkout, dan pesanan lewat `ProductVariant::currentPrice()` / `App\Support\FlashPrice`; selewat jadwal kembali normal. Seksi ini menampilkan harga (pengecualian dari kartu tanpa harga). Contoh: `php artisan toko:contoh-flash-sale`.
- Pop-up promo di tepi kiri (`components/promo-tab`), isi diatur di Pengaturan toko → Pop-up promo. Isi awal "Voucher spesial segera hadir" karena checkout belum punya voucher; jangan tulis promo yang belum berlaku.
- Halaman Merek (`/merek`): semua merek A-Z tanpa kelompok asal (keputusan klien), dengan filter huruf awal (`?huruf=K`). Logo resmi di `public/images/merek/<slug>.webp` (diambil dari situs resmi merek atau direktori brand Female Daily); unggahan admin di Merek → Logo menggantikannya; merek tanpa logo tampil sebagai nama saja.

## Salinan Central Pesona (VPS)
- Kode yang sama juga jalan sebagai toko **Central Pesona Mandiri** di https://centralpesonamandiri.duckdns.org (VPS bersama 103.103.23.46, folder `~/central-pesona`: Docker app + MariaDB, port 172.18.0.1:8095, blok Caddy di `/opt/n8n/Caddyfile`, cron `schedule:run` tiap menit).
- Nama toko dari `.env`: `STORE_NAME`, `STORE_SHORT_NAME`, `SHOPEE_URL` (`App\Support\Brand`). Default "Angelia Perfume". Logo gambar, banner Canva, ikon huruf A, dan klaim khusus Angelia (reseller MYKONOS, data Shopee) hanya tampil bila `Brand::isAngelia()`. Teks baru yang menyebut nama toko wajib lewat `Brand::name()`, jangan tulis "Angelia Perfume" langsung.
- VPS tidak ikut deploy otomatis: update manual (kode dari `git archive` + `public/build` dari laptop, lalu composer/migrate/optimize di container). Katalog disalin dari hosting tanpa akun, alamat, dan pesanan pembeli.

## Konvensi & batasan
- Rahasia (Xendit, Google, kurir, SMTP) hanya di `.env`; jangan di-commit.
- Data Shopee hanya dari ekspor Seller Centre atau Shopee Open Platform resmi. Jangan scraping atau mengakali anti-bot Shopee.
- Ekspor pesanan Shopee (`Order.all.*.xlsx` di Downloads) berisi nama, alamat, HP pembeli: jangan disalin ke repo atau seeder.
- Foto produk diubah ke WebP (800 px dan 1600 px) saat impor, disimpan di storage, tidak di-commit.
- Komentar kode boleh Bahasa Indonesia.
- Cek sebelum selesai: `php artisan test` dan `npm run build`.
