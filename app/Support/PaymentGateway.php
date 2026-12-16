<?php

namespace App\Support;

use App\Services\Midtrans;
use App\Services\Xendit;

/** Gateway pembayaran yang aktif: Midtrans bila kuncinya terpasang, lalu Xendit, atau null (konfirmasi manual) */
final class PaymentGateway
{
    public const MIDTRANS = 'midtrans';

    public const XENDIT = 'xendit';

    public static function active(): ?string
    {
        return match (true) {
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
            self::MIDTRANS => 'Midtrans',
            self::XENDIT => 'Xendit',
            default => 'penyedia pembayaran',
        };
    }
}
