<?php

namespace App\Support;

use App\Models\User;
use App\Services\Midtrans;
use App\Services\NotivGo;
use App\Services\Xendit;

/**
 * Gateway pembayaran: QRIS NotivGo (bila aktif untuk pembeli ini), lalu Midtrans, lalu Xendit,
 * atau null (konfirmasi manual lewat admin).
 */
final class PaymentGateway
{
    public const NOTIVGO = 'notivgo';

    public const MIDTRANS = 'midtrans';

    public const XENDIT = 'xendit';

    /** Gateway untuk pembeli tertentu; QRIS NotivGo bisa dibatasi ke akun uji */
    public static function for(?User $user): ?string
    {
        return NotivGo::availableFor($user) ? self::NOTIVGO : self::active();
    }

    /** Gateway umum untuk semua pembeli (tanpa QRIS NotivGo yang masih masa uji) */
    public static function active(): ?string
    {
        return match (true) {
            NotivGo::availableFor(null) => self::NOTIVGO,
            Midtrans::enabled() => self::MIDTRANS,
            Xendit::enabled() => self::XENDIT,
            default => null,
        };
    }

    public static function enabled(): bool
    {
        return self::active() !== null;
    }

    public static function label(?string $gateway = null): string
    {
        return match ($gateway ?? self::active()) {
            self::NOTIVGO => 'QRIS',
            self::MIDTRANS => 'Midtrans',
            self::XENDIT => 'Xendit',
            default => 'penyedia pembayaran',
        };
    }
}
