<?php

namespace App\Livewire\Invoices;

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Support\Gst;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    /** Chosen in the Client list to bill someone who is not a client yet; the client is added when the invoice is saved. */
    public const NEW_CLIENT = 'new';

    public ?Invoice $invoice = null;

    public array $form = [];

    /** @var array<int, array{description:string, quantity:string, unit_price:string}> */
    public array $items = [];

    /** Number of the invoice this new one was cloned from, shown as a note above the form. */
    public string $copiedFrom = '';

    public function boot(): void
    {
        Gate::authorize('finance');
    }

    public function mount(?Invoice $invoice = null)
    {
        if ($invoice?->exists) {
            if ($invoice->status !== 'draft') {
                session()->flash('status', 'Only draft invoices can be edited. Void this one and create a new invoice if it is wrong.');

                $this->redirectRoute('invoices.show', $invoice);
            }
            $this->invoice = $invoice;
            $this->form = [
                'number' => $invoice->number, 'client_id' => (string) $invoice->client_id,
                'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
                'planned_send_date' => $invoice->planned_send_date?->format('Y-m-d') ?? '',
                'due_date' => $invoice->due_date?->format('Y-m-d') ?? '',
                'currency' => $invoice->currency, 'tax_rate' => (string) (float) $invoice->tax_rate,
                'discount' => (string) (float) $invoice->discount, 'notes' => (string) $invoice->notes,
                'contact_id' => (string) ($invoice->contact_id ?? ''),
                'place_of_supply' => (string) ($invoice->place_of_supply ?? ''),
                'recipient_email' => (string) ($invoice->recipient_email ?? ''),
                'bank_account_id' => (string) ($invoice->bank_account_id ?? ''),
            ] + $this->extras();
            $this->items = $invoice->items->map(fn ($i) => [
                'description' => $i->description, 'hsn_sac' => (string) $i->hsn_sac, 'quantity' => (string) (float) $i->quantity, 'unit_price' => (string) (float) $i->unit_price,
            ])->all();
        } else {
            $this->invoice = null;
            $today = today_local();
            $this->form = [
                'number' => Invoice::nextNumber(),
                'client_id' => (string) (Client::whereKey(request()->query('client'))->value('id') ?? ''),
                'invoice_date' => $today->toDateString(),
                'planned_send_date' => $today->toDateString(),
                'due_date' => $today->copy()->addDays((int) setting('invoice_due_days', 15))->toDateString(),
                'currency' => setting('currency', 'INR'),
                'tax_rate' => (string) setting('invoice_default_tax_rate', 0),
                'discount' => '0', 'notes' => '', 'contact_id' => '', 'place_of_supply' => '', 'recipient_email' => '',
                'bank_account_id' => (string) (BankAccount::where('is_default', true)->value('id') ?? ''),
            ] + $this->extras();
            $this->form['place_of_supply'] = $this->defaultPlaceOfSupply();
            $this->form['recipient_email'] = $this->defaultEmail();

            // "Clone" on an invoice opens this form filled in from it: same client and lines, a new number and today's dates.
            if ($source = Invoice::with('items')->find(request()->query('copy'))) {
                $this->copiedFrom = $source->number;
                $this->form = array_merge($this->form, [
                    'client_id' => (string) $source->client_id, 'contact_id' => (string) ($source->contact_id ?? ''),
                    'currency' => $source->currency, 'tax_rate' => (string) (float) $source->tax_rate,
                    'discount' => (string) (float) $source->discount, 'notes' => (string) $source->notes,
                    'place_of_supply' => (string) ($source->place_of_supply ?? ''),
                    'recipient_email' => (string) ($source->recipient_email ?? ''),
                    'bank_account_id' => (string) (BankAccount::whereKey($source->bank_account_id)->value('id') ?? $this->form['bank_account_id']),
                ]);
                $this->items = $source->items->map(fn ($i) => [
                    'description' => $i->description, 'hsn_sac' => (string) $i->hsn_sac, 'quantity' => (string) (float) $i->quantity, 'unit_price' => (string) (float) $i->unit_price,
                ])->all();
            }
        }

        if ($this->items === []) {
            $this->addItem();
        }
    }

    /** Fields that are only used while the form is open: a new client's name, and the "repeat" choice. */
    protected function extras(): array
    {
        return ['new_client_name' => '', 'repeat' => false, 'repeat_frequency' => 'yearly', 'repeat_end' => ''];
    }

    protected function isNewClient(): bool
    {
        return ($this->form['client_id'] ?? '') === self::NEW_CLIENT;
    }

    /** The client picked from the list, if one is. */
    protected function client(): ?Client
    {
        $id = $this->form['client_id'] ?? '';

        return $id !== '' && ! $this->isNewClient() ? Client::find($id) : null;
    }

    public function updatedFormClientId(): void
    {
        $this->form['contact_id'] = '';
        $this->form['new_client_name'] = '';
        $this->form['place_of_supply'] = $this->defaultPlaceOfSupply();
        $this->form['recipient_email'] = $this->defaultEmail();
    }

    /** Choosing a recipient fills in that person's email; it can still be changed for this invoice. */
    public function updatedFormContactId(): void
    {
        $this->form['recipient_email'] = $this->defaultEmail();
    }

    /** The chosen recipient's email, or else the client's billing email, or else the client's main email. */
    protected function defaultEmail(): string
    {
        $client = $this->client();
        $contact = $client && ($this->form['contact_id'] ?? '') !== '' ? ClientContact::where('client_id', $client->id)->find($this->form['contact_id']) : null;

        return (string) ($contact?->email ?: $client?->billing_contact_email ?: $client?->email);
    }

    /** Whether this invoice may be set to repeat: not when it already belongs to a recurring invoice. */
    public function canRepeat(): bool
    {
        return ! $this->invoice?->recurring_invoice_id;
    }

    /** The client's state (or the state in their GSTIN); the company's own state when neither is known. */
    protected function defaultPlaceOfSupply(): string
    {
        if (! Gst::enabled()) {
            return '';
        }
        $client = $this->client();

        return (string) ($client?->state_code ?: Gst::stateFromGstin($client?->tax_id) ?: Gst::companyState());
    }

    public function addItem(): void
    {
        $this->items[] = ['description' => '', 'hsn_sac' => (string) setting('invoice_default_hsn'), 'quantity' => '1', 'unit_price' => ''];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        if ($this->items === []) {
            $this->addItem();
        }
    }

    public function totals(): array
    {
        $subtotal = 0;
        foreach ($this->items as $item) {
            $subtotal += round((float) ($item['quantity'] ?: 0) * (float) ($item['unit_price'] ?: 0), 2);
        }
        $discount = min(max((float) ($this->form['discount'] ?: 0), 0), $subtotal);
        $tax = round(($subtotal - $discount) * (float) ($this->form['tax_rate'] ?: 0) / 100, 2);

        return ['subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'total' => round($subtotal - $discount + $tax, 2),
            'kind' => Gst::kind(Gst::companyState(), ($this->form['place_of_supply'] ?? '') ?: null)]
            + Gst::split($tax, Gst::companyState(), ($this->form['place_of_supply'] ?? '') ?: null);
    }

    public function save()
    {
        abort_if($this->invoice && $this->invoice->fresh()->status !== 'draft', 422, 'Only draft invoices can be edited.');

        $new = $this->isNewClient();
        abort_if($new && Gate::denies('clients.create'), 403);
        $repeat = $this->canRepeat() && ! empty($this->form['repeat']);

        $this->validate([
            'form.number' => ['required', 'string', 'max:40', Rule::unique('invoices', 'number')->ignore($this->invoice?->id)],
            'form.client_id' => $new ? ['required'] : ['required', 'exists:clients,id'],
            // A typed name must not repeat a client already in the list: that one should be picked instead.
            'form.new_client_name' => [Rule::requiredIf($new), 'nullable', 'string', 'max:255', Rule::unique('clients', 'name')],
            'form.recipient_email' => ['nullable', 'email', 'max:255'],
            'form.bank_account_id' => ['nullable', 'exists:bank_accounts,id'],
            'form.repeat_frequency' => [Rule::requiredIf($repeat), Rule::in(array_keys(RecurringInvoice::FREQUENCIES))],
            'form.repeat_end' => ['nullable', 'date', 'after:form.invoice_date'],
            'form.invoice_date' => ['required', 'date'],
            'form.planned_send_date' => ['nullable', 'date'],
            'form.due_date' => ['nullable', 'date', 'after_or_equal:form.invoice_date'],
            'form.currency' => ['required', Rule::in(array_keys(SettingsIndex::CURRENCIES))],
            'form.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'form.discount' => ['nullable', 'numeric', 'min:0'],
            'form.notes' => ['nullable', 'string', 'max:10000'],
            // The recipient must be one of this client's saved contacts.
            'form.contact_id' => ['nullable', Rule::exists('client_contacts', 'id')->where('client_id', $new ? 0 : ($this->form['client_id'] ?: 0))],
            'items' => ['required', 'array', 'min:1'],
            'form.place_of_supply' => [Rule::requiredIf(Gst::enabled()), 'nullable', Rule::in(array_keys(Gst::STATES))],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.hsn_sac' => ['nullable', 'regex:/^[0-9]{4,8}$/'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], ['items.*.hsn_sac.regex' => 'HSN/SAC codes are 4 to 8 digits.', 'form.new_client_name.unique' => 'A client with this name is already in the list. Pick it from the list instead.'], [
            'form.new_client_name' => 'client name', 'form.recipient_email' => 'client email', 'form.bank_account_id' => 'bank account',
            'form.repeat_frequency' => 'how often', 'form.repeat_end' => 'stop after date',
            'form.place_of_supply' => 'place of supply', 'items.*.hsn_sac' => 'HSN/SAC',
            'form.number' => 'invoice number', 'form.client_id' => 'client', 'form.invoice_date' => 'invoice date',
            'form.planned_send_date' => 'planned send date', 'form.due_date' => 'due date', 'form.tax_rate' => 'tax rate',
            'items.*.description' => 'description', 'items.*.quantity' => 'quantity', 'items.*.unit_price' => 'unit price',
        ]);

        $invoice = DB::transaction(function () use ($new, $repeat) {
            if ($new) {
                // Someone not in the list yet: added as a client, so payments and statements work as for anyone else.
                $email = $this->form['recipient_email'] ?: null;
                $client = Client::create(['name' => trim($this->form['new_client_name']), 'email' => $email, 'created_by' => auth()->id()]);
                if ($email) {
                    $client->contacts()->create(['name' => $client->name, 'email' => $email, 'role' => 'primary', 'is_primary' => true]);
                }
                $this->form['client_id'] = (string) $client->id;
            }
            $date = Carbon::parse($this->form['invoice_date']);
            $notes = $this->form['notes'] ?: null;

            $data = [
                'number' => $this->form['number'],
                'client_id' => $this->form['client_id'],
                'invoice_date' => $this->form['invoice_date'],
                'planned_send_date' => $this->form['planned_send_date'] ?: null,
                'due_date' => $this->form['due_date'] ?: null,
                'currency' => $this->form['currency'],
                'tax_rate' => $this->form['tax_rate'] ?: 0,
                'discount' => $this->form['discount'] ?: 0,
                // "{year}", "{next year}" and the like become the real month or year of this invoice.
                'notes' => $notes ? RecurringInvoice::fillPeriod($notes, $date) : null,
                'bank_account_id' => $this->form['bank_account_id'] ?: null,
            ];
            if (Gst::enabled()) {
                // Refreshed on every save of a draft, then frozen once the invoice is sent.
                $client = Client::find($this->form['client_id']);
                $data += [
                    'supplier_state' => Gst::companyState(), 'place_of_supply' => $this->form['place_of_supply'],
                    'client_gstin' => Gst::validGstin($client?->tax_id) ? strtoupper(trim($client->tax_id)) : null,
                ];
            }
            $contact = ($this->form['contact_id'] ?? '') !== '' ? ClientContact::find($this->form['contact_id']) : null;
            $data += ['contact_id' => $contact?->id, 'recipient_name' => $contact?->name, 'recipient_email' => $this->form['recipient_email'] ?: null];

            if ($this->invoice) {
                $invoice = $this->invoice;
                $invoice->update($data);
                $invoice->items()->delete();
            } else {
                $invoice = Invoice::create($data + ['status' => 'draft', 'created_by' => auth()->id()]);
            }

            foreach ($this->items as $index => $item) {
                $invoice->items()->create([
                    'description' => RecurringInvoice::fillPeriod($item['description'], $date),
                    'hsn_sac' => ($item['hsn_sac'] ?? '') !== '' ? $item['hsn_sac'] : null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'amount' => round((float) $item['quantity'] * (float) $item['unit_price'], 2),
                    'sort_order' => $index,
                ]);
            }
            $invoice->recalculateTotals();

            if ($repeat) {
                $this->startRepeating($invoice, $date, $notes);
            }

            return $invoice;
        });

        session()->flash('status', 'Draft invoice '.$invoice->number.' saved.'.($repeat ? ' It will be raised again '.strtolower(RecurringInvoice::FREQUENCIES[$this->form['repeat_frequency']]).', as a draft for you to check.' : ''));

        return $this->redirectRoute('invoices.show', $invoice);
    }

    /**
     * Sets this invoice to repeat: a recurring invoice is created from it, with the lines as they were typed
     * (so "{year}" stays "{year}"), and its next invoice falls one period after this one.
     */
    protected function startRepeating(Invoice $invoice, Carbon $date, ?string $notes): void
    {
        $frequency = $this->form['repeat_frequency'];
        $due = $this->form['due_date'] ?: null;
        $template = RecurringInvoice::create([
            'client_id' => $invoice->client_id, 'bank_account_id' => $invoice->bank_account_id,
            'name' => str($this->items[0]['description'] ?? 'Invoice '.$invoice->number)->limit(250, '')->toString(),
            'frequency' => $frequency,
            'next_date' => $date->copy()->addMonthsNoOverflow(RecurringInvoice::MONTHS[$frequency])->toDateString(),
            'end_date' => $this->form['repeat_end'] ?: null,
            'due_days' => $due ? max(0, (int) $date->diffInDays(Carbon::parse($due))) : (int) setting('invoice_due_days', 15),
            'tax_rate' => $this->form['tax_rate'] ?: 0, 'notes' => $notes,
            'last_generated_on' => $date->toDateString(), 'created_by' => auth()->id(),
        ]);
        foreach ($this->items as $position => $item) {
            $template->items()->create([
                'description' => trim($item['description']), 'hsn_sac' => ($item['hsn_sac'] ?? '') !== '' ? $item['hsn_sac'] : null,
                'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'], 'sort_order' => $position,
            ]);
        }
        $invoice->forceFill(['recurring_invoice_id' => $template->id])->saveQuietly();
    }

    public function render()
    {
        $date = rescue(fn () => Carbon::parse($this->form['invoice_date'] ?: 'today'), today_local(), false);
        $months = RecurringInvoice::MONTHS[$this->form['repeat_frequency'] ?? 'yearly'] ?? 12;

        return view('livewire.invoices.form', [
            'periodExample' => RecurringInvoice::fillPeriod('{year}-{next year}', $date),
            'nextRepeat' => fmt_date($date->copy()->addMonthsNoOverflow($months)),
            'clients' => Client::query()->where(fn ($q) => $q->whereNull('archived_at')
                ->when($this->client()?->id, fn ($q, $id) => $q->orWhere('id', $id)))->orderBy('name')->get(['id', 'name']),
            'contacts' => $this->client() ? ClientContact::where('client_id', $this->form['client_id'])->orderByDesc('is_primary')->orderBy('name')->get() : collect(),
            'banks' => BankAccount::orderByDesc('is_default')->orderBy('label')->get(),
            'canAddClient' => Gate::allows('clients.create'),
            'canRepeat' => $this->canRepeat(),
            'totals' => $this->totals(),
        ])->title($this->invoice ? 'Edit '.$this->invoice->number : 'New Invoice');
    }
}
