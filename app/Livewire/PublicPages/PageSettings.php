<?php

namespace App\Livewire\PublicPages;

use App\Models\Setting;
use App\Support\Branding;
use App\Support\PublicPage;
use App\Support\PublicSite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "Page Settings" for one public page (Careers → Page Settings, Support → Page Settings):
 * the banner at the top and the call-to-action band above the footer.
 * The logo, header button, footer and social links are shared and live in Administration → Public Pages.
 */
class PageSettings extends Component
{
    use WithFileUploads;

    /** careers | support. Set by the route. */
    #[Locked]
    public string $page = 'careers';

    public array $form = [];

    public $banner;

    /** Photo behind the call-to-action band. */
    public $ctaImage;

    /** Client logos being added (several at once). */
    public $newLogos = [];

    /** Client name per logo file, shown to screen readers and when hovering. */
    public array $logoNames = [];

    public function mount(string $page = 'careers'): void
    {
        $this->page = $page;
        $this->form = $this->design()->stored();
        $this->loadLogoNames();
    }

    protected function loadLogoNames(): void
    {
        $this->logoNames = collect($this->design()->logos())->mapWithKeys(fn ($logo) => [str_replace('.', '_', $logo['file']) => $logo['name']])->all();
    }

    public function booted(): void
    {
        Gate::authorize($this->design()->permission());
    }

    protected function design(): PublicPage
    {
        return PublicPage::for($this->page);
    }

    public function removeBanner(): void
    {
        $key = $this->page.'_banner_path';
        if ($path = setting($key)) {
            Storage::disk('local')->delete($path);
            Setting::put($key, '');
        }
        $this->reset('banner');
        $this->dispatch('toast', message: 'Banner image removed.');
    }

    public function removeCtaImage(): void
    {
        $key = $this->page.'_cta_path';
        if ($path = setting($key)) {
            Storage::disk('local')->delete($path);
            Setting::put($key, '');
        }
        $this->reset('ctaImage');
        $this->dispatch('toast', message: 'Background image removed.');
    }

    /** Logos are added as soon as they are picked, so they show in the list straight away. */
    public function updatedNewLogos(): void
    {
        $design = $this->design();
        $logos = $design->logos();
        $room = PublicPage::MAX_LOGOS - count($logos);

        try {
            $this->validate([
                'newLogos' => ['array', 'max:'.max(0, $room)],
                // An SVG logo must be a plain drawing: one carrying scripts or outside links is refused.
                'newLogos.*' => ['file', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024', function ($attribute, $value, $fail) {
                    if (strtolower($value->getClientOriginalExtension()) === 'svg' || str_contains((string) $value->getMimeType(), 'svg')) {
                        if (! Branding::svgIsSafe((string) file_get_contents($value->getRealPath()))) {
                            $fail('"'.$value->getClientOriginalName().'" contains scripts, links or embedded content. Export it as a plain SVG (shapes only) and try again.');
                        }
                    }
                }],
            ], [
                'newLogos.max' => $room > 0 ? "You can add {$room} more logo(s). The strip holds up to ".PublicPage::MAX_LOGOS.'.' : 'The strip is full ('.PublicPage::MAX_LOGOS.' logos). Remove one to add another.',
                'newLogos.*.max' => 'Each logo must be 1 MB or smaller.',
                'newLogos.*.mimes' => 'Logos must be PNG, JPG, WebP or SVG files.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('newLogos');
            throw $e;
        }

        foreach ($this->newLogos as $upload) {
            $extension = strtolower($upload->getClientOriginalExtension()) === 'svg' ? 'svg' : $upload->extension();
            $file = Str::random(40).'.'.$extension;
            $upload->storeAs(PublicPage::LOGO_FOLDER, $file, 'local');
            // Start with the file's own name ("acme-logo.png" → "Acme logo"); it can be corrected in the list.
            $name = Str::limit(Str::headline(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME)), 80, '');
            $logos[] = ['file' => $file, 'name' => $name];
        }
        $count = count($this->newLogos);
        $design->putLogos($this->withTypedNames($logos));
        $this->reset('newLogos');
        $this->loadLogoNames();

        activity('updated', $design->name().': '.$count.' client logo(s) added');
        $this->dispatch('toast', message: $count === 1 ? 'Logo added.' : "{$count} logos added.");
    }

    public function removeLogo(string $file): void
    {
        $design = $this->design();
        $logos = $this->withTypedNames($design->logos());
        if (! collect($logos)->contains('file', $file)) {
            return;
        }
        Storage::disk('local')->delete(PublicPage::LOGO_FOLDER.'/'.$file);
        $design->putLogos(array_filter($logos, fn ($logo) => $logo['file'] !== $file));
        $this->loadLogoNames();
        $this->dispatch('toast', message: 'Logo removed.');
    }

    /** Moves a logo one place earlier (-1) or later (+1) in the strip. */
    public function moveLogo(string $file, int $step): void
    {
        $design = $this->design();
        $logos = $this->withTypedNames($design->logos());
        $from = collect($logos)->search(fn ($logo) => $logo['file'] === $file);
        $to = $from === false ? -1 : $from + ($step < 0 ? -1 : 1);
        if ($from === false || $to < 0 || $to >= count($logos)) {
            return;
        }
        [$logos[$from], $logos[$to]] = [$logos[$to], $logos[$from]];
        $design->putLogos($logos);
    }

    /** The stored logos with the names currently typed in the list. */
    protected function withTypedNames(array $logos): array
    {
        return array_map(function ($logo) {
            $typed = $this->logoNames[str_replace('.', '_', $logo['file'])] ?? null;

            return ['file' => $logo['file'], 'name' => is_string($typed) ? Str::limit(trim($typed), 80, '') : $logo['name']];
        }, $logos);
    }

    public function save(): void
    {
        $on = ($this->form['cta_enabled'] ?? '0') === '1';

        $this->validate([
            'form.tagline' => ['nullable', 'string', 'max:60'],
            'form.banner_heading' => ['nullable', 'string', 'max:80'],
            'form.banner_text' => ['nullable', 'string', 'max:300'],
            'form.banner_overlay' => ['required', 'integer', 'between:0,90'],
            'form.banner_align' => ['required', Rule::in(array_keys(PublicPage::ALIGNMENTS))],
            'form.banner_height' => ['required', Rule::in(array_keys(PublicPage::HEIGHTS))],
            'form.cta_enabled' => ['required', Rule::in(['0', '1'])],
            'form.cta_heading' => [Rule::requiredIf($on), 'nullable', 'string', 'max:100'],
            'form.cta_text' => ['nullable', 'string', 'max:300'],
            'form.cta_button_label' => [Rule::requiredIf($on), 'nullable', 'string', 'max:40'],
            'form.cta_button_url' => [Rule::requiredIf($on), 'nullable', 'string', 'max:300', function (string $attribute, mixed $value, \Closure $fail) {
                if (! PublicSite::validLink($value)) {
                    $fail('Enter a full link starting with https://, a page on this site starting with /, or mailto: / tel: for email or phone.');
                }
            }],
            'form.cta_style' => ['required', Rule::in(array_keys(PublicPage::CTA_STYLES))],
            'form.cta_new_tab' => ['required', Rule::in(['0', '1'])],
            'form.cta_overlay' => ['required', 'integer', 'between:0,90'],
            'form.cta_spacing' => ['required', 'integer', 'between:20,240'],
            'form.logos_heading' => ['nullable', 'string', 'max:80'],
            'form.logos_show' => ['required', Rule::in(array_keys(PublicPage::LOGO_PLACES))],
            'form.logos_speed' => ['required', Rule::in(array_keys(PublicPage::LOGO_SPEEDS))],
            'form.logos_colour' => ['required', Rule::in(array_keys(PublicPage::LOGO_COLOURS))],
            'logoNames' => ['array'],
            'logoNames.*' => ['nullable', 'string', 'max:80'],
            'banner' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'ctaImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'banner.max' => 'The banner image must be 4 MB or smaller.',
            'ctaImage.max' => 'The background image must be 4 MB or smaller.',
            'logoNames.*.max' => 'A client name can be up to 80 characters.',
            'form.cta_button_url.required' => 'Add the address the button should open.',
        ], [
            'form.tagline' => 'small line', 'form.banner_heading' => 'heading', 'form.banner_text' => 'description',
            'form.cta_heading' => 'heading', 'form.cta_text' => 'text', 'form.cta_button_label' => 'button text', 'form.cta_button_url' => 'button address',
        ]);

        $design = $this->design();
        foreach (PublicPage::fields() as $field) {
            $design->put($field, $this->form[$field] ?? '');
        }
        if ($this->banner) {
            $key = $this->page.'_banner_path';
            if ($old = setting($key)) {
                Storage::disk('local')->delete($old);
            }
            Setting::put($key, $this->banner->storeAs('public-pages', Str::random(40).'.'.$this->banner->extension(), 'local'));
        }
        if ($this->ctaImage) {
            $key = $this->page.'_cta_path';
            if ($old = setting($key)) {
                Storage::disk('local')->delete($old);
            }
            Setting::put($key, $this->ctaImage->storeAs('public-pages', Str::random(40).'.'.$this->ctaImage->extension(), 'local'));
        }
        $design->putLogos($this->withTypedNames($design->logos()));
        $this->reset('banner', 'ctaImage');
        $this->form = $design->stored();
        $this->loadLogoNames();

        activity('updated', $design->name().' settings updated');
        $this->dispatch('toast', message: $design->name().' saved.');
    }

    public function render()
    {
        $design = $this->design();

        return view('livewire.public-pages.page-settings', [
            'design' => $design,
            'bannerUrl' => $design->bannerUrl(),
            'ctaImageUrl' => $design->ctaImageUrl(),
            'logos' => $design->logos(),
        ])->title($design->name().' Settings');
    }
}
