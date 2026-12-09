<div>
    <x-page-header :title="$design->name().' Settings'" subtitle="{{ $page === 'careers' ? 'The banner at the top, the moving strip of client logos and the call-to-action banner above the footer.' : 'The banner at the top of this page and the call-to-action band above its footer.' }}">
        <a href="{{ $design->url() }}" target="_blank" rel="noopener" class="btn-secondary">View page</a>
        <button type="submit" form="page-settings-form" class="btn-primary" wire:loading.attr="disabled" wire:target="save,banner,ctaImage">Save changes</button>
    </x-page-header>

    <p class="mb-5 max-w-4xl rounded-md bg-stone-50 p-3 text-sm text-stone-600">
        The logo, the header link and button, the footer and the social media links are shared by all public pages.
        @can('admin') Change them in <a class="link" href="{{ route('settings.public-pages') }}">Administration → Public Pages</a>. @else A Super Admin changes them in Administration → Public Pages. @endcan
    </p>

    <form id="page-settings-form" wire:submit="save" class="max-w-4xl space-y-5">
        {{-- Banner --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Banner (top of the page)</h2></div>
            <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2">
                <x-field label="Background image" name="banner" class="md:col-span-2" hint="JPG, PNG or WebP, up to 4 MB. A wide photo (about 1920 × 600) works best. Without one, the banner uses your brand colour.">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="h-20 w-56 overflow-hidden rounded-md border border-stone-200 bg-brand-700">
                            @if ($banner && ! $errors->has('banner') && $banner->isPreviewable()) <img src="{{ $banner->temporaryUrl() }}" alt="New banner preview" class="h-full w-full object-cover">
                            @elseif ($bannerUrl) <img src="{{ $bannerUrl }}" alt="Current banner" class="h-full w-full object-cover"> @endif
                        </div>
                        <input type="file" class="input max-w-xs" wire:model="banner" accept=".png,.jpg,.jpeg,.webp" aria-label="Banner image">
                        @if ($bannerUrl) <button type="button" class="btn-ghost btn-sm text-red-700" wire:click="removeBanner" wire:confirm="Remove the banner image?">Remove</button> @endif
                        <span wire:loading wire:target="banner" class="text-xs text-stone-500">Uploading…</span>
                    </div>
                </x-field>
                <x-field label="Heading" name="form.banner_heading" hint="Empty = “{{ $design->default('banner_heading') }}”."><input class="input" type="text" wire:model="form.banner_heading" maxlength="80"></x-field>
                <x-field label="Small line beside the logo" name="form.tagline" hint="Clear it to hide the line."><input class="input" type="text" wire:model="form.tagline" maxlength="60"></x-field>
                <x-field label="Short description" name="form.banner_text" class="md:col-span-2" hint="Clear it to show the heading only."><textarea class="input" rows="2" wire:model="form.banner_text" maxlength="300"></textarea></x-field>
                <x-field label="Text alignment" name="form.banner_align">
                    <select class="input" wire:model="form.banner_align">
                        @foreach (\App\Support\PublicPage::ALIGNMENTS as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Banner height" name="form.banner_height">
                    <select class="input" wire:model="form.banner_height">
                        @foreach (\App\Support\PublicPage::HEIGHTS as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Darken the image: {{ $form['banner_overlay'] }}%" name="form.banner_overlay" class="md:col-span-2" hint="Higher makes the white text easier to read over a bright photo.">
                    <input type="range" min="0" max="90" step="5" class="w-full max-w-md accent-brand-600" wire:model.live="form.banner_overlay" aria-label="Darken the banner image">
                </x-field>
            </div>
        </section>

        {{-- Client logos --}}
        @if ($page === 'careers')
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Client logos (moving strip)</h2>
                    <span class="{{ $form['logos_show'] !== 'off' && $logos ? 'badge-green' : 'badge-gray' }}">{{ $form['logos_show'] === 'off' ? 'Hidden' : ($logos ? count($logos).' '.Str::plural('logo', count($logos)) : 'No logos yet') }}</span>
                </div>
                <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2">
                    <p class="text-sm text-stone-600 md:col-span-2">A strip of your clients' logos that slides across the page without stopping, just above the footer.</p>
                    <x-field label="Show the strip" name="form.logos_show">
                        <select class="input" wire:model.live="form.logos_show">
                            @foreach (\App\Support\PublicPage::LOGO_PLACES as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                        </select>
                    </x-field>
                    <x-field label="Heading above the logos" name="form.logos_heading" hint="Clear it to show the logos only."><input class="input" type="text" wire:model="form.logos_heading" maxlength="80"></x-field>
                    <x-field label="Speed" name="form.logos_speed">
                        <select class="input" wire:model="form.logos_speed">
                            @foreach (\App\Support\PublicPage::LOGO_SPEEDS as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                        </select>
                    </x-field>
                    <x-field label="Logo colours" name="form.logos_colour">
                        <select class="input" wire:model="form.logos_colour">
                            @foreach (\App\Support\PublicPage::LOGO_COLOURS as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                        </select>
                    </x-field>

                    <div class="md:col-span-2">
                        <p class="label">Add logos</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="file" class="input max-w-sm" wire:model="newLogos" multiple accept=".png,.jpg,.jpeg,.webp,.svg" aria-label="Add client logos">
                            <span wire:loading wire:target="newLogos" class="text-xs text-stone-500">Uploading…</span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">PNG, JPG, WebP or SVG, up to 1 MB each. You can pick several at once; they are added straight away. Logos with a transparent background look best. Up to {{ \App\Support\PublicPage::MAX_LOGOS }} logos.</p>
                        @error('newLogos') <p class="field-error">{{ $message }}</p> @enderror
                        @foreach ($errors->get('newLogos.*') as $messages) <p class="field-error">{{ $messages[0] }}</p> @endforeach
                    </div>

                    <div class="md:col-span-2">
                        <p class="label">Logos in the strip</p>
                        @forelse ($logos as $i => $logo)
                            @php $nameKey = str_replace('.', '_', $logo['file']); @endphp
                            <div class="flex flex-wrap items-center gap-3 border-b border-stone-100 py-2 last:border-0" wire:key="logo-{{ $logo['file'] }}">
                                <div class="flex h-12 w-28 shrink-0 items-center justify-center rounded-md border border-stone-200 bg-white p-1.5">
                                    <img src="{{ $logo['url'] }}" alt="" class="max-h-full max-w-full object-contain">
                                </div>
                                <input class="input min-w-40 flex-1" type="text" wire:model="logoNames.{{ $nameKey }}" maxlength="80" placeholder="Client name" aria-label="Client name for logo {{ $i + 1 }}">
                                <div class="flex items-center gap-1">
                                    <button type="button" class="btn-ghost btn-sm" wire:click="moveLogo('{{ $logo['file'] }}', -1)" @disabled($loop->first) aria-label="Move earlier" title="Move earlier">↑</button>
                                    <button type="button" class="btn-ghost btn-sm" wire:click="moveLogo('{{ $logo['file'] }}', 1)" @disabled($loop->last) aria-label="Move later" title="Move later">↓</button>
                                    <button type="button" class="btn-ghost btn-sm text-red-700" wire:click="removeLogo('{{ $logo['file'] }}')" wire:confirm="Remove this logo from the strip?">Remove</button>
                                </div>
                            </div>
                            @error('logoNames.'.$nameKey) <p class="field-error">{{ $message }}</p> @enderror
                        @empty
                            <p class="rounded-md bg-stone-50 p-3 text-sm text-stone-500">No logos added yet. The strip stays hidden until you add at least one.</p>
                        @endforelse
                        @if ($logos) <p class="mt-2 text-xs text-stone-500">The client name is read out for people using a screen reader. Press Save changes after editing names.</p> @endif
                    </div>
                </div>
            </section>

            {{-- Job list for other websites --}}
            @php
                $embedUrl = route('careers.embed');
                $embedCode = '<iframe id="careers-list" src="'.$embedUrl.'" title="Open positions" style="width:100%;height:600px;border:0;"></iframe>'."\n"
                    .'<script>window.addEventListener("message",function(e){if(e.origin==="'.rtrim(url('/'), '/').'"&&e.data&&e.data.careersEmbedHeight){document.getElementById("careers-list").style.height=e.data.careersEmbedHeight+"px";}});</script>';
            @endphp
            <section class="card" x-data="{ done: false }">
                <div class="card-header flex flex-wrap items-center justify-between gap-2">
                    <h2 class="card-title">Show the jobs on another website</h2>
                    <div class="flex gap-2">
                        <a href="{{ $embedUrl }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">Preview</a>
                        <button type="button" class="btn-primary btn-sm" x-on:click="navigator.clipboard.writeText($refs.code.value); done = true; setTimeout(() => done = false, 1500)" x-text="done ? 'Copied' : 'Copy code'">Copy code</button>
                    </div>
                </div>
                <div class="space-y-2 p-4 sm:p-5">
                    <p class="text-sm text-stone-600">Paste this code into any page of your website. It shows every open position as one row each, always up to date, and each row opens the job on your careers page in a new tab.</p>
                    <textarea x-ref="code" class="input font-mono text-xs" rows="4" readonly x-on:focus="$el.select()" aria-label="Code for your website">{{ $embedCode }}</textarea>
                    <p class="text-xs text-stone-500">The second line makes the list grow to fit the jobs. If your website builder removes it, the list still shows in a 600-pixel-tall box.</p>
                </div>
            </section>
        @endif

        {{-- Call to action --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Call-to-action banner (bottom of the page)</h2>
                <span class="{{ $form['cta_enabled'] === '1' ? 'badge-green' : 'badge-gray' }}">{{ $form['cta_enabled'] === '1' ? 'Shown' : 'Hidden' }}</span>
            </div>
            <div class="grid gap-4 p-4 sm:p-5 md:grid-cols-2">
                <x-field label="Show this banner" name="form.cta_enabled" hint="A coloured band above the footer with a heading and one button.">
                    <select class="input" wire:model.live="form.cta_enabled"><option value="0">No</option><option value="1">Yes</option></select>
                </x-field>
                <x-field label="Colour" name="form.cta_style" hint="Used when there is no background image.">
                    <select class="input" wire:model.live="form.cta_style">
                        @foreach (\App\Support\PublicPage::CTA_STYLES as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </x-field>
                <x-field label="Background image" name="ctaImage" class="md:col-span-2" hint="Optional. JPG, PNG or WebP, up to 4 MB. A wide photo (about 1920 × 500) works best. With an image the text is white.">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="h-20 w-56 overflow-hidden rounded-md border border-stone-200 bg-stone-100">
                            @if ($ctaImage && ! $errors->has('ctaImage') && $ctaImage->isPreviewable()) <img src="{{ $ctaImage->temporaryUrl() }}" alt="New background preview" class="h-full w-full object-cover">
                            @elseif ($ctaImageUrl) <img src="{{ $ctaImageUrl }}" alt="Current background" class="h-full w-full object-cover"> @endif
                        </div>
                        <input type="file" class="input max-w-xs" wire:model="ctaImage" accept=".png,.jpg,.jpeg,.webp" aria-label="Call-to-action background image">
                        @if ($ctaImageUrl) <button type="button" class="btn-ghost btn-sm text-red-700" wire:click="removeCtaImage" wire:confirm="Remove the background image?">Remove</button> @endif
                        <span wire:loading wire:target="ctaImage" class="text-xs text-stone-500">Uploading…</span>
                    </div>
                </x-field>
                @if ($ctaImageUrl || $ctaImage)
                    <x-field label="Darken the image: {{ $form['cta_overlay'] }}%" name="form.cta_overlay" class="md:col-span-2" hint="Higher makes the white text easier to read over a bright photo.">
                        <input type="range" min="0" max="90" step="5" class="w-full max-w-md accent-brand-600" wire:model.live="form.cta_overlay" aria-label="Darken the background image">
                    </x-field>
                @endif
                <x-field label="Space above and below the text: {{ $form['cta_spacing'] }}px" name="form.cta_spacing" class="md:col-span-2" hint="Slide right for a taller banner, left for a slimmer one. On phones it is kept a little smaller automatically.">
                    <input type="range" min="20" max="240" step="10" class="w-full max-w-md accent-brand-600" wire:model.live="form.cta_spacing" aria-label="Space above and below the text">
                </x-field>
                <x-field label="Heading" name="form.cta_heading" class="md:col-span-2" :required="$form['cta_enabled'] === '1'"><input class="input" type="text" wire:model.live.debounce.400ms="form.cta_heading" maxlength="100"></x-field>
                <x-field label="Text under the heading" name="form.cta_text" class="md:col-span-2" hint="Clear it to show the heading only."><textarea class="input" rows="2" wire:model.live.debounce.400ms="form.cta_text" maxlength="300"></textarea></x-field>
                <x-field label="Button text" name="form.cta_button_label" :required="$form['cta_enabled'] === '1'"><input class="input" type="text" wire:model.live.debounce.400ms="form.cta_button_label" maxlength="40"></x-field>
                <x-field label="Button address" name="form.cta_button_url" :required="$form['cta_enabled'] === '1'" hint="Where the button goes: your website's home page (https://yourcompany.com), or mailto:you@company.com, or tel:+919876543210."><input class="input" type="text" wire:model="form.cta_button_url" placeholder="https://yourcompany.com/contact"></x-field>
                <x-field label="Open the button link in" name="form.cta_new_tab">
                    <select class="input" wire:model="form.cta_new_tab"><option value="1">A new tab</option><option value="0">The same tab</option></select>
                </x-field>

                @php
                    [$band, $headingColor, $textColor, $buttonClass] = [
                        'brand' => ['bg-brand-700', 'text-white', 'text-white/85', 'bg-white text-brand-800'],
                        'dark' => ['bg-ink-900', 'text-white', 'text-white/75', 'bg-brand-500 text-white'],
                        'light' => ['bg-brand-50 border border-brand-100', 'text-stone-900', 'text-stone-600', 'bg-brand-600 text-white'],
                    ][$form['cta_style']] ?? ['bg-brand-700', 'text-white', 'text-white/85', 'bg-white text-brand-800'];
                    $previewImage = ($ctaImage && ! $errors->has('ctaImage') && $ctaImage->isPreviewable()) ? $ctaImage->temporaryUrl() : $ctaImageUrl;
                    if ($previewImage) {
                        [$band, $headingColor, $textColor, $buttonClass] = ['bg-ink-900', 'text-white', 'text-white/85', 'bg-white text-brand-800'];
                    }
                @endphp
                <div class="md:col-span-2">
                    <p class="label">Preview</p>
                    <div class="relative isolate flex flex-wrap items-center justify-between gap-4 overflow-hidden rounded-md px-5 {{ $band }} {{ $form['cta_enabled'] === '1' ? '' : 'opacity-50' }}" style="padding-block: {{ \App\Support\PublicPage::spacing($form['cta_spacing']) }}px;">
                        @if ($previewImage)
                            <img src="{{ $previewImage }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
                            <div class="absolute inset-0 -z-10" style="background: rgb(12 18 16 / {{ max(0, min(90, (int) $form['cta_overlay'])) / 100 }});"></div>
                        @endif
                        <div class="max-w-xl">
                            <p class="text-lg font-semibold {{ $headingColor }}">{{ $form['cta_heading'] !== '' ? $form['cta_heading'] : 'Heading' }}</p>
                            @if ($form['cta_text'] !== '') <p class="mt-1 text-sm {{ $textColor }}">{{ $form['cta_text'] }}</p> @endif
                        </div>
                        <span class="inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold {{ $buttonClass }}">{{ $form['cta_button_label'] !== '' ? $form['cta_button_label'] : 'Button' }} →</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-2 pb-6">
            <a href="{{ $design->url() }}" target="_blank" rel="noopener" class="btn-secondary">View page</a>
            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save,banner,ctaImage">Save changes</button>
        </div>
    </form>
</div>
