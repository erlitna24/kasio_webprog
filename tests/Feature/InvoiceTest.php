<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\InvoiceService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji modul Tagihan: T04, T06–T09, T11, T12, T14, T24, T27–T29, T35 dan INV-1.
 * Diadaptasi dari test Tagihan Orang 3 ke model dan teks di repo ini.
 */
class InvoiceTest extends TestCase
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
        $user->alertSetting()->forceCreate([
            'expense_increase_threshold' => 20,
            'critical_days' => 14,
            'safe_days' => 30,
        ]);

        return $user->fresh();
    }

    private function makeInvoice(array $attrs = [], ?User $owner = null): Invoice
    {
        return ($owner ?? $this->user)->invoices()->create($attrs + [
            'submission_key' => (string) Str::uuid(),
            'invoice_number' => 'INV-' . Str::ulid(),
            'customer_name' => 'Pelanggan Uji',
            'total_amount' => 900000,
            'invoice_date' => '2026-11-10',
            'due_date' => '2026-11-30',
        ]);
    }

    private function pay(Invoice $invoice, int $amount, string $date = '2026-11-15', ?string $key = null): InvoicePayment
    {
        return app(InvoiceService::class)->recordPayment(User::find($invoice->user_id), $invoice, [
            'submission_key' => $key ?? (string) Str::uuid(),
            'amount' => (string) $amount,
            'payment_date' => $date,
            'note' => null,
        ]);
    }

    private function paymentPayload(array $override = []): array
    {
        return array_merge([
            'submission_key' => (string) Str::uuid(),
            'amount' => '300000',
            'payment_date' => '2026-11-20',
            'note' => 'Cicilan ke-2',
        ], $override);
    }

    private function invoicePayload(array $override = []): array
    {
        return array_merge([
            'submission_key' => (string) Str::uuid(),
            'customer_name' => 'Bu Rina',
            'customer_phone' => '0812-3456 7890',
            'invoice_date' => '2026-11-12',
            'due_date' => '2026-11-24',
            'total_amount' => '900000',
            'description' => 'Katering arisan',
            'initial_payment_amount' => '',
            'initial_payment_date' => '2026-11-12',
            'initial_payment_key' => (string) Str::uuid(),
        ], $override);
    }

    public function test_t04_other_user_gets_404_on_invoice_and_payment_urls(): void
    {
        $invoice = $this->makeInvoice(['customer_name' => 'Rahasia Orang']);
        $payment = $this->pay($invoice, 300000);
        $intruder = $this->makeUser();

        $this->actingAs($intruder);
        $this->get(route('invoices.show', $invoice))->assertNotFound();
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload())->assertNotFound();
        $this->delete(route('invoice-payments.destroy', [$invoice, $payment]))->assertNotFound();
        $this->delete(route('invoices.destroy', $invoice))->assertNotFound();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
        $this->assertSame(1, InvoicePayment::count());
        $this->assertSame(1, Transaction::count());
        $this->get(route('invoices.index'))->assertDontSee('Rahasia Orang');
    }

    public function test_t06_payment_creates_exactly_one_payment_and_one_mirror_transaction(): void
    {
        $invoice = $this->makeInvoice();

        $this->actingAs($this->user)
            ->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => '300.000']))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('success', 'Pembayaran tersimpan dan tercatat sebagai uang masuk.');

        $payment = InvoicePayment::sole();
        $this->assertSame($invoice->id, $payment->invoice_id);
        $this->assertSame(300000, (int) $payment->amount);

        $transaction = Transaction::sole();
        $this->assertSame($payment->id, $transaction->invoice_payment_id);
        $this->assertSame($this->user->id, $transaction->user_id);
        $this->assertSame('in', $transaction->type);
        $this->assertSame(300000, (int) $transaction->amount);
        $this->assertSame('2026-11-20', $transaction->transaction_date->toDateString());
        $this->assertSame('invoice_payment', Category::find($transaction->category_id)->code);
        $this->assertNull($transaction->submission_key);
    }

    public function test_t06_down_payment_on_new_invoice_creates_payment_and_transaction(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '300.000']))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('success', 'Tagihan tersimpan.');

        $invoice = Invoice::sole();
        $this->assertSame('600000.00', $invoice->remainingAmount());
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);
        $this->assertSame('Uang muka', InvoicePayment::sole()->note);
        $this->assertSame(300000, (int) Transaction::sole()->amount);
    }

    public function test_t06_down_payment_equal_to_total_makes_invoice_paid(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '900000']))
            ->assertSessionHasNoErrors();

        $this->assertSame('paid', Invoice::sole()->statusOn('2026-11-29'));
    }

    public function test_invoice_without_down_payment_changes_no_cash_and_ignores_dp_fields(): void
    {
        // Tanggal uang muka yang tidak valid diabaikan bila uang muka kosong/0.
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '0', 'initial_payment_date' => '2026-01-01']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Invoice::count());
        $this->assertSame(0, InvoicePayment::count());
        $this->assertSame(0, Transaction::count());
    }

    public function test_down_payment_above_total_is_rejected_with_nothing_saved(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '900001']))
            ->assertSessionHasErrorsIn('invoice', ['initial_payment_amount']);

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, InvoicePayment::count());
    }

    public function test_t07_failed_mirror_transaction_rolls_back_the_payment(): void
    {
        $invoice = $this->makeInvoice();
        Transaction::creating(function () {
            throw new RuntimeException('mirror failed');
        });

        try {
            $this->pay($invoice, 300000);
            $this->fail('Exception diharapkan');
        } catch (RuntimeException $e) {
            $this->assertSame('mirror failed', $e->getMessage());
        }

        $this->assertSame(0, InvoicePayment::count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame('900000.00', $invoice->fresh()->remainingAmount());
    }

    public function test_t08_second_stale_form_that_exceeds_remaining_is_rejected(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user);

        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => '600000']))
            ->assertSessionHasNoErrors();
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => '600000']))
            ->assertSessionHasErrorsIn('payment', ['amount']);

        $this->assertSame('Jumlah melebihi sisa tagihan Rp300.000.', session('errors')->getBag('payment')->first('amount'));
        $this->assertSame(1, InvoicePayment::count());
        $this->assertSame(1, Transaction::count());
        $this->assertSame('300000.00', $invoice->fresh()->remainingAmount());
    }

    public function test_t08_exact_remaining_is_accepted_and_one_more_rupiah_is_not(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user);

        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => '900001']))
            ->assertSessionHasErrorsIn('payment', ['amount']);
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => '900000']))
            ->assertSessionHasNoErrors();

        $this->assertSame('paid', $invoice->fresh()->statusOn('2026-11-29'));
    }

    public function test_payment_input_must_be_whole_positive_digits_and_in_date_range(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user);

        foreach (['0', '-5', '1,5', '', 'abc'] as $bad) {
            $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['amount' => $bad]))
                ->assertSessionHasErrorsIn('payment', ['amount']);
        }

        // Sebelum tanggal tagihan atau setelah hari ini: ditolak, popup Catat pembayaran terbuka lagi.
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['payment_date' => '2026-11-09']))
            ->assertRedirect(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'payment_create']))
            ->assertSessionHasErrorsIn('payment', ['payment_date']);
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload(['payment_date' => '2026-11-30']))
            ->assertSessionHasErrorsIn('payment', ['payment_date']);

        $this->assertSame(0, InvoicePayment::count());
    }

    public function test_t09_payment_retry_with_same_key_saves_once_and_different_content_is_rejected(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user);
        $payload = $this->paymentPayload(['amount' => '900000']);

        $this->post(route('invoice-payments.store', $invoice), $payload)
            ->assertSessionHas('success', 'Pembayaran tersimpan dan tercatat sebagai uang masuk.');
        $this->post(route('invoice-payments.store', $invoice), $payload)
            ->assertSessionHas('success', 'Data ini sudah tersimpan sebelumnya.')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, InvoicePayment::count());
        $this->assertSame(1, Transaction::count());

        $this->post(route('invoice-payments.store', $invoice), array_merge($payload, ['amount' => '800000']))
            ->assertSessionHasErrorsIn('payment', ['submission_key']);
        $this->assertSame(1, InvoicePayment::count());
    }

    public function test_t09_payment_key_of_another_invoice_is_rejected(): void
    {
        $first = $this->makeInvoice();
        $second = $this->makeInvoice();
        $payload = $this->paymentPayload();
        $this->actingAs($this->user);

        $this->post(route('invoice-payments.store', $first), $payload);
        $this->post(route('invoice-payments.store', $second), $payload)
            ->assertSessionHasErrorsIn('payment', ['submission_key']);

        $this->assertSame(1, InvoicePayment::count());
    }

    public function test_t11_invoice_without_due_date_is_never_overdue(): void
    {
        $invoice = $this->makeInvoice(['customer_name' => 'Tanpa Tempo', 'due_date' => null, 'invoice_date' => '2026-11-02']);
        $this->actingAs($this->user);
        $this->travelTo(Carbon::parse('2027-06-01 10:00:00', 'Asia/Jakarta'));

        $this->assertSame('unpaid', $invoice->statusOn(now()->toDateString()));
        $this->get(route('invoices.index', ['status' => 'overdue']))->assertSee('Tidak ada tagihan telat.');
        $this->get(route('invoices.index'))->assertSee('Tanpa Tempo')->assertSee('Tanpa jatuh tempo');
    }

    public function test_t12_due_today_is_not_overdue_and_next_day_is(): void
    {
        $invoice = $this->makeInvoice(['customer_name' => 'Hari Ini', 'due_date' => '2026-11-29']);
        $this->actingAs($this->user);

        $this->get(route('invoices.index', ['status' => 'overdue']))->assertSee('Tidak ada tagihan telat.');
        $this->get(route('invoices.index'))->assertSee('Jatuh tempo hari ini');
        $this->assertSame('unpaid', $invoice->statusOn('2026-11-29'));

        $this->travelTo(Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta'));

        $this->assertSame('overdue', $invoice->statusOn('2026-11-30'));
        $this->get(route('invoices.index', ['status' => 'overdue']))
            ->assertSee('Hari Ini')
            ->assertSee('Telat 1 hari');
    }

    public function test_t14_delete_invoice_with_payments_is_refused(): void
    {
        $invoice = $this->makeInvoice();
        $this->pay($invoice, 100000);
        $this->actingAs($this->user);

        $this->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'delete']))
            ->assertSessionHas('error', 'Tagihan belum bisa dihapus');

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
        $this->assertSame(1, InvoicePayment::count());

        $this->get(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'delete']))
            ->assertOk()
            ->assertSee('Tagihan belum bisa dihapus')
            ->assertSee('Hapus semua pembayaran terlebih dahulu.')
            ->assertDontSee('value="DELETE"', false);
    }

    public function test_delete_invoice_without_payments_works_after_confirmation(): void
    {
        $invoice = $this->makeInvoice();
        $this->actingAs($this->user);

        $this->get(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'delete']))
            ->assertSee('Hapus tagihan ini?')
            ->assertSee('Tindakan tidak bisa dibatalkan.');
        $this->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('success', 'Data dihapus.');

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_delete_payment_removes_mirror_transaction_and_restores_remaining(): void
    {
        $invoice = $this->makeInvoice();
        $payment = $this->pay($invoice, 400000);
        $this->actingAs($this->user);

        $this->get(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'payment_delete', 'payment' => $payment->id]))
            ->assertSee('Hapus pembayaran Rp400.000?')
            ->assertSee('Uang masuk terkait ikut dihapus dan sisa tagihan bertambah.');

        $this->delete(route('invoice-payments.destroy', [$invoice, $payment]))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('success');

        $this->assertSame(0, InvoicePayment::count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame('900000.00', $invoice->fresh()->remainingAmount());
    }

    public function test_t24_every_invoice_write_updates_financial_timestamp(): void
    {
        $this->actingAs($this->user);
        $profile = fn () => $this->user->businessProfile()->first();
        $reset = function () use ($profile) {
            $profile()->forceFill(['financial_data_updated_at' => '2026-11-01 08:00:00'])->saveQuietly();
            $this->user->unsetRelation('businessProfile');
        };

        $this->post(route('invoices.store'), $this->invoicePayload());
        $this->assertSame('2026-11-29', $profile()->financial_data_updated_at->toDateString());
        $invoice = Invoice::sole();

        $reset();
        $this->post(route('invoice-payments.store', $invoice), $this->paymentPayload());
        $this->assertSame('2026-11-29', $profile()->financial_data_updated_at->toDateString());

        $reset();
        $this->delete(route('invoice-payments.destroy', [$invoice, InvoicePayment::sole()]));
        $this->assertSame('2026-11-29', $profile()->financial_data_updated_at->toDateString());

        $reset();
        $this->delete(route('invoices.destroy', $invoice));
        $this->assertSame('2026-11-29', $profile()->financial_data_updated_at->toDateString());
    }

    public function test_t27_phone_is_plain_text_without_contact_buttons_and_letters_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload())
            ->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $html = $this->get(route('invoices.show', $invoice))->assertOk()->getContent();

        $this->assertStringContainsString('0812-3456 7890', $html);
        foreach (['wa.me', 'whatsapp', 'href="tel:', 'sms:'] as $forbidden) {
            $this->assertStringNotContainsStringIgnoringCase($forbidden, $html);
        }

        $this->post(route('invoices.store'), $this->invoicePayload(['customer_phone' => '08abc']))
            ->assertRedirect(route('invoices.create'))
            ->assertSessionHasErrorsIn('invoice', ['customer_phone']);
    }

    public function test_t28_retry_of_invoice_form_with_down_payment_saves_once(): void
    {
        $payload = $this->invoicePayload(['initial_payment_amount' => '300000']);
        $this->actingAs($this->user);

        $this->post(route('invoices.store'), $payload)->assertSessionHas('success', 'Tagihan tersimpan.');
        $this->post(route('invoices.store'), $payload)
            ->assertSessionHas('success', 'Data ini sudah tersimpan sebelumnya.')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, InvoicePayment::count());
        $this->assertSame(1, Transaction::count());

        $this->post(route('invoices.store'), array_merge($payload, ['total_amount' => '950000']))
            ->assertSessionHasErrorsIn('invoice', ['submission_key']);
        $this->assertSame(1, Invoice::count());
    }

    public function test_t28_invoice_key_owned_by_another_user_is_rejected(): void
    {
        $other = $this->makeUser();
        $payload = $this->invoicePayload();
        app(InvoiceService::class)->createWithInitialPayment($other, $payload);

        $this->actingAs($this->user)
            ->post(route('invoices.store'), $payload)
            ->assertSessionHasErrorsIn('invoice', ['submission_key']);

        $this->assertSame(1, Invoice::count());
    }

    public function test_invoice_validation_rules(): void
    {
        $this->actingAs($this->user);

        $cases = [
            ['customer_name', ''],
            ['customer_name', str_repeat('a', 151)],
            ['invoice_date', '2026-10-31'],
            ['invoice_date', '2026-11-30'],
            ['invoice_date', 'abc'],
            ['due_date', '2026-11-11'],
            ['due_date', '2026-13-45'],
            ['total_amount', '0'],
            ['total_amount', '10,5'],
            ['description', str_repeat('a', 256)],
        ];

        foreach ($cases as [$field, $value]) {
            $this->post(route('invoices.store'), $this->invoicePayload([$field => $value]))
                ->assertStatus(302)
                ->assertSessionHasErrorsIn('invoice', [$field]);
        }

        $this->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '1000', 'initial_payment_date' => '2026-11-11']))
            ->assertSessionHasErrorsIn('invoice', ['initial_payment_date']);
        $this->post(route('invoices.store'), $this->invoicePayload(['initial_payment_amount' => '1000', 'initial_payment_date' => '']))
            ->assertSessionHasErrorsIn('invoice', ['initial_payment_date']);

        $this->assertSame(0, Invoice::count());
    }

    public function test_overdue_on_creation_is_allowed(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.store'), $this->invoicePayload(['invoice_date' => '2026-11-02', 'due_date' => '2026-11-05']))
            ->assertSessionHasNoErrors();

        $this->assertSame('overdue', Invoice::sole()->statusOn('2026-11-29'));
    }

    public function test_t29_payment_of_another_invoice_returns_404_and_changes_nothing(): void
    {
        $mine = $this->makeInvoice();
        $other = $this->makeInvoice();
        $foreignPayment = $this->pay($other, 200000);
        $this->actingAs($this->user);

        $this->delete(route('invoice-payments.destroy', [$mine, $foreignPayment]))->assertNotFound();
        $this->get(route('invoices.show', ['invoice' => $mine->id, 'modal' => 'payment_delete', 'payment' => $foreignPayment->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('invoice_payments', ['id' => $foreignPayment->id]);
        $this->assertSame(1, Transaction::count());
    }

    public function test_t35_tabs_order_and_summary_is_tab_independent(): void
    {
        $this->makeInvoice(['customer_name' => 'Telat Lama', 'due_date' => '2026-11-12', 'total_amount' => 500000]);
        $overdueNew = $this->makeInvoice(['customer_name' => 'Telat Baru', 'due_date' => '2026-11-20', 'total_amount' => 550000]);
        $this->makeInvoice(['customer_name' => 'Segera Jatuh', 'due_date' => '2026-12-02', 'total_amount' => 300000]);
        $this->makeInvoice(['customer_name' => 'Hari Ini', 'due_date' => '2026-11-29', 'total_amount' => 100000]);
        $this->makeInvoice(['customer_name' => 'Nanti Saja', 'due_date' => '2026-12-20', 'total_amount' => 200000]);
        $this->makeInvoice(['customer_name' => 'Tanpa Tempo', 'due_date' => null, 'total_amount' => 250000]);
        $paid = $this->makeInvoice(['customer_name' => 'Sudah Lunas', 'due_date' => '2026-11-15', 'total_amount' => 400000]);
        $this->pay($paid, 400000, '2026-11-20');
        $this->pay($overdueNew, 50000, '2026-11-21');
        $this->actingAs($this->user);

        $response = $this->get(route('invoices.index'))->assertOk();
        $response->assertSeeInOrder(['Telat Lama', 'Telat Baru', 'Hari Ini', 'Segera Jatuh', 'Nanti Saja', 'Tanpa Tempo', 'Lunas bulan ini', 'Sudah Lunas']);

        $pageData = $response->viewData('pageData');
        $this->assertSame(['open' => 6, 'overdue' => 2, 'paid' => 1], $pageData['tab_counts']);
        $this->assertSame('1850000.00', $pageData['summary']['outstanding_total']);
        $this->assertSame('1000000.00', $pageData['summary']['overdue_total']);
        // Belum jatuh tempo = sisa yang belum telat, termasuk tanpa jatuh tempo (telat + belum = belum lunas).
        $this->assertSame('850000.00', $pageData['summary']['not_due_total']);
        $this->assertSame(4, $pageData['summary']['not_due_count']);
        $this->assertSame('400000.00', $pageData['summary']['paid_this_month_total']);
        $this->assertSame(1, $pageData['summary']['paid_this_month_count']);
        $this->assertSame(['Sudah Lunas'], array_column($pageData['paid_this_month'], 'customer_name'));
        $this->assertNotContains('Sudah Lunas', array_column($pageData['invoices'], 'customer_name'));

        foreach (['overdue', 'paid'] as $tab) {
            $other = $this->get(route('invoices.index', ['status' => $tab]))->assertOk()->viewData('pageData');
            $this->assertSame($pageData['summary'], $other['summary']);
            $this->assertSame($pageData['tab_counts'], $other['tab_counts']);
        }

        $overdue = $this->get(route('invoices.index', ['status' => 'overdue']))->viewData('pageData');
        $this->assertSame(['Telat Lama', 'Telat Baru'], array_column($overdue['invoices'], 'customer_name'));
        $paidTab = $this->get(route('invoices.index', ['status' => 'paid']))->viewData('pageData');
        $this->assertSame(['Sudah Lunas'], array_column($paidTab['invoices'], 'customer_name'));
        $this->get(route('invoices.index', ['status' => 'bogus']))->assertSee('Telat Lama');
    }

    public function test_t35_empty_states(): void
    {
        $this->actingAs($this->user);

        $this->get(route('invoices.index'))
            ->assertSee('Belum ada tagihan')
            ->assertSee('Buat tagihan untuk pelanggan yang bayar tempo, uang muka, atau cicilan.');

        $this->makeInvoice();
        $this->get(route('invoices.index', ['status' => 'overdue']))->assertSee('Tidak ada tagihan telat.');
        $this->get(route('invoices.index', ['status' => 'paid']))->assertSee('Belum ada tagihan yang lunas.');
    }

    public function test_create_url_renders_new_invoice_modal_with_help_text(): void
    {
        $this->actingAs($this->user)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Nomor tagihan dibuat otomatis.')
            ->assertSee('Uang muka langsung tercatat sebagai uang masuk.')
            ->assertSee('Punya tagihan lama yang belum lunas?')
            ->assertSee('name="submission_key"', false)
            ->assertSee('name="initial_payment_key"', false);
    }

    public function test_paid_invoice_detail_has_no_record_payment_button(): void
    {
        $invoice = $this->makeInvoice(['total_amount' => 100000]);
        $this->pay($invoice, 100000);
        $this->actingAs($this->user);

        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Riwayat pembayaran')
            ->assertDontSee('Catat pembayaran');

        // Membuka popup catat pembayaran untuk tagihan lunas kembali ke detail.
        $this->assertSame('detail', $this->get(route('invoices.show', ['invoice' => $invoice->id, 'modal' => 'payment_create']))->viewData('pageData')['modal']);
    }

    public function test_payment_row_in_transactions_links_straight_to_its_invoice(): void
    {
        $invoice = $this->makeInvoice(['customer_name' => 'Bu Rina']);
        $payment = $this->pay($invoice, 250000, '2026-11-28');
        $this->actingAs($this->user);

        $this->get(route('transactions.index', ['month' => '2026-11']))
            ->assertSee('href="' . route('invoices.show', $invoice->id) . '"', false);
        $this->get(route('transactions.show', $payment->transaction))
            ->assertRedirect(route('invoices.show', $invoice->id));
    }
}
