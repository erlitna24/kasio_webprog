<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    /**
     * invoice_payment_id sengaja TIDAK fillable: tidak boleh diisi dari form transaksi manual.
     * Transaksi cermin pembayaran dibuat lewat relasi $payment->transaction()->create([...]).
     */
    protected $fillable = [
        'category_id',
        'submission_key',
        'type',
        'amount',
        'transaction_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function invoicePayment(): BelongsTo
    {
        return $this->belongsTo(InvoicePayment::class);
    }

    /** Transaksi cermin pembayaran tagihan (tidak boleh diubah/dihapus dari menu Transaksi). */
    public function isLinkedToInvoice(): bool
    {
        return $this->invoice_payment_id !== null;
    }
}
