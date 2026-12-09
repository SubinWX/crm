<div>
    <x-page-header title="Letter Pad" subtitle="Your agency's letter page as a PDF. Pick a design, then download it blank or with a letter typed on it.">
        <button type="button" class="btn-primary" wire:click="download" wire:loading.attr="disabled" wire:target="download"><x-icon name="download" /> Download blank PDF</button>
    </x-page-header>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,30rem)]">
        <div class="space-y-5">
            {{-- Designs --}}
            <section class="card">
                <div class="card-header"><h2 class="card-title">Design</h2><span class="text-xs text-stone-500">A4 size · {{ count(\App\Support\Letterhead::DESIGNS) }} designs</span></div>
                <div class="grid grid-cols-2 gap-3 p-4 lg:grid-cols-4">
                    @foreach (\App\Support\Letterhead::DESIGNS as $key => [$label, $about])
                        <button type="button" wire:click="choose('{{ $key }}')" wire:key="design-{{ $key }}" aria-pressed="{{ $design === $key ? 'true' : 'false' }}"
                                @class(['rounded-lg border p-2 text-left transition', 'border-brand-500 bg-brand-50 ring-2 ring-brand-200' => $design === $key, 'border-stone-300 bg-white hover:border-stone-400' => $design !== $key])>
                            <span class="block overflow-hidden rounded border border-stone-200 bg-white" style="aspect-ratio: 210 / 297;">
                                <img src="{{ \App\Support\Letterhead::artworkDataUri($key, $thumbPrimary, $thumbSecondary) }}" alt="" class="h-full w-full">
                            </span>
                            <span class="mt-2 block text-sm font-semibold text-stone-900">{{ $label }}</span>
                            <span class="mt-0.5 block text-xs text-stone-500">{{ $about }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            <div>
                @if ($canCustomise)
                    <div class="mb-5 flex gap-6 overflow-x-auto border-b border-stone-200" role="tablist">
                        @foreach (['letter' => 'Write a letter', 'customise' => 'Customise'] as $key => $label)
                            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" @class(['tab', 'tab-active' => $tab === $key]) wire:click="setTab('{{ $key }}')">{{ $label }}</button>
                        @endforeach
                    </div>
                @endif

                @if ($tab === 'customise' && $canCustomise)
                    {{-- Customise: what is printed on every letter pad --}}
                    <form wire:submit="save" class="card">
                        <div class="card-header"><h2 class="card-title">Details and colours</h2><span class="text-xs text-stone-500">Used by everyone on the team</span></div>
                        <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2">
                            <x-field label="Company name" name="form.company_name" hint="Empty = “{{ setting('company_name', config('app.name')) }}” from Settings. Shown when there is no logo, and beside it on some designs."><input class="input" type="text" wire:model="form.company_name" maxlength="80"></x-field>
                            <x-field label="Tagline" name="form.tagline" hint="A short line such as “Your trusted digital partner”. Optional."><input class="input" type="text" wire:model="form.tagline" maxlength="80"></x-field>
                            <x-field label="Phone" name="form.phone" hint="Empty = the company phone from Settings."><input class="input" type="text" wire:model="form.phone" maxlength="60" placeholder="{{ setting('company_phone') }}"></x-field>
                            <x-field label="Email" name="form.email" hint="Empty = the company email from Settings."><input class="input" type="email" wire:model="form.email" maxlength="120" placeholder="{{ setting('company_email') }}"></x-field>
                            <x-field label="Website" name="form.website"><input class="input" type="text" wire:model="form.website" maxlength="120" placeholder="www.yourcompany.com"></x-field>
                            <x-field label="Show the logo" name="form.show_logo" hint="The logo from PDF Settings (or Branding). Choose No to print the company name instead.">
                                <select class="input" wire:model="form.show_logo"><option value="1">Yes</option><option value="0">No, use the company name</option></select>
                            </x-field>
                            <x-field label="Address" name="form.address" class="md:col-span-2" hint="One line prints best. Empty = the company address from Settings."><input class="input" type="text" wire:model="form.address" maxlength="200"></x-field>

                            @foreach (['primary_color' => ['Main colour', $defaultPrimary, 'your brand colour'], 'secondary_color' => ['Second colour', $defaultSecondary, 'dark slate']] as $field => [$label, $fallback, $fallbackName])
                                <x-field :label="$label" :name="'form.'.$field" :hint="$form[$field] === '' ? 'Using '.$fallbackName.'.' : 'Reset goes back to '.$fallbackName.'.'">
                                    <div class="flex items-center gap-3">
                                        <input type="color" class="h-10 w-16 cursor-pointer rounded-md border border-stone-300 bg-white p-1" value="{{ $form[$field] !== '' ? $form[$field] : $fallback }}"
                                               wire:change="$set('form.{{ $field }}', $event.target.value)" wire:key="{{ $field }}-{{ $form[$field] }}" aria-label="{{ $label }}">
                                        <span class="font-mono text-sm text-stone-600">{{ $form[$field] !== '' ? $form[$field] : $fallback }}</span>
                                        @if ($form[$field] !== '') <button type="button" class="btn-ghost btn-sm" wire:click="resetColour('{{ $field }}')">Reset</button> @endif
                                    </div>
                                </x-field>
                            @endforeach

                            <p class="rounded-md bg-stone-50 p-3 text-sm text-stone-600 md:col-span-2">
                                Saving also makes <strong>{{ \App\Support\Letterhead::DESIGNS[$design][0] }}</strong> (the design selected above) the one everybody starts with.
                                The logo itself is changed in <a class="link" href="{{ route('settings.pdf') }}">Administration → PDF Settings</a>.
                            </p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-stone-200 px-4 py-3">
                            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">Save and update preview</button>
                        </div>
                    </form>
                @else
                    {{-- A letter typed onto the letter pad --}}
                    <section class="card">
                        <div class="card-header"><h2 class="card-title">Write a letter (optional)</h2><span class="text-xs text-stone-500">Leave empty for a blank letter pad</span></div>
                        <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2">
                            <x-field label="Date" name="letter.date">
                                <div class="flex gap-2"><input class="input" type="text" wire:model="letter.date" maxlength="60" placeholder="{{ today_local()->format('j F Y') }}"><button type="button" class="btn-secondary shrink-0" wire:click="fillToday">Today</button></div>
                            </x-field>
                            <x-field label="Subject" name="letter.subject"><input class="input" type="text" wire:model="letter.subject" maxlength="200" placeholder="Subject: Website renewal"></x-field>
                            <x-field label="To" name="letter.recipient" class="md:col-span-2" hint="Name and address of the person you are writing to, one line each."><textarea class="input" rows="3" wire:model="letter.recipient" maxlength="600"></textarea></x-field>
                            <x-field label="Letter" name="letter.body" class="md:col-span-2" hint="Use the buttons for bold, italic, headings, bullet or numbered lists and links. A long letter continues on a second page with the same design.">
                                <x-editor model="letter.body" :value="$letter['body'] ?? ''" min-height="16rem" placeholder="Dear …," label="Letter text" />
                            </x-field>
                            <x-field label="Sign-off" name="letter.closing" class="md:col-span-2" hint="For example: Yours sincerely, then your name and role on the next lines."><textarea class="input" rows="3" wire:model="letter.closing" maxlength="300"></textarea></x-field>
                        </div>
                        <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 px-4 py-3">
                            <button type="button" class="btn-ghost" wire:click="clearLetter">Clear</button>
                            <button type="button" class="btn-secondary" wire:click="preview" wire:loading.attr="disabled" wire:target="preview">Update preview</button>
                            <button type="button" class="btn-primary" wire:click="download(true)" wire:loading.attr="disabled" wire:target="download"><x-icon name="download" /> Download letter PDF</button>
                        </div>
                        <p class="border-t border-stone-100 px-4 py-2 text-xs text-stone-500">The letter is not stored in the CRM. Download the PDF to keep it.@unless ($canCustomise) A Super Admin sets the details and colours printed on the letter pad.@endunless</p>
                    </section>
                @endif
            </div>
        </div>

        {{-- Preview --}}
        <section class="card self-start xl:sticky xl:top-20">
            <div class="card-header">
                <h2 class="card-title">Preview: {{ \App\Support\Letterhead::DESIGNS[$design][0] }}</h2>
                <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="link text-sm">Open full size</a>
            </div>
            <div class="bg-stone-100 p-3">
                <iframe src="{{ $previewUrl }}#toolbar=0&navpanes=0&view=FitH" title="Letter pad preview" wire:key="preview-{{ $design }}-{{ $version }}" class="w-full rounded border border-stone-300 bg-white" style="aspect-ratio: 210 / 297;"></iframe>
            </div>
            <p class="border-t border-stone-100 px-4 py-2 text-xs text-stone-500">This is the real PDF. If your browser does not show it here, use “Open full size”.</p>
        </section>
    </div>
</div>
