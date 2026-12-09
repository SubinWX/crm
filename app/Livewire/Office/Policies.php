<?php

namespace App\Livewire\Office;

use App\Livewire\Concerns\ManagesOfficeAttachments;
use App\Models\Policy;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Office → Rules & Policies: the company's rules, read by everyone and written by Super Admins. */
#[Title('Rules & Policies')]
class Policies extends Component
{
    use ManagesOfficeAttachments, WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = ['title' => '', 'body' => '', 'sort_order' => '1', 'visible_to_all' => true];

    public function edit(?int $id = null): void
    {
        Gate::authorize('admin');
        $this->resetValidation();
        $this->resetAttachments();
        $policy = $id ? Policy::findOrFail($id) : null;
        $this->editingId = $policy?->id;
        $this->form = ['title' => $policy->title ?? '', 'body' => $policy->body ?? '', 'sort_order' => (string) ($policy->sort_order ?? ((int) Policy::max('sort_order') + 1)), 'visible_to_all' => $policy->visible_to_all ?? true];
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('admin');
        $policy = $this->editingId ? Policy::findOrFail($this->editingId) : null;
        $kept = $this->keptCount($policy);
        // A policy needs something to read: its text, a file, or both.
        $hasFile = $kept > 0 || count((array) $this->uploads) > 0;

        $this->validate([
            'form.title' => ['required', 'string', 'max:255'],
            'form.body' => [$hasFile ? 'nullable' : 'required', 'string', 'max:60000'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'form.visible_to_all' => ['boolean'],
        ] + $this->attachmentRules($kept), ['form.body.required' => 'Write the policy text, attach a file, or do both.'] + $this->attachmentMessages(), ['form.title' => 'title', 'form.body' => 'text', 'form.sort_order' => 'position']);

        $data = ['title' => trim($this->form['title']), 'body' => $this->form['body'] ?: null, 'sort_order' => (int) $this->form['sort_order'], 'visible_to_all' => (bool) ($this->form['visible_to_all'] ?? true), 'updated_by' => auth()->id()];
        $policy ? $policy->update($data) : $policy = Policy::create($data);
        $this->saveAttachments($policy);

        $this->closeModal();
        $this->dispatch('toast', message: 'Policy saved.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('admin');
        Policy::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'Policy deleted.');
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetAttachments();
    }

    public function render()
    {
        return view('livewire.office.policies', [
            'policies' => Policy::readableBy(auth()->user())->with('attachments')->orderBy('sort_order')->orderBy('id')->get(),
            'canManage' => Gate::allows('admin'),
            'existing' => $this->editingId ? Policy::find($this->editingId)?->attachments ?? collect() : collect(),
        ]);
    }
}
