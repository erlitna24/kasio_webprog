<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data contoh demo (dokumen bagian 13). Semua fiktif. "Hari ini" = Minggu, 29 November 2026.
 * Login demo: demo@kasumkm.test / password
 *
 * Transaksi manual dibuat lewat TransactionService. Tagihan dibuat lewat InvoiceService (Orang 3)
 * bila sudah ada; bila belum, tagihan + pembayaran + transaksi cermin ditulis langsung
 * (sementara, hanya untuk data demo) supaya Beranda bisa dilihat sebelum modul Tagihan selesai.
 * Seeder ini hanya jalan sekali; bila akun demo sudah ada, dilewati.
 */
class DemoDataSeeder extends Seeder
{
    public const EMAIL = 'demo@kasumkm.test';

    public function run(TransactionService $transactions): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            $this->command?->warn('Akun demo sudah ada; DemoDataSeeder dilewati.');

            return;
        }

        // Kunci waktu ke 29 Nov 2026 16.30 WIB agar angka 13.1 muncul dan "Terakhir diperbarui" sesuai Figma.
        $previous = Carbon::getTestNow();
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 16, 30, 0, 'Asia/Jakarta'));

        try {
            $user = $this->createAccount();
            $this->seedTransactions($user, $transactions);
            $this->seedInvoices($user);
        } finally {
            Carbon::setTestNow($previous);
        }
    }

    private function createAccount(): User
    {
        $user = User::create([
            'name' => 'Bu Sari',
            'email' => self::EMAIL,
            'password' => Hash::make('password'),
        ]);

        $user->businessProfile()->forceCreate([
            'business_name' => 'Toko Bu Sari',
            'opening_balance' => 2000000,
            'opening_balance_date' => '2026-10-01',
        ]);

        $user->alertSetting()->forceCreate([
            'expense_increase_threshold' => 20,
            'critical_days' => 14,
            'safe_days' => 30,
        ]);

        return $user->fresh();
    }

    private function seedTransactions(User $user, TransactionService $service): void
    {
        $categories = Category::pluck('id', 'code');

        // [tanggal, kode kategori, jenis, jumlah, keterangan]  (13.3 November, 13.4 Oktober)
        $rows = [
            // Oktober (pembanding)
            ['2026-10-01', 'rent', 'out', 1000000, 'Sewa bulanan'],
            ['2026-10-03', 'raw_materials', 'out', 500000, 'Beli bahan'],
            ['2026-10-06', 'salaries', 'out', 450000, 'Gaji mingguan'],
            ['2026-10-07', 'sales', 'in', 1704000, 'Penjualan'],
            ['2026-10-10', 'raw_materials', 'out', 500000, 'Beli bahan'],
            ['2026-10-12', 'utilities', 'out', 416000, 'Listrik & air'],
            ['2026-10-13', 'salaries', 'out', 450000, 'Gaji mingguan'],
            ['2026-10-14', 'sales', 'in', 1704000, 'Penjualan'],
            ['2026-10-17', 'raw_materials', 'out', 500000, 'Beli bahan'],
            ['2026-10-20', 'salaries', 'out', 450000, 'Gaji mingguan'],
            ['2026-10-21', 'sales', 'in', 1704000, 'Penjualan'],
            ['2026-10-22', 'other_expenses', 'out', 350000, 'Perlengkapan'],
            ['2026-10-24', 'raw_materials', 'out', 500000, 'Beli bahan'],
            ['2026-10-27', 'salaries', 'out', 450000, 'Gaji mingguan'],
            ['2026-10-28', 'sales', 'in', 1704000, 'Penjualan'],
            // November
            ['2026-11-01', 'rent', 'out', 1000000, 'Sewa bulanan'],
            ['2026-11-02', 'sales', 'in', 700000, 'Penjualan harian'],
            ['2026-11-03', 'salaries', 'out', 450000, 'Gaji minggu ke-1'],
            ['2026-11-04', 'other_expenses', 'out', 50000, 'Perlengkapan'],
            ['2026-11-06', 'sales', 'in', 750000, 'Penjualan harian'],
            ['2026-11-10', 'salaries', 'out', 450000, 'Gaji minggu ke-2'],
            ['2026-11-11', 'raw_materials', 'out', 850000, 'Beli bahan'],
            ['2026-11-12', 'utilities', 'out', 300000, 'Listrik & air'],
            ['2026-11-14', 'sales', 'in', 900000, 'Penjualan harian'],
            ['2026-11-17', 'salaries', 'out', 450000, 'Gaji minggu ke-3'],
            ['2026-11-18', 'raw_materials', 'out', 750000, 'Beli bahan'],
            ['2026-11-19', 'other_expenses', 'out', 150000, 'Kemasan'],
            ['2026-11-21', 'sales', 'in', 300000, 'Penjualan harian'],
            ['2026-11-23', 'raw_materials', 'out', 580000, 'Beli bahan'],
            ['2026-11-23', 'sales', 'in', 120000, 'Penjualan harian'],
            ['2026-11-24', 'other_expenses', 'out', 100000, 'Perlengkapan'],
            ['2026-11-27', 'sales', 'in', 580000, 'Penjualan harian'],
            ['2026-11-27', 'salaries', 'out', 450000, 'Gaji minggu ke-4'],
            ['2026-11-28', 'utilities', 'out', 150000, 'Token listrik'],
            ['2026-11-29', 'sales', 'in', 650000, 'Penjualan harian'],
            ['2026-11-29', 'raw_materials', 'out', 320000, 'Beli sayur & ayam'],
        ];

        foreach ($rows as [$date, $code, $type, $amount, $description]) {
            $service->createManual($user, [
                'submission_key' => (string) Str::uuid(),
                'type' => $type,
                'amount' => $amount,
                'transaction_date' => $date,
                'category_id' => $categories[$code],
                'description' => $description,
            ]);
        }
    }

    private function seedInvoices(User $user): void
    {
        $service = class_exists(InvoiceService::class) ? app(InvoiceService::class) : null;

        // 13.2. 'dp' = uang muka saat tagihan dibuat; 'payments' = pembayaran sesudahnya.
        $data = [
            ['Bu Rina', '0812 3456 7801', '2026-11-10', '2026-11-24', 1500000, 'Katering arisan · 40 porsi',
                ['dp' => [750000, '2026-11-10'], 'payments' => []]],
            ['Toko Maju', '0813 5555 0102', '2026-11-20', '2026-11-27', 900000, 'Kue kering · bayar DP',
                ['dp' => [600000, '2026-11-26'], 'payments' => []]],
            ['Pak Budi', null, '2026-11-21', '2026-12-02', 1000000, 'Nasi box kantor · cicilan',
                ['dp' => null, 'payments' => [[250000, '2026-11-28', 'Cicilan ke-1']]]],
            ['Kak Lia', null, '2026-11-01', null, 450000, 'Pesanan kue',
                ['dp' => null, 'payments' => [[450000, '2026-11-05', 'Pelunasan']]]],
            ['Pak Joko', null, '2026-11-03', null, 450000, 'Pesanan nasi kotak',
                ['dp' => null, 'payments' => [[450000, '2026-11-10', 'Pelunasan']]]],
            ['Kantor Desa Sukamaju', null, '2026-11-08', null, 900000, 'Konsumsi rapat',
                ['dp' => null, 'payments' => [[900000, '2026-11-15', 'Pelunasan']]]],
            ['Ibu Wati', null, '2026-11-12', null, 600000, 'Pesanan arisan',
                ['dp' => null, 'payments' => [[600000, '2026-11-20', 'Pelunasan']]]],
        ];

        foreach ($data as [$name, $phone, $invoiceDate, $dueDate, $total, $description, $pay]) {
            $payload = [
                'submission_key' => (string) Str::uuid(),
                'customer_name' => $name,
                'customer_phone' => $phone,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'total_amount' => $total,
                'description' => $description,
            ];

            if ($pay['dp']) {
                $payload['initial_payment_amount'] = $pay['dp'][0];
                $payload['initial_payment_date'] = $pay['dp'][1];
                $payload['initial_payment_key'] = (string) Str::uuid();
            }

            if ($service) {
                $invoice = $service->createWithInitialPayment($user, $payload);

                foreach ($pay['payments'] as [$amount, $date, $note]) {
                    $service->recordPayment($user, $invoice, [
                        'submission_key' => (string) Str::uuid(),
                        'amount' => $amount,
                        'payment_date' => $date,
                        'note' => $note,
                    ]);
                }

                continue;
            }

            // ---- Sementara (InvoiceService belum ada): tulis langsung, tetap patuh INV-1 ----
            $invoice = $user->invoices()->create(
                Arr::except($payload, ['initial_payment_amount', 'initial_payment_date', 'initial_payment_key'])
                + ['invoice_number' => 'INV-'.Str::ulid()]
            );
            $payments = $pay['payments'];
            if ($pay['dp']) {
                array_unshift($payments, [$pay['dp'][0], $pay['dp'][1], 'DP']);
            }
            foreach ($payments as [$amount, $date, $note]) {
                $this->recordPaymentDirect($user, $invoice, $amount, $date, $note);
            }
        }

        $user->businessProfile->touchFinancialData();
    }

    /** Satu pembayaran = tepat satu transaksi uang masuk kategori invoice_payment (INV-1). */
    private function recordPaymentDirect(User $user, Invoice $invoice, int $amount, string $date, ?string $note): void
    {
        $payment = $invoice->payments()->create([
            'submission_key' => (string) Str::uuid(),
            'amount' => $amount,
            'payment_date' => $date,
            'note' => $note,
        ]);

        $payment->transaction()->forceCreate([
            'user_id' => $user->id,
            'category_id' => Category::where('code', 'invoice_payment')->value('id'),
            'type' => 'in',
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => null,
        ]);
    }
}
