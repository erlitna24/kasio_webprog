<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AlertService;
use App\Services\CashflowService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uji modul Kas: T15, T17-T22, T36 (rentang pembanding) dan INV-6.
 * Jalankan di MySQL (kasumkm_test), bukan SQLite.
 */
class CashflowServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 12, 0, 0, 'Asia/Jakarta'));
        $this->seed(CategorySeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(int $opening, string $openingDate = '2026-09-01', array $alert = []): User
    {
        $user = User::factory()->create();
        $user->businessProfile()->forceCreate([
            'business_name' => 'Toko Uji',
            'opening_balance' => $opening,
            'opening_balance_date' => $openingDate,
        ]);
        $user->alertSetting()->forceCreate(array_merge([
            'expense_increase_threshold' => 20,
            'critical_days' => 14,
            'safe_days' => 30,
        ], $alert));

        return $user->fresh();
    }

    private function addTx(User $user, string $type, int $amount, string $date, string $code = 'raw_materials'): void
    {
        Transaction::forceCreate([
            'user_id' => $user->id,
            'category_id' => Category::where('code', $code)->value('id'),
            'type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => null,
        ]);
    }

    // ---- T17, T18: batas status kecukupan --------------------------------

    public static function coverageCases(): array
    {
        // saldo akhir, hari, status. Rata-rata harian 20.000 (pengeluaran 600.000 dalam 30 hari).
        return [
            'T17 13 hari kritis' => [260000, 'critical'],
            'T18 14 hari waspada' => [280000, 'warning'],
            'T18 30 hari waspada' => [600000, 'warning'],
            'T18 31 hari aman' => [620000, 'safe'],
        ];
    }

    #[DataProvider('coverageCases')]
    public function test_coverage_thresholds(int $balance, string $status): void
    {
        // saldo = opening - 600.000 pengeluaran
        $user = $this->makeUser($balance + 600000);
        $this->addTx($user, 'out', 600000, '2026-11-20');

        $coverage = app(CashflowService::class)->coverage($user, '2026-11-29');

        $this->assertSame($status, $coverage['status']);
    }

    // ---- T19 ---------------------------------------------------------------

    public function test_coverage_needs_30_days_of_records(): void
    {
        $user = $this->makeUser(1000000, '2026-11-10'); // baru 20 hari tercatat
        $this->addTx($user, 'out', 100000, '2026-11-15');

        $this->assertSame('insufficient_data', app(CashflowService::class)->coverage($user, '2026-11-29')['status']);
    }

    public function test_coverage_without_expenses_does_not_divide_by_zero(): void
    {
        $user = $this->makeUser(1000000);

        $coverage = app(CashflowService::class)->coverage($user, '2026-11-29');

        $this->assertSame('no_expenses', $coverage['status']);
        $this->assertNull($coverage['days']);
    }

    public function test_zero_or_negative_balance_is_critical(): void
    {
        $user = $this->makeUser(100000);
        $this->addTx($user, 'out', 150000, '2026-11-20');

        $this->assertSame('critical', app(CashflowService::class)->coverage($user, '2026-11-29')['status']);
    }

    // ---- T20, T21, T22: peringatan kenaikan kategori ----------------------

    private function userWithIncrease(int $nov, int $threshold = 20): User
    {
        $user = $this->makeUser(10000000, '2026-09-01', ['expense_increase_threshold' => $threshold]);
        $this->addTx($user, 'out', 500000, '2026-10-10'); // pembanding 1-29 Okt
        $this->addTx($user, 'out', $nov, '2026-11-10');

        return $user;
    }

    private function increaseAlerts(User $user): array
    {
        return array_values(array_filter(
            app(AlertService::class)->activeAlerts($user, '2026-11-29'),
            fn ($a) => $a['type'] === 'expense_increase'
        ));
    }

    public function test_exactly_at_threshold_does_not_trigger(): void
    {
        $this->assertCount(0, $this->increaseAlerts($this->userWithIncrease(600000))); // tepat 20%
    }

    public function test_above_threshold_triggers_and_changing_threshold_clears_it(): void
    {
        $user = $this->userWithIncrease(625000); // 25%
        $this->assertCount(1, $this->increaseAlerts($user));

        $user->alertSetting->forceFill(['expense_increase_threshold' => 30])->save();
        $this->assertCount(0, $this->increaseAlerts($user->fresh()));
    }

    public function test_zero_comparison_is_new_expense_without_alert(): void
    {
        $user = $this->makeUser(10000000);
        $this->addTx($user, 'out', 400000, '2026-11-10'); // Oktober kosong

        $period = ['type' => 'month', 'start' => '2026-11-01', 'end' => '2026-11-29', 'effective_start' => '2026-11-01'];
        $cmp = app(CashflowService::class)->comparisonPeriod('month', '2026-11-01', '2026-11-29');
        $rows = app(CashflowService::class)->categoryBreakdown($user, $period, $cmp);

        $this->assertSame('new_expense', $rows[0]['comparison_status']);
        $this->assertCount(0, $this->increaseAlerts($user));
    }

    public function test_comparison_before_opening_date_is_insufficient(): void
    {
        $user = $this->makeUser(10000000, '2026-11-01');
        $this->addTx($user, 'out', 400000, '2026-11-10');

        $period = ['type' => 'month', 'start' => '2026-11-01', 'end' => '2026-11-29', 'effective_start' => '2026-11-01'];
        $cmp = app(CashflowService::class)->comparisonPeriod('month', '2026-11-01', '2026-11-29');
        $rows = app(CashflowService::class)->categoryBreakdown($user, $period, $cmp);

        $this->assertSame('insufficient_data', $rows[0]['comparison_status']);
        $this->assertCount(0, $this->increaseAlerts($user));
    }

    // ---- T15, INV-6: ringkasan periode ------------------------------------

    public function test_historical_month_opening_includes_earlier_transactions(): void
    {
        $user = $this->makeUser(2000000, '2026-10-01');
        $this->addTx($user, 'in', 1000000, '2026-10-05', 'sales');
        $this->addTx($user, 'out', 400000, '2026-10-20');
        $this->addTx($user, 'in', 300000, '2026-11-05', 'sales');

        $s = app(CashflowService::class)->periodSummary($user, '2026-11-01', '2026-11-29')['summary'];

        $this->assertSame('2600000.00', $s['period_opening_balance']); // 2.000.000 + 1.000.000 - 400.000
        $this->assertSame('2900000.00', $s['period_closing_balance']); // = opening + masuk - keluar
    }

    public function test_closing_balance_of_current_month_equals_current_balance(): void
    {
        $user = $this->makeUser(2000000, '2026-10-01');
        $this->addTx($user, 'in', 1000000, '2026-10-05', 'sales');
        $this->addTx($user, 'out', 400000, '2026-11-20');

        $svc = app(CashflowService::class);

        $this->assertSame(
            $svc->currentBalance($user, '2026-11-29'),
            $svc->periodSummary($user, '2026-11-01', '2026-11-29')['summary']['period_closing_balance']
        );
    }

    public function test_period_entirely_before_opening_date_has_no_numbers(): void
    {
        $user = $this->makeUser(2000000, '2026-11-10');

        $r = app(CashflowService::class)->periodSummary($user, '2026-10-01', '2026-10-31');

        $this->assertNull($r['summary']);
        $this->assertTrue($r['before_start']);
    }

    public function test_user_cannot_see_other_users_money(): void
    {
        $a = $this->makeUser(1000000);
        $b = $this->makeUser(500000);
        $this->addTx($a, 'out', 100000, '2026-11-20');

        $this->assertSame('500000.00', app(CashflowService::class)->currentBalance($b, '2026-11-29'));
    }

    // ---- T36: rentang pembanding (4.6) ------------------------------------

    public function test_comparison_ranges(): void
    {
        $svc = app(CashflowService::class);

        $this->assertSame(['week', '2026-11-16', '2026-11-22'], array_values($svc->comparisonPeriod('week', '2026-11-23', '2026-11-29')));
        $this->assertSame(['month', '2026-10-01', '2026-10-29'], array_values($svc->comparisonPeriod('month', '2026-11-01', '2026-11-29')));
        // bulan lampau penuh dibanding bulan sebelumnya penuh
        $this->assertSame(['month', '2026-01-01', '2026-01-31'], array_values($svc->comparisonPeriod('month', '2026-02-01', '2026-02-28')));
        // bulan berjalan tanggal 31 dibatasi akhir bulan lalu
        Carbon::setTestNow(Carbon::create(2026, 12, 31, 9, 0, 0, 'Asia/Jakarta'));
        $this->assertSame(['month', '2026-11-01', '2026-11-30'], array_values($svc->comparisonPeriod('month', '2026-12-01', '2026-12-31')));
        // rentang sama panjang tepat sebelumnya
        $this->assertSame(['custom', '2026-11-26', '2026-11-30'], array_values($svc->comparisonPeriod('custom', '2026-12-01', '2026-12-05')));
    }
}
