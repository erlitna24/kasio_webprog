<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Pembayaran tagihan (DP / cicilan / pelunasan). Selalu dibuat lewat InvoiceService. */
class InvoicePayment extends Model
{
    protected $fillable = ['submission_key', 'amount', 'payment_date', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** Transaksi uang masuk cermin pembayaran ini (INV-1). */
    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }
}
