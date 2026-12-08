<?php

namespace App\Support;

/**
 * Identitas toko dari config/toko.php (STORE_NAME di .env). Satu kode dipakai beberapa toko:
 * angeliaperfume.com memakai default "Angelia Perfume", salinan lain mengisi namanya sendiri.
 */
final class Brand
{
    public const ANGELIA = 'Angelia Perfume';

    public static function name(): string
    {
        return (string) config('toko.brand', self::ANGELIA);
    }

    /** Untuk "Tanya Angelia" dan sapaan singkat */
    public static function shortName(): string
    {
        return (string) config('toko.brand_short', 'Angelia');
    }

    /**
     * Logo gambar (desain Canva), banner, dan ikon huruf A hanya milik Angelia Perfume;
     * toko lain menampilkan nama sebagai teks.
     */
    public static function isAngelia(): bool
    {
        return self::name() === self::ANGELIA;
    }

    /** Baris kecil di bawah nama toko berupa teks, mis. "Perfume"; null bila tidak diisi */
    public static function tagline(): ?string
    {
        return filled(config('toko.brand_tagline')) ? (string) config('toko.brand_tagline') : null;
    }

    /** Huruf ikon chat: "PT Central Pesona Mandiri" menjadi "C" (awalan badan usaha dilewati) */
    public static function initial(): string
    {
        $name = preg_replace('/^(PT|CV|UD)\.?\s+/i', '', trim(self::name()));

        return mb_strtoupper(mb_substr($name, 0, 1));
    }

    public static function shopeeUrl(): ?string
    {
        return filled(config('toko.shopee_url')) ? (string) config('toko.shopee_url') : null;
    }
}
