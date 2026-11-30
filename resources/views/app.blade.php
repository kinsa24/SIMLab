<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            if (performance.getEntriesByType?.("navigation")[0]?.type === "reload") {
                history.scrollRestoration = "manual";
            }
        </script>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&family=Inter:wght@300;800&display=swap"
            rel="stylesheet"
            media="print"
            onload="this.media='all'"
        >
        <noscript>
            <link
                href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&family=Inter:wght@300;800&display=swap"
                rel="stylesheet"
            >
        </noscript>

        <title inertia>{{ config('app.name', 'SIMLAB JTIK UNM') }}</title>

        <link rel="icon" href="{{ asset('images/unm.svg') }}" type="image/svg+xml">

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @php
            $jalur = trim(request()->path(), '/');
            $bootSistem = $jalur === 'admin' || str_starts_with($jalur, 'admin/')
                || $jalur === 'laboran' || str_starts_with($jalur, 'laboran/')
                || $jalur === 'mahasiswa' || str_starts_with($jalur, 'mahasiswa/')
                || $jalur === 'dosen' || str_starts_with($jalur, 'dosen/');
        @endphp

        @if ($bootSistem)
            <div id="boot-skeleton" aria-hidden="true" class="fixed inset-0 z-[100] overflow-hidden bg-background">
                {{-- Shell sistem: sidebar + navbar --}}
                <div class="flex min-h-screen bg-background">
                    <aside class="hidden w-64 shrink-0 flex-col gap-7 bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-5 py-6 lg:flex">
                        <div class="flex items-center gap-3">
                            <div class="skeleton-shimmer h-10 w-10 rounded-xl opacity-20"></div>
                            <div class="skeleton-shimmer h-4 w-28 rounded opacity-20"></div>
                        </div>

                        <div class="space-y-2.5">
                            <div class="skeleton-shimmer h-3 w-16 rounded opacity-20"></div>
                            @for ($i = 0; $i < 4; $i++)
                                <div class="skeleton-shimmer h-10 w-full rounded-lg opacity-20"></div>
                            @endfor
                        </div>

                        <div class="space-y-2.5">
                            <div class="skeleton-shimmer h-3 w-20 rounded opacity-20"></div>
                            @for ($i = 0; $i < 3; $i++)
                                <div class="skeleton-shimmer h-10 w-full rounded-lg opacity-20"></div>
                            @endfor
                        </div>
                    </aside>

                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex min-h-[72px] items-center justify-between border-b border-border bg-background px-4 md:px-6">
                            <div class="skeleton-shimmer h-9 w-9 rounded-lg"></div>
                            <div class="flex items-center gap-3">
                                <div class="skeleton-shimmer h-9 w-9 rounded-full"></div>
                                <div class="hidden space-y-1.5 sm:block">
                                    <div class="skeleton-shimmer h-2.5 w-24 rounded"></div>
                                    <div class="skeleton-shimmer h-2.5 w-16 rounded"></div>
                                </div>
                            </div>
                        </div>

                        <div
                            id="boot-skeleton-konten"
                            class="mx-auto w-full max-w-screen-2xl px-4 pb-4 pt-6 md:p-6"
                        ></div>
                    </div>
                </div>
            </div>
        @endif

        @inertia
    </body>
</html>
