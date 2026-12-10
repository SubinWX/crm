<?php

namespace App\Livewire\Office;

use App\Models\OfficialDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Office → Official Documents: the company's own papers. Super Admins add, change and delete them and
 * choose which ones Admins may also open. Admins only read the shared ones; staff cannot open the page.
 */
#[Title('Official Documents')]
class OfficialDocuments extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public $file;

    /** Route rules do not run on later Livewire requests, so the check is repeated on every one. */
    public function booted(): void
    {
        abort_unless(OfficialDocument::openTo(auth()->user()), 403);
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'category'], true)) {
            $this->resetPage();
        }
    }

    public function edit(?int $id = null): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $this->resetValidation();
        $this->reset('file');
        $document = $id ? OfficialDocument::findOrFail($id) : null;
        $this->editingId = $document?->id;
        $this->form = [
            'name' => $document->name ?? '', 'category' => $document->category ?? '', 'note' => $document->note ?? '',
            'shared_with_admins' => $document->shared_with_admins ?? false,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $document = $this->editingId ? OfficialDocument::findOrFail($this->editingId) : null;
        $this->validate([
            'form.name' => ['required', 'string', 'max:255'],
            'form.category' => ['required', Rule::in(array_keys(OfficialDocument::CATEGORIES))],
            'form.note' => ['nullable', 'string', 'max:500'],
            'form.shared_with_admins' => ['boolean'],
            'file' => [$document ? 'nullable' : 'required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv,txt'],
        ], ['file.mimes' => 'Upload a PDF, image, Word, Excel, CSV or text file.', 'file.max' => 'The file may be up to 20 MB.'],
            ['form.name' => 'document name', 'form.category' => 'category', 'form.note' => 'note']);

        $data = [
            'name' => trim($this->form['name']), 'category' => $this->form['category'], 'note' => trim((string) $this->form['note']) ?: null,
            'shared_with_admins' => (bool) $this->form['shared_with_admins'],
        ];
        if ($this->file) {
            $old = $document?->path;
            $data += [
                'path' => $this->file->store(OfficialDocument::FOLDER, 'local'), 'original_name' => $this->file->getClientOriginalName(),
                'mime' => $this->file->getMimeType(), 'size' => $this->file->getSize(),
            ];
        }
        $document ? $document->update($data) : OfficialDocument::create($data + ['added_by' => auth()->id()]);
        if (! empty($old)) {
            Storage::disk('local')->delete($old);
        }

        $this->closeModal();
        $this->dispatch('toast', message: $document ? 'Document updated.' : 'Document uploaded.');
    }

    /** One click on the list: share with Admins, or take it back. */
    public function toggleShare(int $id): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $document = OfficialDocument::findOrFail($id);
        $document->update(['shared_with_admins' => ! $document->shared_with_admins]);
        $this->dispatch('toast', message: $document->shared_with_admins ? 'Shared with Admins.' : 'Now for Super Admins only.');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $document = OfficialDocument::findOrFail($id);
        Storage::disk('local')->delete($document->path);
        $document->delete();
        $this->dispatch('toast', message: 'Document deleted.');
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->reset('file');
    }

    public function render()
    {
        $me = auth()->user();

        return view('livewire.office.official-documents', [
            'documents' => OfficialDocument::query()->visibleTo($me)->with('addedBy')
                ->when(isset(OfficialDocument::CATEGORIES[$this->category]), fn ($q) => $q->where('category', $this->category))
                ->when($this->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('original_name', 'like', "%{$s}%")->orWhere('note', 'like', "%{$s}%")))
                ->orderBy('name')->paginate(25),
            'canManage' => $me->isSuperAdmin(),
        ]);
    }
}
