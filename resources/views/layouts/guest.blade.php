<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Secure Campus SSO') &mdash; Secure Campus Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[var(--color-canvas)] text-[var(--color-ink-primary)] flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[var(--color-nav-shell)] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Skip to main content
    </a>

    <header class="border-b border-[var(--color-nav-border)] bg-[var(--color-nav-shell)] text-white shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sky-700/30 ring-1 ring-sky-400/30">
                    <svg class="size-6 text-sky-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold tracking-tight text-white">Secure Campus SSO</p>
                    <p class="text-xs text-slate-300">Institutional Identity &amp; Academic Portal</p>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="hidden sm:flex items-center gap-2 rounded-full border border-slate-700 bg-slate-800/80 px-3 py-1 text-xs font-medium text-slate-200">
                    <svg class="size-3.5 text-emerald-400" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <span>2FA Protected Session</span>
                </div>

                <x-ui.theme-toggle />

                @yield('header-actions')
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="flex-1 px-4 py-8 sm:px-6 sm:py-12">
        <div class="mx-auto w-full @yield('container-width', 'max-w-lg')">
            @if (session('status'))
                <div role="status" aria-live="polite" class="ui-alert--success mb-6 flex items-start gap-3 rounded-xl p-4 text-sm shadow-xs">
                    <svg class="mt-0.5 size-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    <p class="font-medium">{{ session('status') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" aria-live="assertive" class="ui-alert--critical mb-6 flex items-start gap-3 rounded-xl p-4 text-sm shadow-xs">
                    <svg class="mt-0.5 size-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" x2="12" y1="8" y2="12" />
                        <line x1="12" x2="12.01" y1="16" y2="16" />
                    </svg>
                    <div>
                        <p class="font-semibold">Please review the following issue(s):</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-[var(--color-border-subtle)] bg-[var(--color-surface)] py-4 text-center text-xs text-[var(--color-ink-muted)]">
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            BTIS2073 Information Security &amp; Assurance &bull; Argon2id, AES-256-GCM PII Protection &amp; Strict CSP Enabled
        </div>
    </footer>
</body>
</html>
