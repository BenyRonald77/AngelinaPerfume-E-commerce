<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Notifikasi dari HP toko (NotivGo) dan hasil pencocokannya: lunas, perlu dicek, tidak cocok, dst. */
class NotivGoEvent extends Model
{
    protected $table = 'notivgo_events';

    protected $fillable = ['event_id', 'amount', 'app_name', 'direction', 'captured_at', 'order_id', 'result'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
