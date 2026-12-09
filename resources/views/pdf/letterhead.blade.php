{{--
    The letter pad: one A4 page design repeated on every page, with an optional typed letter.
    Everything is measured in millimetres from the paper edge. The coloured shapes are a single
    drawing laid under the text; the logo and details are placed over it per design.
--}}
@php
    $lh = \App\Support\Letterhead::class;
    // Per design: page margins for the letter text (top, side, bottom) in mm.
    [$top, $side, $bottom] = ['band' => [46, 24, 58], 'corner' => [50, 24, 56], 'slant' => [52, 24, 44], 'minimal' => [54, 22, 32]][$design];
    $contacts = array_filter(['phone' => $details['phone'], 'email' => $details['email'], 'web' => $details['website'], 'pin' => $details['address']]);
    $iconColor = $design === 'slant' ? '#ffffff' : $primary;
    $hasLetter = collect($letter)->filter()->isNotEmpty();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $details['name'] }}</title>
    <style>
        @page { margin: {{ $top }}mm {{ $side }}mm {{ $bottom }}mm {{ $side }}mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; color: #1c1917; line-height: 1.55; }
        /* Fixed pieces are placed from the corner of the text area, so they are pulled back out to the paper edge. */
        .art { position: fixed; top: -{{ $top }}mm; left: -{{ $side }}mm; width: 210mm; height: 297mm; }
        .at { position: fixed; }
        .name { font-weight: bold; color: {{ $secondary }}; }
        .tagline { color: {{ $primary }}; letter-spacing: .4pt; }
        .contact { font-size: 8pt; line-height: 1.3; color: #44403c; }
        .contact td { padding: 0 0 1.4mm 0; vertical-align: top; }
        .contact table { margin: 0; }
        .contact td.i { width: 5mm; }
        .contact img { width: 3mm; height: 3mm; margin-top: .3mm; }
        /* Text from the editor: bold, italic, headings, lists, quotes and links. */
        .rich div, .rich p { margin: 0; }
        .rich ul, .rich ol { margin: 2mm 0; padding-left: 6mm; }
        .rich li { margin: .6mm 0; }
        .rich h1 { font-size: 13pt; margin: 3mm 0 1.5mm; }
        .rich h2, .rich h3 { font-size: 11.5pt; margin: 3mm 0 1.5mm; }
        .rich blockquote { margin: 2mm 0; padding-left: 4mm; border-left: .6mm solid #d6d3d1; color: #44403c; }
        .rich pre { font-family: 'DejaVu Sans Mono', monospace; font-size: 9pt; white-space: pre-wrap; }
        .letter .date { margin-bottom: 7mm; }
        .letter .to { margin-bottom: 7mm; }
        .letter .subject { font-weight: bold; margin-bottom: 5mm; }
        .letter .closing { margin-top: 10mm; }
    </style>
</head>
<body>
    <img class="art" src="{{ $lh::artworkDataUri($design, $primary, $secondary) }}" alt="">

    @php
        // Where the logo (or the company name, when there is no logo) goes: left, top, box width and height in mm.
        [$lx, $ly, $lw, $lh2] = ['band' => [23, 9.5, 64, 19], 'corner' => [22, 18, 80, 22], 'slant' => [16, 7, 64, 22], 'minimal' => [20, 13, 70, 22]][$design];
        $logo = $lh::logo($design === 'slant' ? $lw - 8 : $lw, $design === 'slant' ? $lh2 - 6 : $lh2);
        $nameSize = mb_strlen($details['name']) > 26 ? 13 : (mb_strlen($details['name']) > 16 ? 16 : 20);
    @endphp

    {{-- Logo, or the company name in its place --}}
    @if ($design === 'slant' && $logo)
        {{-- A white plate keeps a coloured logo readable on the dark header. --}}
        <div class="at" style="top: {{ $ly - $top }}mm; left: {{ $lx - $side }}mm; width: {{ $logo['width'] + 8 }}mm; height: {{ $logo['height'] + 6 }}mm; background: #ffffff;"></div>
        <img class="at" src="{{ $logo['src'] }}" alt="" style="top: {{ $ly + 3 - $top }}mm; left: {{ $lx + 4 - $side }}mm; width: {{ $logo['width'] }}mm; height: {{ $logo['height'] }}mm;">
    @elseif ($logo)
        <img class="at" src="{{ $logo['src'] }}" alt="" style="top: {{ $ly + ($lh2 - $logo['height']) / 2 - $top }}mm; left: {{ $lx - $side }}mm; width: {{ $logo['width'] }}mm; height: {{ $logo['height'] }}mm;">
    @else
        <div class="at" style="top: {{ $ly + 1 - $top }}mm; left: {{ $lx - $side }}mm; width: {{ $design === 'slant' ? 92 : $lw }}mm; line-height: 1.15;">
            <div class="name" style="font-size: {{ $nameSize }}pt; {{ $design === 'slant' ? 'color: #ffffff;' : '' }}">{{ $details['name'] }}</div>
            @if ($details['tagline'] !== '') <div class="tagline" style="font-size: 8pt; margin-top: 1mm; {{ $design === 'slant' ? 'color: #ffffff;' : '' }}">{{ $details['tagline'] }}</div> @endif
        </div>
    @endif

    {{-- Company name and tagline beside a logo, where the design has room for them --}}
    @if ($logo && $design === 'corner')
        <div class="at" style="top: {{ 43 - $top }}mm; left: {{ 22 - $side }}mm; width: 120mm; font-size: 8pt;">
            <span class="name">{{ $details['name'] }}</span>@if ($details['tagline'] !== '') <span class="tagline"> &nbsp;·&nbsp; {{ $details['tagline'] }}</span> @endif
        </div>
    @elseif ($logo && $design === 'band' && $details['tagline'] !== '')
        <div class="at" style="top: {{ 16.5 - $top }}mm; left: {{ 100 - $side }}mm; width: 92mm; text-align: right; font-size: 8.5pt; color: {{ \App\Support\Branding::contrastWithWhite($primary) >= 3 ? '#ffffff' : '#1c1917' }}; letter-spacing: .4pt;">{{ $details['tagline'] }}</div>
    @elseif ($logo && $design === 'slant' && $details['tagline'] !== '')
        <div class="at" style="top: {{ 9 - $top }}mm; left: {{ 128 - $side }}mm; width: 70mm; text-align: right; font-size: 8.5pt; color: #ffffff; letter-spacing: .4pt;">{{ $details['tagline'] }}</div>
    @endif

    {{-- Contact details --}}
    @if ($contacts)
        @if ($design === 'minimal')
            <div class="at contact" style="top: {{ 11 - $top }}mm; left: {{ 92 - $side }}mm; width: 98mm;">
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach ($contacts as $icon => $value)
                        <tr><td style="text-align: right; padding-right: 2mm;">{{ $value }}</td><td class="i"><img src="{{ $lh::icon($icon, $primary) }}" alt=""></td></tr>
                    @endforeach
                </table>
            </div>
            <div class="at" style="top: {{ 282 - $top }}mm; left: {{ 20 - $side }}mm; width: 170mm; text-align: center; font-size: 7.5pt; color: #57534e;">
                {{ $details['name'] }}@if ($details['website'] !== '') &nbsp;·&nbsp; {{ $details['website'] }} @endif
            </div>
        @elseif ($design === 'slant')
            {{-- Just above the footer shapes: phone, email and website side by side, the address on its own line under them.
                 The block is fixed by its bottom edge, so a long address grows upwards and never runs into the footer. --}}
            @php $short = array_diff_key($contacts, ['pin' => 1]); @endphp
            <div class="at contact" style="bottom: {{ 16 - $bottom }}mm; left: {{ 24 - $side }}mm; width: 162mm;">
                @if ($short)
                    <table style="border-collapse: collapse;">
                        <tr>
                            @foreach ($short as $icon => $value)
                                <td class="i"><img src="{{ $lh::icon($icon, $primary) }}" alt=""></td>
                                <td style="padding-right: 8mm; white-space: nowrap;">{{ $value }}</td>
                            @endforeach
                        </tr>
                    </table>
                @endif
                @isset($contacts['pin'])
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr><td class="i"><img src="{{ $lh::icon('pin', $primary) }}" alt=""></td><td>{{ $contacts['pin'] }}</td></tr>
                    </table>
                @endisset
            </div>
        @else
            {{-- A short list at the bottom left, above the footer shapes. Fixed by its bottom edge, so a long
                 address that needs two lines pushes the list up instead of running into the footer. --}}
            <div class="at contact" style="bottom: {{ ($design === 'band' ? 15 : 19) - $bottom }}mm; left: {{ ($design === 'band' ? 46 : 22) - $side }}mm; width: {{ $design === 'band' ? 140 : 106 }}mm;">
                <table style="width: 100%; border-collapse: collapse;">
                    @foreach ($contacts as $icon => $value)
                        <tr><td class="i"><img src="{{ $lh::icon($icon, $primary) }}" alt=""></td><td>{{ $value }}</td></tr>
                    @endforeach
                </table>
            </div>
        @endif
    @endif

    {{-- The letter itself; left out for a blank letter pad --}}
    @if ($hasLetter)
        <div class="letter">
            @if ($letter['date'] !== '') <div class="date">{{ $letter['date'] }}</div> @endif
            @if ($letter['recipient'] !== '') <div class="to">{!! nl2br(e($letter['recipient'])) !!}</div> @endif
            @if ($letter['subject'] !== '') <div class="subject">{{ $letter['subject'] }}</div> @endif
            @if ($letter['body'] !== '') <div class="rich">{!! \App\Support\RichText::render($letter['body'], false, $primary) !!}</div> @endif
            @if ($letter['closing'] !== '') <div class="closing">{!! nl2br(e($letter['closing'])) !!}</div> @endif
        </div>
    @endif
</body>
</html>
