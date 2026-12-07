<?php

namespace Tests\Feature;

use App\Livewire\Invoices\Form;
use App\Livewire\Invoices\Show;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\RecurringInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;

    protected User $finance;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-07 06:00:00');
        $this->admin = User::factory()->superAdmin()->create();
        $this->finance = User::factory()->create(['role' => User::ROLE_STAFF, 'permissions' => ['finance.manage']]);
        $this->client = Client::create(['name' => 'Kerala Traders', 'email' => 'accounts@kerala.test']);
    }

    protected function bank(array $extra = []): BankAccount
    {
        return BankAccount::create($extra + ['label' => 'Main account', 'account_name' => 'Agency Pvt Ltd', 'bank_name' => 'HDFC Bank', 'account_number' => '50100123456789', 'ifsc' => 'HDFC0001234', 'branch' => 'Kochi']);
    }

    public function test_placeholders_give_the_month_and_year_before_and_after(): void
    {
        $date = Carbon::parse('2026-01-15');
        $this->assertSame('Hosting 2026-2027 (was 2025)', RecurringInvoice::fillPeriod('Hosting {year}-{next year} (was {previous year})', $date));
        $this->assertSame('December, January, February', RecurringInvoice::fillPeriod('{previous month}, {month}, {next month}', $date));
        $this->assertSame('2027 2025 {other}', RecurringInvoice::fillPeriod('{Next_Year} {prev year} {other}', $date));
    }

    public function test_an_invoice_can_bill_someone_who_is_not_in_the_client_list(): void
    {
        $page = Livewire::actingAs($this->admin)->test(Form::class)
            ->set('form.client_id', Form::NEW_CLIENT)->assertSee('Client name')
            ->set('items.0.description', 'Logo design')->set('items.0.unit_price', '8000')
            ->call('save')->assertHasErrors(['form.new_client_name']);
        // A name already in the list has to be picked from the list.
        $page->set('form.new_client_name', 'Kerala Traders')->call('save')->assertHasErrors(['form.new_client_name']);
        $page->set('form.new_client_name', 'Sunrise Traders')->set('form.recipient_email', 'not-an-email')->call('save')->assertHasErrors(['form.recipient_email']);
        $page->set('form.recipient_email', 'owner@sunrise.test')->call('save')->assertHasNoErrors();

        $client = Client::where('name', 'Sunrise Traders')->firstOrFail();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertSame([$client->id, 'owner@sunrise.test', 'owner@sunrise.test', $this->admin->id], [$invoice->client_id, $invoice->recipient_email, $client->email, $client->created_by]);
        $this->assertSame(1, $client->contacts()->count());

        // Finance staff who may not add clients cannot use it, even by sending the value themselves.
        Livewire::actingAs($this->finance)->test(Form::class)->assertDontSee('Someone not in the list')
            ->set('form.client_id', Form::NEW_CLIENT)->set('form.new_client_name', 'Sneaky Ltd')
            ->set('items.0.description', 'Work')->set('items.0.unit_price', '100')->call('save')->assertForbidden();
        $this->assertFalse(Client::where('name', 'Sneaky Ltd')->exists());
    }

    public function test_the_client_email_is_filled_in_and_can_be_changed(): void
    {
        $contact = $this->client->contacts()->create(['name' => 'Meera', 'email' => 'meera@kerala.test', 'role' => 'billing']);
        $page = Livewire::actingAs($this->admin)->test(Form::class)
            ->set('form.client_id', (string) $this->client->id)->assertSet('form.recipient_email', 'accounts@kerala.test')
            ->set('form.contact_id', (string) $contact->id)->assertSet('form.recipient_email', 'meera@kerala.test')
            ->set('form.recipient_email', 'custom@elsewhere.test')
            ->set('items.0.description', 'Work')->set('items.0.unit_price', '100')->call('save')->assertHasNoErrors();
        $invoice = Invoice::latest('id')->firstOrFail();
        $this->assertSame(['custom@elsewhere.test', 'Meera'], [$invoice->recipient_email, $invoice->recipient_name]);
        // The client's own email is left alone.
        $this->assertSame('accounts@kerala.test', $this->client->fresh()->email);
        $this->actingAs($this->admin)->get(route('invoices.show', $invoice))->assertOk()->assertSee('custom@elsewhere.test');
    }

    public function test_an_invoice_can_be_set_to_repeat_while_it_is_created(): void
    {
        $bank = $this->bank(['is_default' => true]);
        Livewire::actingAs($this->admin)->test(Form::class)
            ->assertSet('form.bank_account_id', (string) $bank->id)
            ->set('form.client_id', (string) $this->client->id)->set('form.invoice_date', '2026-12-07')->set('form.due_date', '2026-12-17')
            ->set('items.0.description', 'Hosting renewal {year}-{next year}')->set('items.0.unit_price', '6000')
            ->set('form.repeat', true)->assertSee('Next one')->set('form.repeat_frequency', 'yearly')
            ->set('form.repeat_end', '2026-12-01')->call('save')->assertHasErrors(['form.repeat_end'])
            ->set('form.repeat_end', '')->call('save')->assertHasNoErrors();

        $invoice = Invoice::latest('id')->firstOrFail();
        $template = RecurringInvoice::with('items')->firstOrFail();
        $this->assertSame('Hosting renewal 2026-2027', $invoice->items->first()->description);
        $this->assertSame($template->id, $invoice->recurring_invoice_id);
        $this->assertSame(['yearly', '2027-12-07', 10, $bank->id, 'Hosting renewal {year}-{next year}'],
            [$template->frequency, $template->next_date->toDateString(), $template->due_days, $template->bank_account_id, $template->items->first()->description]);
        $this->actingAs($this->admin)->get(route('invoices.show', $invoice))->assertOk()->assertSee('Repeats')->assertSee('Every year');

        // Nothing more this year; next December the draft is raised by itself with its own years and the same bank account.
        $this->assertSame(0, RecurringInvoice::generateDue());
        $this->travelTo('2027-12-07 06:00:00');
        $this->assertSame(1, RecurringInvoice::generateDue());
        $next = Invoice::latest('id')->firstOrFail();
        $this->assertSame(['Hosting renewal 2027-2028', 'draft', $bank->id, '2027-12-17'], [$next->items->first()->description, $next->status, $next->bank_account_id, $next->due_date->toDateString()]);

        // An invoice raised by a recurring one cannot start a second one.
        Livewire::actingAs($this->admin)->test(Form::class, ['invoice' => $next])->assertDontSee('Repeat this invoice')
            ->set('form.repeat', true)->call('save')->assertHasNoErrors();
        $this->assertSame(1, RecurringInvoice::count());
    }

    public function test_the_chosen_bank_account_is_shown_on_the_invoice_and_its_pdf(): void
    {
        $bank = $this->bank();
        $invoice = Invoice::create(['number' => 'INV-B-1', 'client_id' => $this->client->id, 'invoice_date' => '2026-12-07', 'bank_account_id' => $bank->id]);
        $invoice->items()->create(['description' => 'Work', 'quantity' => 1, 'unit_price' => 500, 'amount' => 500]);
        $invoice->recalculateTotals();

        $this->actingAs($this->admin)->get(route('invoices.show', $invoice))->assertOk()->assertSee('Bank details for payment')->assertSee('50100123456789')->assertSee('HDFC0001234');
        $html = view('pdf.invoice', ['invoice' => $invoice->fresh()->load(['client', 'items', 'bankAccount'])])->render();
        $this->assertStringContainsString('Bank details', $html);
        $this->assertStringContainsString('50100123456789', $html);
        $this->actingAs($this->admin)->get(route('invoices.pdf', $invoice))->assertOk();

        // "Do not show bank details" takes it off again; an account that does not exist is refused.
        Livewire::actingAs($this->admin)->test(Form::class, ['invoice' => $invoice->fresh()])->assertSee('Main account · HDFC Bank ··6789')
            ->set('form.bank_account_id', '99999')->call('save')->assertHasErrors(['form.bank_account_id'])
            ->set('form.bank_account_id', '')->call('save')->assertHasNoErrors();
        $this->assertNull($invoice->fresh()->bank_account_id);
        // Deleting the bank account never deletes invoices.
        $invoice->update(['bank_account_id' => $bank->id]);
        $bank->delete();
        $this->assertNull($invoice->fresh()->bank_account_id);
    }

    public function test_invoices_can_be_deleted(): void
    {
        $make = function (string $number, string $status) {
            $invoice = Invoice::create(['number' => $number, 'client_id' => $this->client->id, 'invoice_date' => '2026-12-01', 'status' => $status]);
            $invoice->items()->create(['description' => 'Work', 'quantity' => 1, 'unit_price' => 500, 'amount' => 500]);
            $invoice->recalculateTotals();

            return $invoice;
        };
        $draft = $make('INV-D-1', 'draft');
        $sent = $make('INV-D-2', 'sent');
        $void = $make('INV-D-3', 'void');

        // Finance staff: drafts only.
        Livewire::actingAs($this->finance)->test(Show::class, ['invoice' => $sent])->assertDontSee('Delete invoice')->call('delete')->assertForbidden();
        $this->assertTrue($sent->fresh()->exists);
        Livewire::actingAs($this->finance)->test(Show::class, ['invoice' => $draft])->assertSee('Delete invoice')->call('delete')->assertRedirect(route('invoices.index'));
        $this->assertNull(Invoice::find($draft->id));

        // A Super Admin: any invoice, but not while a payment is applied to it.
        $payment = Payment::create(['client_id' => $this->client->id, 'amount' => 200, 'payment_date' => '2026-12-02']);
        $allocation = $sent->allocations()->create(['payment_id' => $payment->id, 'amount' => 200]);
        Livewire::actingAs($this->admin)->test(Show::class, ['invoice' => $sent])->assertSee('Delete invoice')->call('delete')->assertNoRedirect();
        $this->assertNotNull(Invoice::find($sent->id));
        $allocation->delete();
        Livewire::actingAs($this->admin)->test(Show::class, ['invoice' => $sent])->call('delete')->assertRedirect(route('invoices.index'));
        Livewire::actingAs($this->admin)->test(Show::class, ['invoice' => $void])->assertSee('Delete invoice')->call('delete')->assertRedirect(route('invoices.index'));
        $this->assertSame(0, Invoice::whereIn('id', [$sent->id, $void->id])->count());
        $this->assertSame(0, InvoiceItem::whereIn('invoice_id', [$sent->id, $void->id])->count());
    }
}
