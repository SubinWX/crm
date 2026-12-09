<?php

namespace App\Support;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * The agency's letter pad: an A4 page with the logo, a coloured design and the contact details,
 * downloaded as a PDF either blank or with a typed letter on it. Four designs to choose from.
 * The details and colours are edited by a Super Admin on the Letter Pad page ("Customise") and
 * stored as "letterhead_…" settings; an empty value falls back to the company details in Settings.
 *
 * Each design is a drawing (in millimetres, 210 × 297 like the paper) laid under the text, plus
 * the places where the logo and the contact details sit.
 */
class Letterhead
{
    public const FIELDS = [
        'design' => 'band',
        'company_name' => '',     // falls back to the company name
        'tagline' => '',
        'phone' => '',            // falls back to the company phone
        'email' => '',            // falls back to the company email
        'website' => '',
        'address' => '',          // falls back to the company address
        'primary_color' => '',    // falls back to the brand colour
        'secondary_color' => '',  // falls back to a dark slate
        'show_logo' => '1',
    ];

    public const DESIGNS = [
        'band' => ['Bold band', 'A colour band across the top with the logo on it, and a dark bar at the foot.'],
        'corner' => ['Corner accents', 'Mostly white, with angled colour tabs in two corners.'],
        'slant' => ['Dark slant', 'A dark angled header with colour stripes and a matching footer.'],
        'minimal' => ['Clean line', 'Quiet and simple: thin colour lines, details at the top right.'],
    ];

    public const DEFAULT_SECONDARY = '#1f2937';

    /** Length limits for a typed letter. */
    public const LETTER_RULES = [
        'date' => ['nullable', 'string', 'max:60'],
        'recipient' => ['nullable', 'string', 'max:600'],
        'subject' => ['nullable', 'string', 'max:200'],
        'body' => ['nullable', 'string', 'max:40000'],   // formatted text from the editor
        'closing' => ['nullable', 'string', 'max:300'],
    ];

    public static function get(string $field): string
    {
        $value = Setting::get('letterhead_'.$field);

        return ($value === null || $value === '') ? (string) (self::FIELDS[$field] ?? '') : (string) $value;
    }

    /** What the Customise form shows: the saved values, blank where the company details are used. */
    public static function stored(): array
    {
        return collect(self::FIELDS)->map(fn ($default, $field) => self::get($field))->all();
    }

    public static function design(?string $wanted = null): string
    {
        $design = $wanted ?: self::get('design');

        return isset(self::DESIGNS[$design]) ? $design : 'band';
    }

    public static function primary(): string
    {
        return Branding::validHex(self::get('primary_color')) ?: Branding::shade(600);
    }

    public static function secondary(): string
    {
        return Branding::validHex(self::get('secondary_color')) ?: self::DEFAULT_SECONDARY;
    }

    /** The details printed on the page, with the company's own details filling any gaps. */
    public static function details(): array
    {
        return [
            'name' => self::get('company_name') ?: (string) setting('company_name', config('app.name')),
            'tagline' => self::get('tagline'),
            'phone' => self::get('phone') ?: (string) setting('company_phone'),
            'email' => self::get('email') ?: (string) setting('company_email'),
            'website' => self::get('website'),
            'address' => trim((string) preg_replace('/\s*\R\s*/', ', ', self::get('address') ?: (string) setting('company_address')), ', '),
        ];
    }

    /** The logo used on PDFs (or the app logo), sized to fit a box given in millimetres. Null when switched off or missing. */
    public static function logo(float $maxWidthMm, float $maxHeightMm): ?array
    {
        if (self::get('show_logo') !== '1') {
            return null;
        }
        // Sized in whole pixels at 4 per millimetre, then written back in millimetres for the page.
        $logo = PdfDesign::logo((int) round($maxWidthMm * 4), (int) round($maxHeightMm * 4));

        return $logo ? ['src' => $logo['src'], 'width' => round($logo['width'] / 4, 2), 'height' => round($logo['height'] / 4, 2)] : null;
    }

    /** The coloured shapes of a design, as an SVG drawing the size of the page. */
    public static function artwork(string $design, ?string $primary = null, ?string $secondary = null): string
    {
        $p = $primary ?: self::primary();
        $s = $secondary ?: self::secondary();
        $soft = Branding::mix($p, '#ffffff', 0.45);
        $line = Branding::mix($s, '#ffffff', 0.75);

        $shapes = match (self::design($design)) {
            'corner' => "<polygon points='128,0 210,0 210,15 139,15' fill='{$p}'/>"
                ."<polygon points='132,293 142,279 210,279 210,293' fill='{$s}'/>"
                ."<rect x='0' y='292' width='210' height='5' fill='{$p}'/>",
            'slant' => "<polygon points='0,0 210,0 210,20 128,20 112,36 0,36' fill='{$s}'/>"
                ."<polygon points='0,36 112,36 109,39 0,39' fill='{$p}'/>"
                ."<polygon points='134,20 172,20 168,24 130,24' fill='{$p}'/>"
                ."<polygon points='176,20 188,20 184,24 172,24' fill='{$soft}'/>"
                ."<polygon points='0,284 146,284 158,297 0,297' fill='{$p}'/>"
                ."<polygon points='151,284 160,284 172,297 163,297' fill='{$soft}'/>"
                ."<polygon points='165,284 210,284 210,297 177,297' fill='{$s}'/>",
            'minimal' => "<rect x='0' y='0' width='210' height='4' fill='{$p}'/>"
                ."<rect x='20' y='42' width='170' height='0.5' fill='{$line}'/>"
                ."<rect x='20' y='42' width='34' height='1.2' fill='{$p}'/>"
                ."<rect x='20' y='279' width='170' height='0.4' fill='{$line}'/>"
                ."<rect x='0' y='293' width='210' height='4' fill='{$p}'/>",
            default => "<rect x='0' y='11' width='210' height='16' fill='{$p}'/>"
                ."<rect x='18' y='5' width='76' height='28' fill='#ffffff'/>"
                ."<rect x='18' y='5' width='76' height='0.7' fill='{$s}'/><rect x='18' y='32.3' width='76' height='0.7' fill='{$s}'/>"
                ."<rect x='0' y='284' width='210' height='13' fill='{$s}'/>"
                ."<polygon points='0,276 34,276 42,297 0,297' fill='{$p}'/>",
        };

        // Drawn in millimetres and scaled up to the page's pixel size, which is what the PDF engine expects.
        return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 793.7 1122.5' width='793.7' height='1122.5'><g transform='scale(3.7795)'>{$shapes}</g></svg>";
    }

    public static function artworkDataUri(string $design, ?string $primary = null, ?string $secondary = null): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::artwork($design, $primary, $secondary));
    }

    /** A small contact icon (phone, email, web, pin) in one colour, for the details list. */
    public static function icon(string $name, string $color): string
    {
        $path = [
            'phone' => 'M3.654 1.328a.678.678 0 0 0-1.015-.063L1.605 2.3c-.483.484-.661 1.169-.45 1.77a17.6 17.6 0 0 0 4.168 6.608 17.6 17.6 0 0 0 6.608 4.168c.601.211 1.286.033 1.77-.45l1.034-1.034a.678.678 0 0 0-.063-1.015l-2.307-1.794a.68.68 0 0 0-.58-.122l-2.19.547a1.75 1.75 0 0 1-1.657-.459L5.482 8.062a1.75 1.75 0 0 1-.46-1.657l.548-2.19a.68.68 0 0 0-.122-.58z',
            'email' => 'M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v.217l-8 4.8-8-4.8zm0 1.383V12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V5.383l-8 4.8z',
            'web' => 'M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0M1.1 8.6h3a13 13 0 0 0 .5 3.3H2.2a7 7 0 0 1-1.1-3.3m3-1.2h-3a7 7 0 0 1 1.100-3.300h2.400a13 13 0 0 0-.5 3.300m1.200 0a12 12 0 0 1 .5-3.300h4.400a12 12 0 0 1 .5 3.300zm0 1.200h5.400a12 12 0 0 1-.5 3.300H5.800a12 12 0 0 1-.5-3.300m6.600 0h3a7 7 0 0 1-1.100 3.300h-2.400a13 13 0 0 0 .5-3.300m0-1.200a13 13 0 0 0-.5-3.300h2.400a7 7 0 0 1 1.100 3.300z',
            'pin' => 'M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6',
        ][$name] ?? '';

        return 'data:image/svg+xml;base64,'.base64_encode("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' width='16' height='16'><path fill='{$color}' d='{$path}'/></svg>");
    }

    /** The typed letter, trimmed; an entry is '' when left empty. The letter text is formatted text, cleaned of anything unsafe. */
    public static function cleanLetter(array $letter): array
    {
        $clean = collect(array_keys(self::LETTER_RULES))->mapWithKeys(fn ($key) => [$key => trim((string) ($letter[$key] ?? ''))])->all();
        $clean['body'] = (string) RichText::clean($clean['body']);

        return $clean;
    }

    /**
     * An announcement or policy laid out as a letter: its date, the title as the subject, the text,
     * and the names of any attached files listed at the end.
     *
     * @param  string[]  $attachmentNames
     */
    public static function notice(string $title, ?string $body, ?\DateTimeInterface $date, array $attachmentNames = []): array
    {
        $html = RichText::forEditor($body);
        if ($attachmentNames !== []) {
            $html .= '<div><br><strong>Attached '.(count($attachmentNames) === 1 ? 'file' : 'files').':</strong></div><ul>'
                .implode('', array_map(fn ($name) => '<li>'.e($name).'</li>', $attachmentNames)).'</ul>';
        }

        return ['date' => $date ? $date->format('j F Y') : '', 'recipient' => '', 'subject' => $title, 'body' => $html, 'closing' => ''];
    }

    public static function pdf(?string $design = null, array $letter = []): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('pdf.letterhead', [
            'design' => self::design($design), 'details' => self::details(), 'letter' => self::cleanLetter($letter),
            'primary' => self::primary(), 'secondary' => self::secondary(),
        ])->setPaper('a4')->setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false]);
    }

    /**
     * The name of the downloaded file. A letter is named after its subject ("Subject: Website renewal"
     * gives "Website renewal.pdf"); without a subject, and for the blank letter pad, it is named after the design.
     */
    public static function fileName(string $design, array $letter = []): string
    {
        $letter = self::cleanLetter($letter);
        $subject = (string) preg_replace('/^\s*(subject|sub|re)\s*[:\-]\s*/i', '', $letter['subject']);
        // Keep letters, numbers (in any language), spaces and a few safe marks; everything else would upset a file system.
        $subject = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^\p{L}\p{M}\p{N} _\-().,&]+/u', ' ', $subject)), ' .');
        if ($subject !== '') {
            return rtrim(mb_substr($subject, 0, 80), ' .').'.pdf';
        }

        return 'letter-pad-'.self::design($design).(collect($letter)->filter()->isNotEmpty() ? '-letter' : '').'.pdf';
    }
}
