<div>
    <x-page-header title="Official Documents" :subtitle="$canManage ? 'The company’s own papers. Only Super Admins see them, unless you share a document with Admins.' : 'Company papers that a Super Admin has shared with Admins.'">
        @if ($canManage) <button type="button" class="btn-primary" wire:click="edit"><x-icon name="plus" /> Add official document</button> @endif
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-field label="Category">
            <select class="input w-56" wire:model.live="category">
                <option value="">All</option>
                @foreach (\App\Models\OfficialDocument::CATEGORIES as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
            </select>
        </x-field>
        @if ($category || $search) <button type="button" class="btn-ghost" wire:click="$set('category', ''); $set('search', '')">Clear</button> @endif
        <div class="relative ml-auto w-full sm:w-72">
            <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 size-4 text-stone-400" />
            <input class="input pl-9" type="search" placeholder="Search" wire:model.live.debounce.300ms="search" aria-label="Search official documents">
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr>
                    <th>Document name</th>
                    <th>Category</th>
                    @if ($canManage) <th>Who can open it</th> @endif
                    <th>Added</th>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse ($documents as $doc)
                        <tr wire:key="official-{{ $doc->id }}">
                            <td>
                                <a href="{{ route('official-documents.download', $doc) }}" class="font-medium text-stone-900 hover:underline">{{ $doc->name }}</a>
                                <p class="text-xs text-stone-500">{{ $doc->extension() }} · {{ $doc->sizeLabel() }}</p>
                                @if ($doc->note) <p class="mt-0.5 max-w-md text-xs text-stone-600">{{ $doc->note }}</p> @endif
                            </td>
                            <td>{{ \App\Models\OfficialDocument::CATEGORIES[$doc->category] ?? $doc->category }}</td>
                            @if ($canManage)
                                <td>
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-stone-700">
                                        <input type="checkbox" @checked($doc->shared_with_admins) wire:click="toggleShare({{ $doc->id }})" aria-label="Share {{ $doc->name }} with Admins">
                                        @if ($doc->shared_with_admins) <span class="badge-blue">Super Admins and Admins</span> @else <span class="badge-gray">Super Admins only</span> @endif
                                    </label>
                                </td>
                            @endif
                            <td class="whitespace-nowrap">{{ fmt_date($doc->created_at) }}@if ($doc->addedBy) <span class="block text-xs text-stone-500">by {{ $doc->added_by === auth()->id() ? 'you' : $doc->addedBy->name }}</span>@endif</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('official-documents.download', $doc) }}" class="btn-ghost btn-sm"><x-icon name="download" /> Download</a>
                                @if ($canManage)
                                    <button type="button" class="btn-ghost btn-sm" wire:click="edit({{ $doc->id }})">Edit</button>
                                    <button type="button" class="btn-ghost btn-sm text-red-700" wire:click="delete({{ $doc->id }})" wire:confirm="Delete “{{ $doc->name }}”? The file is removed and this cannot be undone.">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 5 : 4 }}" class="!py-14 text-center">
                            <p class="text-sm font-semibold text-stone-900">No official documents found</p>
                            <p class="mt-1 text-sm text-stone-500">{{ $canManage ? 'Add the company registration, licences, tax papers and agreements here.' : 'Nothing has been shared with Admins yet.' }}</p>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $documents->links() }}</div>

    @if ($showForm)
        <x-modal :title="$editingId ? 'Edit official document' : 'Add official document'" size="max-w-xl">
            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <x-field label="Document name" name="form.name" required><input class="input" type="text" wire:model="form.name" placeholder="e.g. GST certificate"></x-field>
                <x-field label="Category" name="form.category" required>
                    <select class="input" wire:model="form.category">
                        <option value="">Select…</option>
                        @foreach (\App\Models\OfficialDocument::CATEGORIES as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Note" name="form.note" class="sm:col-span-2" hint="Optional. For example the number on the document or its renewal date."><input class="input" type="text" wire:model="form.note" maxlength="500"></x-field>
                <x-field label="{{ $editingId ? 'Replace the file' : 'File' }}" name="file" :required="! $editingId" hint="PDF, image, Word, Excel, CSV or text. Up to 20 MB.{{ $editingId ? ' Leave empty to keep the current file.' : '' }}" class="sm:col-span-2">
                    <input type="file" class="input" wire:model="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt">
                    <p wire:loading wire:target="file" class="mt-1 text-xs text-stone-500">Uploading…</p>
                </x-field>
                <label class="flex items-start gap-2 text-sm text-stone-700 sm:col-span-2">
                    <input type="checkbox" class="mt-0.5" wire:model="form.shared_with_admins">
                    <span>Share with Admins. <span class="text-stone-500">Leave unticked to keep it for Super Admins only.</span></span>
                </label>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" class="btn-secondary" wire:click="closeModal">Cancel</button>
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="file,save">{{ $editingId ? 'Save changes' : 'Upload' }}</button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
