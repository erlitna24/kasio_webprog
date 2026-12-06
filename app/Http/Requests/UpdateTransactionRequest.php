<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/** Ubah transaksi: sama dengan tambah, tanpa submission_key. */
class UpdateTransactionRequest extends StoreTransactionRequest
{
    public function authorize(): bool
    {
        // Milik orang lain -> 404, sebelum validasi apa pun.
        Gate::authorize('update', $this->route('transaction'));

        return true;
    }

    protected function extraRules(): array
    {
        return [];
    }

    /** Gagal validasi: kembali ke URL ubah supaya modal terbuka lagi (dokumen 11.7). */
    protected function getRedirectUrl(): string
    {
        return route('transactions.edit', [
            'transaction' => $this->route('transaction'),
        ] + Arr::only($this->query(), ['month', 'type']));
    }
}
