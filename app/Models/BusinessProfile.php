<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfile extends Model
{
    protected $fillable = ['business_name', 'opening_balance', 'opening_balance_date'];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opening_balance_date' => 'date',
            'financial_data_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Satu-satunya cara memperbarui waktu "Terakhir diperbarui" (dokumen 4.9).
     * Panggil setiap kali transaksi, tagihan, atau pembayaran ditambah/diubah/dihapus.
     */
    public function touchFinancialData(): void
    {
        $this->forceFill(['financial_data_updated_at' => now()])->save();
    }

    /** True bila sudah ada transaksi atau tagihan: tanggal mulai catat terkunci. */
    public function hasFinancialRecords(): bool
    {
        return $this->user->transactions()->exists() || $this->user->invoices()->exists();
    }
}
