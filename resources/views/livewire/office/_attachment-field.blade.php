{{--
    "Files" field of the announcement and policy forms.
    $existing: files already attached to the record being edited (empty for a new one).
--}}
<x-field label="Files" name="uploads" hint="Optional. PDF, Word, Excel, PowerPoint, text or image files, up to {{ \App\Models\OfficeAttachment::MAX_KB / 1024 }} MB each. You can pick several at once.">
    <input type="file" class="input" wire:model="uploads" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.png,.jpg,.jpeg,.webp" aria-label="Attach files">
    <p wire:loading wire:target="uploads" class="mt-1 text-xs text-stone-500">Uploading…</p>
    @foreach ($errors->get('uploads.*') as $messages) <p class="field-error">{{ $messages[0] }}</p> @endforeach

    @if (count((array) $uploads) || count($existing))
        <ul class="mt-2 divide-y divide-stone-100 rounded-md border border-stone-200 text-sm">
            @foreach ($existing as $file)
                @php $going = in_array($file->id, $removeFiles, true); @endphp
                <li class="flex items-center gap-3 px-3 py-2" wire:key="file-{{ $file->id }}">
                    <x-icon name="document" class="size-4 shrink-0 text-stone-400" />
                    <span @class(['min-w-0 flex-1 truncate', 'text-stone-400 line-through' => $going])>{{ $file->original_name }}</span>
                    <span class="shrink-0 text-xs text-stone-500">{{ $going ? 'Will be removed on save' : $file->sizeLabel() }}</span>
                    <button type="button" @class(['btn-ghost btn-sm', 'text-red-700' => ! $going]) wire:click="toggleRemoveFile({{ $file->id }})">{{ $going ? 'Keep' : 'Remove' }}</button>
                </li>
            @endforeach
            @foreach ((array) $uploads as $i => $upload)
                <li class="flex items-center gap-3 px-3 py-2" wire:key="upload-{{ $i }}">
                    <x-icon name="document" class="size-4 shrink-0 text-brand-600" />
                    <span class="min-w-0 flex-1 truncate">{{ $upload->getClientOriginalName() }}</span>
                    <span class="shrink-0 text-xs text-brand-700">New</span>
                    <button type="button" class="btn-ghost btn-sm text-red-700" wire:click="removeUpload({{ $i }})">Remove</button>
                </li>
            @endforeach
        </ul>
    @endif
</x-field>
