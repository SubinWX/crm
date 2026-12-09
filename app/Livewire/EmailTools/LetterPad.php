<?php

namespace App\Livewire\EmailTools;

use App\Models\Setting;
use App\Support\Branding;
use App\Support\Letterhead;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Email Tools → Letter Pad. Pick one of the designs and download the agency's letter pad as a PDF,
 * blank or with a typed letter on it. Open to everyone on the team; the details and colours
 * printed on it ("Customise") are changed by Super Admins only.
 */
#[Title('Letter Pad')]
class LetterPad extends Component
{
    /** Where a typed letter is kept for the preview on the right; it is never saved to the database. */
    public const SESSION_KEY = 'letter_pad_letter';

    /** letter | customise */
    public string $tab = 'letter';

    public string $design = 'band';

    /** The typed letter: date, recipient, subject, body, closing. */
    public array $letter = [];

    /** The Customise form (Super Admins). */
    public array $form = [];

    /** Changes whenever the preview must reload. */
    public int $version = 1;

    public function mount(): void
    {
        $this->design = Letterhead::design();
        $this->letter = Letterhead::cleanLetter((array) session(self::SESSION_KEY, []));
        $this->form = Letterhead::stored();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'customise' && Gate::allows('admin') ? 'customise' : 'letter';
    }

    public function choose(string $design): void
    {
        $this->design = Letterhead::design($design);
    }

    protected function validLetter(): array
    {
        $this->validate(
            collect(Letterhead::LETTER_RULES)->mapWithKeys(fn ($rules, $key) => ["letter.{$key}" => $rules])->all(), [],
            collect(Letterhead::LETTER_RULES)->keys()->mapWithKeys(fn ($key) => ["letter.{$key}" => $key === 'body' ? 'letter text' : $key])->all(),
        );

        return Letterhead::cleanLetter($this->letter);
    }

    /** Shows the typed letter in the preview. */
    public function preview(): void
    {
        session([self::SESSION_KEY => $this->validLetter()]);
        $this->version++;
    }

    public function clearLetter(): void
    {
        $this->letter = Letterhead::cleanLetter([]);
        session()->forget(self::SESSION_KEY);
        $this->resetValidation();
        $this->version++;
    }

    public function fillToday(): void
    {
        $this->letter['date'] = today_local()->format('j F Y');
    }

    public function hasLetter(): bool
    {
        return collect(Letterhead::cleanLetter($this->letter))->filter()->isNotEmpty();
    }

    /** Downloads the PDF: with the typed letter, or the blank letter pad. */
    public function download(bool $withLetter = false)
    {
        $letter = $withLetter ? $this->validLetter() : [];
        $withLetter = collect($letter)->filter()->isNotEmpty();
        $design = Letterhead::design($this->design);
        $pdf = Letterhead::pdf($design, $letter)->output();

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, Letterhead::fileName($design, $withLetter), ['Content-Type' => 'application/pdf']);
    }

    /** Customise: the details, colours and default design, for everyone. */
    public function save(): void
    {
        Gate::authorize('admin');

        $this->validate([
            'form.company_name' => ['nullable', 'string', 'max:80'],
            'form.tagline' => ['nullable', 'string', 'max:80'],
            'form.phone' => ['nullable', 'string', 'max:60'],
            'form.email' => ['nullable', 'email', 'max:120'],
            'form.website' => ['nullable', 'string', 'max:120'],
            'form.address' => ['nullable', 'string', 'max:200'],
            'form.primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'form.secondary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'form.show_logo' => ['required', Rule::in(['0', '1'])],
        ], [
            'form.primary_color.regex' => 'Pick a colour, or press Reset to use the default.',
            'form.secondary_color.regex' => 'Pick a colour, or press Reset to use the default.',
        ], collect(Letterhead::FIELDS)->keys()->mapWithKeys(fn ($key) => ["form.{$key}" => str_replace('_', ' ', $key)])->all());

        foreach (array_keys(Letterhead::FIELDS) as $field) {
            if ($field !== 'design') {
                Setting::put('letterhead_'.$field, trim((string) ($this->form[$field] ?? '')));
            }
        }
        // The design open right now becomes the one everybody starts with.
        Setting::put('letterhead_design', Letterhead::design($this->design));
        $this->form = Letterhead::stored();
        $this->version++;

        activity('updated', 'Letter pad details updated');
        $this->dispatch('toast', message: 'Letter pad saved. Everyone now gets these details.');
    }

    public function resetColour(string $which): void
    {
        if (in_array($which, ['primary_color', 'secondary_color'], true)) {
            $this->form[$which] = '';
        }
    }

    public function render()
    {
        return view('livewire.email-tools.letter-pad', [
            'canCustomise' => Gate::allows('admin'),
            'details' => Letterhead::details(),
            'previewUrl' => route('letter-pad.pdf', ['design' => $this->design, 'letter' => session()->has(self::SESSION_KEY) ? 1 : 0, 'v' => $this->version]),
            'defaultPrimary' => Branding::shade(600),
            'defaultSecondary' => Letterhead::DEFAULT_SECONDARY,
            // The colours being picked show on the small design pictures before they are saved.
            'thumbPrimary' => Branding::validHex($this->form['primary_color'] ?? '') ?: Branding::shade(600),
            'thumbSecondary' => Branding::validHex($this->form['secondary_color'] ?? '') ?: Letterhead::DEFAULT_SECONDARY,
        ]);
    }
}
