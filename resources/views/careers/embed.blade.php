{{-- The open positions as plain rows, made to sit inside a frame on another website. Every link opens the full careers page in a new tab. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Open positions · {{ \App\Support\PublicSite::siteName() }}</title>
    <base target="_blank">
    @vite(['resources/css/app.css'])
    <x-brand-head />
</head>
<body class="bg-transparent p-1">
    <div id="list" class="space-y-3">
        @forelse ($vacancies as $v)
            <a href="{{ $v->publicUrl() }}" rel="noopener" class="group card flex flex-col gap-3 p-4 transition duration-200 hover:border-brand-300 hover:shadow-md sm:flex-row sm:items-center sm:gap-5 sm:px-5">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <h2 class="text-base font-semibold text-stone-900 group-hover:text-brand-700 sm:text-lg">{{ $v->title }}</h2>
                        @if ($v->department) <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">{{ $v->department }}</span> @endif
                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-700">{{ \App\Models\JobVacancy::EMPLOYMENT_TYPES[$v->employment_type] ?? $v->employment_type }}</span>
                        @if ($v->created_at->gt(now()->subDays(7))) <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 ring-inset">New</span> @endif
                    </div>
                    <ul class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-sm text-stone-600">
                        @foreach (array_unique(array_filter([$v->location, \App\Models\JobVacancy::WORK_MODES[$v->work_mode] ?? null, $v->experience ? $v->experience.' experience' : null, $v->salary_range, $v->closes_on ? 'Apply by '.fmt_date($v->closes_on) : null])) as $part)
                            <li class="flex items-center gap-1.5"><span class="size-1 rounded-full bg-stone-400"></span>{{ $part }}</li>
                        @endforeach
                    </ul>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-brand-700">View and apply <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span></span>
            </a>
        @empty
            <div class="card p-6 text-center">
                <p class="text-base font-semibold text-stone-900">No open positions right now</p>
                <p class="mt-1 text-sm text-stone-600">You can still <a class="link" href="{{ route('careers.general') }}" rel="noopener">send us your resume</a> and we will keep it for future openings.</p>
            </div>
        @endforelse
    </div>
    {{-- Tells the page around the frame how tall the list is, so the frame can fit it without a scroll bar. --}}
    <script>
        (function () {
            function tell() { parent.postMessage({ careersEmbedHeight: Math.ceil(document.getElementById("list").getBoundingClientRect().height) + 10 }, '*'); }
            window.addEventListener('load', tell);
            window.addEventListener('resize', tell);
            if (window.ResizeObserver) { new ResizeObserver(tell).observe(document.getElementById('list')); }
            tell();
            setTimeout(tell, 500);
            setTimeout(tell, 2000);
        })();
    </script>
</body>
</html>
