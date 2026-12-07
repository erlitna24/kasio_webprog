<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tagihan. Method di bawah adalah kontrak dokumen 11.3: Beranda, Tagihan, dan peringatan
 * WAJIB memakainya; jangan menulis rumus sisa/telat di tempat lain.
 * (Modul Tagihan / Orang 3 boleh menambah, tapi jangan mengubah arti method ini.)
 */
class Invoice extends Model
{
    protected $fillable = [
        'submission_key',
        'invoice_number',
        'customer_name',
        'customer_phone',
        'invoice_date',
        'due_date',
        'total_amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    /** Tambah kolom paid_amount (total pembayaran) lewat satu subquery, tanpa query per baris. */
    public function scopeWithPaidAmount(Builder $query): Builder
    {
        return $query->withSum('payments as paid_amount', 'amount');
    }

    /** Masih bersisa (sisa > 0), termasuk yang telat. */
    public function scopeOpen(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->whereRaw(
            "{$table}.total_amount > (select coalesce(sum(ip.amount), 0) from invoice_payments ip where ip.invoice_id = {$table}.id)"
        );
    }

    /** Bersisa dan jatuh temponya sudah lewat. Tepat di tanggal jatuh tempo BELUM telat (4.5). */
    public function scopeOverdue(Builder $query, string $today): Builder
    {
        return $query->open()
            ->whereNotNull('due_date')
            ->where('due_date', '<', $today);
    }

    /** Total pembayaran, string desimal "500000.00". */
    public function paidAmount(): string
    {
        $paid = array_key_exists('paid_amount', $this->attributes)
            ? $this->attributes['paid_amount']
            : $this->payments()->sum('amount');

        return self::decimal(self::rupiahInt($paid));
    }

    /** Sisa tagihan = nilai tagihan − total pembayaran, string desimal. Tidak pernah negatif. */
    public function remainingAmount(): string
    {
        $remaining = self::rupiahInt($this->total_amount) - self::rupiahInt($this->paidAmount());

        return self::decimal(max(0, $remaining));
    }

    /** unpaid | overdue | paid, untuk tanggal "hari ini" yang diberikan (YYYY-MM-DD). */
    public function statusOn(string $today): string
    {
        if (self::rupiahInt($this->remainingAmount()) === 0) {
            return 'paid';
        }

        if ($this->due_date !== null && $this->due_date->toDateString() < $today) {
            return 'overdue';
        }

        return 'unpaid';
    }

    /** Jumlah hari telat (0 bila belum telat). */
    public function daysOverdue(string $today): int
    {
        if ($this->statusOn($today) !== 'overdue') {
            return 0;
        }

        return (int) $this->due_date->copy()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($today)->startOfDay());
    }

    private static function rupiahInt(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) explode('.', (string) $value)[0];
    }

    private static function decimal(int $value): string
    {
        return $value . '.00';
    }
}
