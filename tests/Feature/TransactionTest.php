<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\InvoiceService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji modul Transaksi: T02, T03, T05, T09, T10, T24, T26 dan saringan kategori.
 * Diadaptasi dari test Transaksi Orang 3 ke controller dan teks di repo ini.
 */
class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CategorySeeder::class);
        $this->travelTo(Carbon::parse('2026-11-29 10:00:00', 'Asia/Jakarta'));
        $this->user = $this->makeUser();
    }

    private function makeUser(): User
    {
        $user = User::factory()->create();
        $user->businessProfile()->forceCreate([
            'business_name' => 'Toko Uji',
            'opening_balance' => 1000000,
            'opening_balance_date' => '2026-11-01',
            'financial_data_updated_at' => '2026-11-01 08:00:00',
        ]);
        $user->alertSetting()->forceCreate(['expense_increase_threshold' => 20, 'critical_days' => 14, 'safe_days' => 30]);

        return $user->fresh();
    }

    private function cat(string $code): int
    {
        return Category::where('code', $code)->value('id');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            '_form' => 'create',
            'submission_key' => (string) Str::uuid(),
            'type' => 'out',
            'amount' => '150.000',
            'transaction_date' => '2026-11-20',
            'category_id' => $this->cat('raw_materials'),
            'description' => 'Beli sayur',
        ], $override);
    }

    private function addTx(string $code, string $type, int $amount, string $date = '2026-11-20', ?User $owner = null): Transaction
    {
        return Transaction::forceCreate([
            'user_id' => ($owner ?? $this->user)->id,
            'category_id' => $this->cat($code),
            'type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => null,
        ]);
    }

    public function test_store_saves_digits_and_ignores_user_id_from_request(): void
    {
        $other = $this->makeUser();

        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->payload(['user_id' => $other->id]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Transaksi tersimpan.');

        $tx = Transaction::sole();
        $this->assertSame($this->user->id, $tx->user_id);
        $this->assertSame(150000, (int) $tx->amount);
        $this->assertSame('2026-11-29', $this->user->businessProfile()->first()->financial_data_updated_at->toDateString());
    }

    public function test_t02_amount_and_date_rules(): void
    {
        $this->actingAs($this->user);

        foreach (['0', '-5', '1,5', '', 'abc'] as $bad) {
            $this->post(route('transactions.store'), $this->payload(['amount' => $bad]))
                ->assertSessionHasErrorsIn('transaction', ['amount']);
        }
        foreach (['2026-10-31', '2026-11-30', 'abc'] as $bad) {
            $this->post(route('transactions.store'), $this->payload(['transaction_date' => $bad]))
                ->assertSessionHasErrorsIn('transaction', ['transaction_date']);
        }

        $this->assertSame(0, Transaction::count());
    }

    public function test_t03_category_must_match_type_and_invoice_payment_is_forbidden(): void
    {
        $this->actingAs($this->user);

        $this->post(route('transactions.store'), $this->payload(['type' => 'in', 'category_id' => $this->cat('raw_materials')]))
            ->assertSessionHasErrorsIn('transaction', ['category_id']);
        $this->post(route('transactions.store'), $this->payload(['type' => 'in', 'category_id' => $this->cat('invoice_payment')]))
            ->assertSessionHasErrorsIn('transaction', ['category_id']);

        $this->assertSame(0, Transaction::count());
    }

    public function test_t09_retry_with_same_key_saves_once(): void
    {
        $payload = $this->payload();
        $this->actingAs($this->user);

        $this->post(route('transactions.store'), $payload)->assertSessionHas('success', 'Transaksi tersimpan.');
        $this->post(route('transactions.store'), $payload)->assertSessionHas('success', 'Data ini sudah tersimpan sebelumnya.');

        $this->assertSame(1, Transaction::count());
    }

    public function test_t05_edit_and_delete_manual_transaction(): void
    {
        $tx = $this->addTx('raw_materials', 'out', 100000);
        $this->actingAs($this->user);

        $this->patch(route('transactions.update', $tx), [
            'type' => 'out', 'amount' => '120000', 'transaction_date' => '2026-11-21',
            'category_id' => $this->cat('utilities'), 'description' => 'Token listrik',
        ])->assertSessionHas('success', 'Perubahan tersimpan.');

        $tx->refresh();
        $this->assertSame(120000, (int) $tx->amount);
        $this->assertSame('utilities', $tx->category->code);

        $this->delete(route('transactions.destroy', $tx))->assertSessionHas('success', 'Data dihapus.');
        $this->assertSame(0, Transaction::count());
    }

    public function test_t10_linked_transaction_cannot_be_edited_or_deleted(): void
    {
        $invoice = app(InvoiceService::class)->createWithInitialPayment($this->user, [
            'submission_key' => (string) Str::uuid(), 'customer_name' => 'Bu Rina', 'invoice_date' => '2026-11-10',
            'total_amount' => 500000, 'initial_payment_amount' => 200000, 'initial_payment_date' => '2026-11-10',
            'initial_payment_key' => (string) Str::uuid(),
        ]);
        $tx = Transaction::sole();
        $this->actingAs($this->user);

        $this->get(route('transactions.show', $tx))->assertRedirect(route('invoices.show', $invoice->id));
        $this->patch(route('transactions.update', $tx), [
            'type' => 'in', 'amount' => '1', 'transaction_date' => '2026-11-10', 'category_id' => $this->cat('sales'),
        ]);
        $this->delete(route('transactions.destroy', $tx))->assertSessionHas('error', 'Ubah transaksi ini dari menu Tagihan.');

        $this->assertSame(200000, (int) $tx->fresh()->amount);
    }

    public function test_other_users_transaction_is_404(): void
    {
        $tx = $this->addTx('raw_materials', 'out', 100000, '2026-11-20', $this->makeUser());
        $this->actingAs($this->user);

        $this->get(route('transactions.show', $tx))->assertNotFound();
        $this->get(route('transactions.edit', $tx))->assertNotFound();
        $this->delete(route('transactions.destroy', $tx))->assertNotFound();
        $this->assertSame(1, Transaction::count());
    }

    public function test_category_filter_shows_only_that_category_with_its_total(): void
    {
        $this->addTx('utilities', 'out', 150000, '2026-11-28');
        $this->addTx('utilities', 'out', 300000, '2026-11-12');
        $this->addTx('raw_materials', 'out', 999000, '2026-11-15');
        $this->addTx('sales', 'in', 777000, '2026-11-15');
        $this->actingAs($this->user);

        $response = $this->get(route('transactions.index', ['month' => '2026-11', 'category_id' => $this->cat('utilities')]))->assertOk();
        $pageData = $response->viewData('pageData');

        $this->assertCount(2, $pageData['transactions']);
        $this->assertSame('out', $pageData['filters']['type']);
        $this->assertSame('450000.00', number_format((float) $pageData['summary']['total_expense'], 2, '.', ''));
        $response->assertSee('Total Listrik &amp; air', false)->assertSee('Rp450.000')->assertDontSee('Rp999.000');
    }
}
