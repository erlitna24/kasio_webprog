<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika Tagihan (dokumen 11.2–11.4). Dasar dari backend modul Tagihan Orang 3,
 * disesuaikan dengan model di repo ini (user_id/invoice_id diisi lewat relasi, bukan fillable).
 *
 * INV-1: satu pembayaran = tepat satu transaksi uang masuk kategori invoice_payment.
 */
class InvoiceService
{
    /** Hari ke depan yang masih dianggap "segera jatuh tempo" (banner kuning). */
    private const SOON_DAYS = 7;

    /**
     * Tagihan baru + uang muka opsional + transaksinya, atomic.
     * wasRecentlyCreated = false berarti kirim ulang dengan key yang sama.
     */
    public function createWithInitialPayment(User $user, array $data): Invoice
    {
        try {
            return DB::transaction(function () use ($user, $data) {
                $existing = Invoice::where('submission_key', $data['submission_key'])->first();

                if ($existing) {
                    return $this->matchExistingInvoice($user, $existing, $data);
                }

                $total = (int) $data['total_amount'];
                $downPayment = (int) ($data['initial_payment_amount'] ?? 0);

                if ($downPayment > $total) {
                    throw ValidationException::withMessages([
                        'initial_payment_amount' => __('Jumlah melebihi sisa tagihan :amount.', ['amount' => Format::rupiah($total)]),
                    ])->errorBag('invoice');
                }

                $invoice = $user->invoices()->create([
                    'submission_key' => $data['submission_key'],
                    'invoice_number' => 'INV-' . Str::ulid(),
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'] ?? null,
                    'total_amount' => $total,
                    'description' => $data['description'] ?? null,
                ]);

                if ($downPayment > 0) {
                    $this->writePayment(
                        $user,
                        $invoice,
                        $data['initial_payment_key'],
                        $downPayment,
                        $data['initial_payment_date'],
                        __('invoices.down_payment_note'),
                    );
                }

                $this->touch($user);

                return $invoice;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua request serentak dengan key sama: ambil yang sudah tersimpan.
            $existing = Invoice::where('submission_key', $data['submission_key'])->first();

            if (! $existing) {
                throw $e;
            }

            return $this->matchExistingInvoice($user, $existing, $data);
        }
    }

    /** Hapus tagihan. false = ditolak karena masih ada pembayaran. */
    public function delete(User $user, Invoice $invoice): bool
    {
        return DB::transaction(function () use ($user, $invoice) {
            $locked = $this->lockInvoice($user, $invoice);

            if ($locked->payments()->exists()) {
                return false;
            }

            $locked->delete();
            $this->touch($user);

            return true;
        });
    }

    /**
     * Catat pembayaran + transaksi uang masuk cermin, atomic.
     * wasRecentlyCreated = false berarti kirim ulang dengan key yang sama.
     */
    public function recordPayment(User $user, Invoice $invoice, array $data): InvoicePayment
    {
        return DB::transaction(function () use ($user, $invoice, $data) {
            // Query pertama dalam transaction: kunci tagihan milik pengguna.
            $locked = $this->lockInvoice($user, $invoice);

            $existing = InvoicePayment::where('submission_key', $data['submission_key'])->first();

            if ($existing) {
                $same = (int) $existing->invoice_id === (int) $locked->id
                    && (int) $existing->amount === (int) $data['amount']
                    && $existing->payment_date->toDateString() === $data['payment_date'];

                if (! $same) {
                    throw ValidationException::withMessages([
                        'submission_key' => __('Buka form baru lalu coba lagi.'),
                    ])->errorBag('payment');
                }

                return $existing;
            }

            return $this->writePayment(
                $user,
                $locked,
                $data['submission_key'],
                (int) $data['amount'],
                $data['payment_date'],
                $data['note'] ?? null,
            );
        });
    }

    /** Hapus pembayaran: transaksi cerminnya dulu, lalu pembayarannya, atomic. */
    public function deletePayment(User $user, Invoice $invoice, InvoicePayment $payment): void
    {
        DB::transaction(function () use ($user, $invoice, $payment) {
            $locked = $this->lockInvoice($user, $invoice);

            $current = $locked->payments()->whereKey($payment->getKey())->firstOrFail();

            $current->transaction()->delete();
            $current->delete();

            $this->touch($user);
        });
    }

    /**
     * Data halaman Tagihan: daftar sesuai tab, ringkasan, jumlah tab, lunas bulan ini.
     * Ringkasan dan jumlah tab tidak dipengaruhi tab yang dipilih (dokumen 6.7).
     */
    public function pageLists(User $user, string $status, string $today): array
    {
        $rows = $user->invoices()
            ->withPaidAmount()
            ->withMax('payments', 'payment_date')
            ->get()
            ->map(fn (Invoice $invoice) => $this->row($invoice, $today));

        $open = $rows->where('status', '!=', 'paid');
        $overdue = $open->where('status', 'overdue');
        $notDue = $open->where('status', '!=', 'overdue');
        $paid = $rows->where('status', 'paid');

        $month = substr($today, 0, 7);
        $paidThisMonth = $paid
            ->filter(fn (array $r) => $r['last_payment_date'] !== null && substr($r['last_payment_date'], 0, 7) === $month)
            ->sortByDesc(fn (array $r) => $r['last_payment_date'] . '|' . str_pad((string) $r['id'], 12, '0', STR_PAD_LEFT))
            ->values();

        $sum = fn ($items, string $key) => $items->sum(fn (array $r) => (int) $r[$key]) . '.00';

        // Belum lunas: telat paling lama, lalu jatuh tempo terdekat, lalu tanpa jatuh tempo (dokumen 11.5).
        $byDue = fn ($items) => $items
            ->sortBy(fn (array $r) => ($r['due_date'] ?? '9999-12-31') . '|' . str_pad((string) $r['id'], 12, '0', STR_PAD_LEFT))
            ->values();

        $invoices = match ($status) {
            'overdue' => $byDue($overdue),
            'paid' => $paid
                ->sortByDesc(fn (array $r) => ($r['last_payment_date'] ?? '') . '|' . str_pad((string) $r['id'], 12, '0', STR_PAD_LEFT))
                ->values(),
            default => $byDue($open),
        };

        return [
            'invoices' => $invoices->all(),
            'paid_this_month' => $paidThisMonth->all(),
            'tab_counts' => [
                'open' => $open->count(),
                'overdue' => $overdue->count(),
                'paid' => $paid->count(),
            ],
            'summary' => [
                'outstanding_total' => $sum($open, 'remaining_amount'),
                'overdue_total' => $sum($overdue, 'remaining_amount'),
                'not_due_total' => $sum($notDue, 'remaining_amount'),
                'paid_this_month_total' => $sum($paidThisMonth, 'total_amount'),
                'overdue_count' => $overdue->count(),
                'not_due_count' => $notDue->count(),
                'paid_this_month_count' => $paidThisMonth->count(),
            ],
        ];
    }

    /** selected_invoice: baris tagihan + riwayat pembayaran (urut tanggal). */
    public function detail(User $user, Invoice $invoice, string $today): array
    {
        $fresh = $user->invoices()
            ->withPaidAmount()
            ->withMax('payments', 'payment_date')
            ->whereKey($invoice->getKey())
            ->firstOrFail();

        return [
            'invoice' => $this->row($fresh, $today),
            'payments' => $fresh->payments()->orderBy('payment_date')->orderBy('id')->get()
                ->map(fn (InvoicePayment $p) => [
                    'id' => $p->id,
                    'amount' => $p->amount,
                    'payment_date' => $p->payment_date->toDateString(),
                    'note' => $p->note,
                ])->all(),
        ];
    }

    /** invoice_row (dokumen 11.4) + kunci tampilan untuk banner/badge. */
    private function row(Invoice $invoice, string $today): array
    {
        $status = $invoice->statusOn($today);
        $total = (int) $invoice->total_amount;
        $paid = (int) $invoice->paidAmount();
        $dueDate = $invoice->due_date?->toDateString();
        $daysUntil = $dueDate === null ? null
            : (int) Carbon::parse($today)->startOfDay()->diffInDays(Carbon::parse($dueDate)->startOfDay(), false);

        $dueState = match (true) {
            $status === 'paid' => 'paid',
            $status === 'overdue' => 'overdue',
            $dueDate === null => 'no_due',
            $daysUntil === 0 => 'today',
            $daysUntil <= self::SOON_DAYS => 'soon',
            default => 'later',
        };

        $lastPayment = $invoice->getAttribute('payments_max_payment_date');

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer_name' => $invoice->customer_name,
            'customer_phone' => $invoice->customer_phone,
            'description' => $invoice->description,
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'due_date' => $dueDate,
            'total_amount' => $invoice->total_amount,
            'paid_amount' => $invoice->paidAmount(),
            'remaining_amount' => $invoice->remainingAmount(),
            'status' => $status,
            'days_overdue' => $invoice->daysOverdue($today),
            'days_until_due' => $daysUntil,
            'due_state' => $dueState,
            'paid_percent' => $total > 0 ? min(100, (int) round($paid * 100 / $total)) : 0,
            'last_payment_date' => $lastPayment ? substr((string) $lastPayment, 0, 10) : null,
        ];
    }

    /** Kunci tagihan milik pengguna; harus query pertama dalam transaction. */
    private function lockInvoice(User $user, Invoice $invoice): Invoice
    {
        return Invoice::query()
            ->where('user_id', $user->id)
            ->whereKey($invoice->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /** Tulis pembayaran + transaksi cermin. Dipanggil di dalam transaction dengan tagihan terkunci. */
    private function writePayment(User $user, Invoice $invoice, string $key, int $amount, string $date, ?string $note): InvoicePayment
    {
        // Sisa dihitung ulang dari database setelah lock, bukan dari form.
        $paid = (int) $invoice->payments()->lockForUpdate()->sum('amount');
        $remaining = (int) $invoice->total_amount - $paid;

        if ($amount < 1 || $amount > $remaining) {
            throw ValidationException::withMessages([
                'amount' => __('Jumlah melebihi sisa tagihan :amount.', ['amount' => Format::rupiah(max(0, $remaining))]),
            ])->errorBag('payment');
        }

        $payment = $invoice->payments()->create([
            'submission_key' => $key,
            'amount' => $amount,
            'payment_date' => $date,
            'note' => $note,
        ]);

        // invoice_payment_id diisi relasi; user_id tidak fillable, jadi forceCreate.
        $payment->transaction()->forceCreate([
            'user_id' => $user->id,
            'category_id' => Category::where('code', 'invoice_payment')->value('id'),
            'submission_key' => null,
            'type' => 'in',
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => null,
        ]);

        $this->touch($user);

        return $payment;
    }

    private function matchExistingInvoice(User $user, Invoice $existing, array $data): Invoice
    {
        $same = (int) $existing->user_id === (int) $user->id
            && $existing->customer_name === $data['customer_name']
            && $existing->invoice_date->toDateString() === $data['invoice_date']
            && (int) $existing->total_amount === (int) $data['total_amount'];

        if (! $same) {
            throw ValidationException::withMessages([
                'submission_key' => __('Buka form baru lalu coba lagi.'),
            ])->errorBag('invoice');
        }

        return $existing;
    }

    private function touch(User $user): void
    {
        $user->businessProfile?->touchFinancialData();
    }
}
