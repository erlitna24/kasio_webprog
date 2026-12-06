<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MINIMAL: hanya relasi dari dokumen 10.5 supaya Transaksi bisa jalan.
 * Orang 3 melengkapi: $fillable, casts, scopeWithPaidAmount, scopeOpen, scopeOverdue,
 * paidAmount(), remainingAmount(), statusOn() (dokumen 11.3).
 */
class Invoice extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }
}
