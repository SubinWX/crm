{{-- Files attached to an announcement or policy, as download links. Draws nothing when there are none. --}}
@if ($files->isNotEmpty())
    <div class="flex flex-wrap gap-2 border-t border-stone-100 px-4 py-3 sm:px-5">
        @foreach ($files as $file)
            <a href="{{ route('office-files.download', $file) }}" class="inline-flex max-w-full items-center gap-2 rounded-md border border-stone-200 bg-stone-50 px-3 py-1.5 text-sm text-stone-700 hover:border-stone-300 hover:bg-stone-100" title="Download {{ $file->original_name }}">
                <x-icon name="download" class="size-4 shrink-0 text-stone-500" />
                <span class="truncate">{{ $file->original_name }}</span>
                <span class="shrink-0 text-xs text-stone-500">{{ $file->sizeLabel() }}</span>
            </a>
        @endforeach
    </div>
@endif
