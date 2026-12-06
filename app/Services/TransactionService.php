<?php

namespace App\Services;

use App\Exceptions\TransactionLinkedException;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi MANUAL saja. Transaksi cermin pembayaran dibuat oleh InvoiceService (Orang 3),
 * TransactionService tidak pernah membuatnya (dokumen 11.3).
 */
class TransactionService
{
    /**
     * Membuat transaksi manual secara idempoten.
     *
     * @param  array{submission_key:string,type:string,amount:string,transaction_date:string,category_id:int|string,description?:?string}  $data
     * @return array{0: Transaction, 1: bool}  [transaksi, apakah baru dibuat]. false = kirim ulang (sudah tersimpan).
     */
    public function createManual(User $user, array $data): array
    {
        $this->assertCategory($data);

        try {
            return DB::transaction(function () use ($user, $data) {
                $transaction = $user->transactions()->create(
                    $this->attributes($data) + ['submission_key' => $data['submission_key']]
                );

                $user->businessProfile->touchFinancialData();

                return [$transaction, true];
            });
        } catch (UniqueConstraintViolationException) {
            // Klik ganda / kirim ulang dengan key yang sama.
            return [$this->existingOrFail($user, $data), false];
        }
    }

    /** Mengubah transaksi manual. Menolak transaksi terhubung pembayaran. */
    public function updateManual(User $user, Transaction $transaction, array $data): Transaction
    {
        $this->assertCategory($data);

        return DB::transaction(function () use ($user, $transaction, $data) {
            $locked = Transaction::query()
                ->where('user_id', $user->id)
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertManual($locked);

            $locked->update($this->attributes($data));
            $user->businessProfile->touchFinancialData();

            return $locked;
        });
    }

    /** Menghapus transaksi manual. Menolak transaksi terhubung pembayaran. */
    public function deleteManual(User $user, Transaction $transaction): void
    {
        DB::transaction(function () use ($user, $transaction) {
            $locked = Transaction::query()
                ->where('user_id', $user->id)
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertManual($locked);

            $locked->delete();
            $user->businessProfile->touchFinancialData();
        });
    }

    private function attributes(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null,
        ];
    }

    private function assertManual(Transaction $transaction): void
    {
        if ($transaction->isLinkedToInvoice() || $transaction->category?->code === 'invoice_payment') {
            throw new TransactionLinkedException();
        }
    }

    /** Pertahanan kedua setelah FormRequest: jenis kategori cocok dan bukan invoice_payment. */
    private function assertCategory(array $data): void
    {
        $valid = Category::query()
            ->whereKey($data['category_id'])
            ->where('type', $data['type'])
            ->where('code', '!=', 'invoice_payment')
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'category_id' => __('Pilih kategori yang sesuai dengan jenis transaksi.'),
            ])->errorBag('transaction');
        }
    }

    /**
     * Key sudah ada: isi sama = kirim ulang (aman, kembalikan yang lama);
     * isi berbeda atau milik orang lain = form kedaluwarsa.
     */
    private function existingOrFail(User $user, array $data): Transaction
    {
        $existing = Transaction::query()
            ->where('user_id', $user->id)
            ->where('submission_key', $data['submission_key'])
            ->first();

        $same = $existing
            && $existing->type === $data['type']
            && (int) $existing->category_id === (int) $data['category_id']
            && (int) explode('.', (string) $existing->amount)[0] === (int) $data['amount']
            && $existing->transaction_date->toDateString() === $data['transaction_date']
            && (string) $existing->description === (string) ($data['description'] ?? '');

        if (! $same) {
            throw ValidationException::withMessages([
                'submission_key' => __('Buka form baru lalu coba lagi.'),
            ])->errorBag('transaction');
        }

        return $existing;
    }
}
