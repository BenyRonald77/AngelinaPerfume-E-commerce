<?php

return [

    /*
    | Folder hasil ekspor Shopee (foto, info.txt, harga-stok-semua.csv).
    | Path relatif dibaca dari root proyek. Folder ini tidak di-commit.
    */
    'shopee_media_path' => env('SHOPEE_MEDIA_PATH', 'shopee-media'),

    // Folder merek.php, koreksi-shopee.php, dan notes-aroma.php untuk impor
    'import_data_path' => database_path('data'),

    // Nomor WhatsApp admin format internasional tanpa +, mis. 6281234567890
    'whatsapp_number' => env('WHATSAPP_NUMBER'),

    // Nama toko. Satu kode dipakai beberapa toko: hosting angeliaperfume.com memakai default,
    // salinan lain (mis. Central Pesona di VPS) mengisi STORE_NAME di .env-nya sendiri.
    'brand' => env('STORE_NAME', 'Angelia Perfume'),
    // Nama pendek untuk tombol "Tanya ..." dan sapaan
    'brand_short' => env('STORE_SHORT_NAME', 'Angelia'),
    // Baris kecil di bawah nama toko berupa teks (mis. "Perfume"); tidak dipakai logo gambar Angelia
    'brand_tagline' => env('STORE_TAGLINE'),

    // Kosongkan SHOPEE_URL di .env toko yang tidak punya toko Shopee, tautannya disembunyikan
    'shopee_url' => env('SHOPEE_URL', 'https://shopee.co.id/angeliaperfume'),

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin Angelia'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
