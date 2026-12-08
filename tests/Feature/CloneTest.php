<?php

namespace Tests\Feature;

use App\Livewire\Careers\Manage;
use App\Livewire\Invoices\Form as InvoiceForm;
use App\Livewire\Quotes\Form as QuoteForm;
use App\Livewire\Tasks\Index as Tasks;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\JobVacancy;
use App\Models\Quote;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** "Clone" on invoices, quotes, tasks and job vacancies: a new, editable copy; the original is left alone. */
class CloneTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-08 06:00:00');
        $this->admin = User::factory()->superAdmin()->create();
        $this->client = Client::create(['name' => 'Kerala Traders', 'email' => 'accounts@kerala.test']);
    }

    public function test_an_invoice_can_be_cloned_into_a_new_draft(): void
    {
        $original = Invoice::create(['number' => 'INV-OLD-1', 'client_id' => $this->client->id, 'invoice_date' => '2026-01-10', 'due_date' => '2026-01-25', 'status' => 'sent', 'currency' => 'INR', 'tax_rate' => 18, 'discount' => 50, 'notes' => 'Hosting for the year', 'recipient_email' => 'owner@kerala.test']);
        $original->items()->create(['description' => 'Website hosting', 'quantity' => 1, 'unit_price' => 6000, 'amount' => 6000]);
        $original->items()->create(['description' => 'Domain renewal', 'quantity' => 2, 'unit_price' => 900, 'amount' => 1800]);

        $this->actingAs($this->admin)->get(route('invoices.index'))->assertOk()->assertSee(route('invoices.create', ['copy' => $original->id]), false);
        $this->get(route('invoices.show', $original))->assertOk()->assertSee('Clone');

        $form = Livewire::withQueryParams(['copy' => $original->id])->actingAs($this->admin)->test(InvoiceForm::class)
            ->assertSee('This is a copy of')->assertSet('copiedFrom', 'INV-OLD-1')
            ->assertSet('form.client_id', (string) $this->client->id)->assertSet('form.notes', 'Hosting for the year')->assertSet('form.recipient_email', 'owner@kerala.test')
            ->assertSet('form.invoice_date', '2026-12-08')->assertSet('items.1.description', 'Domain renewal')->assertSet('items.1.quantity', '2');
        $this->assertNotSame('INV-OLD-1', $form->get('form.number'));

        // Nothing exists until it is saved; then it is a separate draft and the original is untouched.
        $this->assertSame(1, Invoice::count());
        $form->set('items.0.unit_price', '7000')->call('save')->assertHasNoErrors();
        $copy = Invoice::where('id', '!=', $original->id)->sole();
        $this->assertSame('draft', $copy->status);
        $this->assertSame(['Website hosting', 'Domain renewal'], $copy->items->pluck('description')->all());
        $this->assertEquals(7000, $copy->items->first()->unit_price);
        $this->assertSame('sent', $original->fresh()->status);
        $this->assertEquals(6000, $original->items()->first()->unit_price);

        // Staff without finance access cannot open it.
        Livewire::withQueryParams(['copy' => $original->id])->actingAs(User::factory()->create())->test(InvoiceForm::class)->assertForbidden();
    }

    public function test_a_quote_can_be_cloned_with_its_sections_and_items(): void
    {
        $original = Quote::create(['number' => 'QUO-OLD-1', 'client_id' => $this->client->id, 'title' => 'Website redesign', 'issue_date' => '2026-06-01', 'status' => 'accepted', 'recipient_name' => 'Anil', 'recipient_email' => 'anil@kerala.test', 'currency' => 'INR']);
        $original->sections()->create(['title' => 'Scope', 'body' => 'Five pages and a blog.', 'sort_order' => 1]);
        $original->items()->create(['name' => 'Design', 'quantity' => 1, 'unit_price' => 40000, 'billing_frequency' => 'one_time', 'sort_order' => 1]);

        $this->actingAs($this->admin)->get(route('quotes.index'))->assertOk()->assertSee(route('quotes.create', ['copy' => $original->id]), false);

        $form = Livewire::withQueryParams(['copy' => $original->id])->actingAs($this->admin)->test(QuoteForm::class)
            ->assertSet('copiedFrom', 'QUO-OLD-1')->assertSet('form.title', 'Website redesign')->assertSet('client_id', (string) $this->client->id)
            ->assertSet('form.recipient_name', 'Anil')->assertSet('form.issue_date', '2026-12-08')
            ->assertSet('sections.0.title', 'Scope')->assertSet('sections.0.id', null)->assertSet('items.0.name', 'Design')->assertSet('items.0.id', null);
        $this->assertNotSame('QUO-OLD-1', $form->get('form.number'));

        $form->set('form.title', 'Website redesign: phase 2')->call('save')->assertHasNoErrors();
        $copy = Quote::where('id', '!=', $original->id)->sole();
        $this->assertSame(['draft', 'Website redesign: phase 2'], [$copy->status, $copy->title]);
        $this->assertSame('Scope', $copy->sections()->sole()->title);
        $this->assertSame('Design', $copy->items()->sole()->name);
        // The original keeps its own content and status.
        $this->assertSame(['accepted', 'Website redesign'], [$original->fresh()->status, $original->fresh()->title]);
        $this->assertSame(1, $original->sections()->count());
        $this->assertSame(1, $original->items()->count());
    }

    public function test_a_task_can_be_cloned(): void
    {
        $staff = User::factory()->create();
        $task = Task::create(['title' => 'Send monthly report', 'client_id' => $this->client->id, 'status' => 'done', 'due_date' => '2026-12-05', 'notes' => 'Include traffic numbers']);
        $task->assignTo([$staff->id]);

        Livewire::actingAs($this->admin)->test(Tasks::class)->set('status', 'all')->assertSee('Clone')
            ->call('copy', $task->id)->assertSet('copying', true)->assertSet('editingId', null)->assertSee('Clone task')
            ->assertSet('form.title', 'Send monthly report')->assertSet('form.status', 'todo')->assertSet('form.notes', 'Include traffic numbers')->assertSet('assignees', [(string) $staff->id])
            ->set('form.due_date', '2027-01-05')->call('save')->assertHasNoErrors();

        $copy = Task::where('id', '!=', $task->id)->sole();
        $this->assertSame(['Send monthly report', 'todo', '2027-01-05'], [$copy->title, $copy->status, $copy->due_date->format('Y-m-d')]);
        $this->assertSame([$staff->id], $copy->assignees()->pluck('users.id')->all());
        $this->assertSame(['done', '2026-12-05'], [$task->fresh()->status, $task->fresh()->due_date->format('Y-m-d')]);

        // Someone who may only view tasks cannot clone one.
        $viewer = User::factory()->create(['role' => User::ROLE_STAFF, 'permissions' => ['tasks.view']]);
        Livewire::actingAs($viewer)->test(Tasks::class)->call('copy', $task->id)->assertForbidden();
    }

    public function test_a_job_vacancy_can_be_cloned_as_a_draft(): void
    {
        $vacancy = JobVacancy::create(['title' => 'Laravel Developer', 'slug' => 'laravel-developer', 'status' => 'open', 'location' => 'Wayanad', 'description' => 'Build client web applications.', 'closes_on' => '2027-01-31']);

        Livewire::actingAs($this->admin)->test(Manage::class, ['tab' => 'vacancies'])->assertSee('Clone')
            ->call('copyVacancy', $vacancy->id)->assertSet('copyingVacancy', true)->assertSet('editingVacancyId', null)->assertSee('Clone vacancy')
            ->assertSet('form.title', 'Laravel Developer (copy)')->assertSet('form.status', 'draft')->assertSet('form.location', 'Wayanad')->assertSet('form.closes_on', '')
            ->set('form.title', 'Senior Laravel Developer')->call('saveVacancy')->assertHasNoErrors();

        $copy = JobVacancy::where('id', '!=', $vacancy->id)->sole();
        $this->assertSame(['Senior Laravel Developer', 'draft', 'Wayanad'], [$copy->title, $copy->status, $copy->location]);
        $this->assertNotSame($vacancy->slug, $copy->slug);
        $this->assertSame(['Laravel Developer', 'open'], [$vacancy->fresh()->title, $vacancy->fresh()->status]);
        // A draft is not shown on the public careers page.
        auth()->logout();
        $this->get('/careers')->assertOk()->assertSee('Laravel Developer')->assertDontSee('Senior Laravel Developer');
    }
}
