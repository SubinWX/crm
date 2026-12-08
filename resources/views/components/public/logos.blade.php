{{--
    A strip of client logos that slides sideways without stopping, shown above the footer.
    The logos, heading, speed and where it appears come from that page's Page Settings.
    The set is repeated so the strip is always full, then doubled so the loop has no visible jump.
--}}
@props(['page', 'jobPage' => false])
@php $strip = \App\Support\PublicPage::for($page)->logoStrip($jobPage); @endphp
@if ($strip)
    @php
        $repeat = (int) ceil(10 / count($strip['logos']));
        $set = collect(range(1, $repeat))->flatMap(fn () => $strip['logos']);
        $seconds = round($set->count() * $strip['seconds_each'], 1);
    @endphp
    <section class="border-t border-stone-200 bg-white py-10 sm:py-12" aria-label="{{ $strip['heading'] !== '' ? $strip['heading'] : 'Our clients' }}">
        @if ($strip['heading'] !== '') <h2 class="mb-7 px-4 text-center text-sm font-semibold tracking-wide text-stone-500 uppercase">{{ $strip['heading'] }}</h2> @endif
        <div class="logo-marquee mx-auto max-w-6xl overflow-hidden">
            <div class="logo-marquee-track" style="animation-duration: {{ $seconds }}s;">
                @foreach ([false, true] as $copy)
                    @foreach ($set as $i => $logo)
                        @php $extra = $copy || $i >= count($strip['logos']); @endphp
                        <div class="flex h-12 w-40 shrink-0 items-center justify-center px-5 sm:w-48" @if ($extra) aria-hidden="true" @endif>
                            <img src="{{ $logo['url'] }}" alt="{{ $extra ? '' : $logo['name'] }}" @if ($logo['name'] !== '') title="{{ $logo['name'] }}" @endif decoding="async"
                                @class(['max-h-full max-w-full object-contain', 'opacity-70 grayscale' => $strip['grey']])>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </section>
@endif
