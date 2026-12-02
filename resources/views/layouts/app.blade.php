@php
    $navUser = auth()->user();
    $roleBadgeClasses = match ($navUser?->role) {
        'admin' => 'border-red-400/35 bg-red-950/70 text-red-200',
        'lecturer' => 'border-amber-400/35 bg-amber-950/70 text-amber-200',
        default => 'border-sky-400/35 bg-sky-950/70 text-sky-200',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') &mdash; Secure Campus Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[var(--color-canvas)] text-[var(--color-ink-primary)] flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[var(--color-nav-shell)] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Skip to main content
    </a>

    <header class="sticky top-0 z-30 border-b border-[var(--color-nav-border)] bg-[var(--color-nav-shell)] text-white shadow-sm">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg py-1 pr-2 text-white hover:text-sky-200 transition-colors">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sky-700/30 ring-1 ring-sky-400/30">
                        <svg class="size-6 text-sky-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-bold tracking-tight">Secure Campus Portal</span>
                        <span class="hidden sm:block truncate text-xs text-slate-300">Single Sign-On &amp; Academic Workspace</span>
                    </span>
                </a>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <div
                    id="session-idle-countdown"
                    data-idle-minutes="{{ config('security.idle_timeout_minutes', 15) }}"
                    class="hidden md:inline-flex items-center gap-1.5 rounded-full border border-slate-700 bg-slate-800/80 px-3 py-1.5 text-xs font-medium text-slate-200 tabular-nums-data"
                    title="Automatic inactivity logout threshold"
                >
                    <svg class="size-3.5 text-sky-300" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                    <span>Idle limit:</span>
                    <span id="session-idle-value">{{ sprintf('%02d:00', (int) config('security.idle_timeout_minutes', 15)) }}</span>
                </div>

                <x-ui.theme-toggle />

                @if ($navUser)
                    <div class="hidden sm:flex items-center gap-2 rounded-lg border border-slate-700/80 bg-slate-800/60 px-3 py-1.5">
                        <div class="text-right">
                            <p class="text-xs font-semibold text-white leading-tight">{{ $navUser->name }}</p>
                            <p class="font-mono text-[11px] text-slate-300 leading-tight">{{ $navUser->user_code }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $roleBadgeClasses }}">
                            {{ ucfirst($navUser->role) }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-600 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-red-700 hover:border-red-600 transition-colors cursor-pointer">
                            <svg class="size-4" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                <polyline points="16 17 21 12 16 7" />
                                <line x1="21" x2="9" y1="12" y2="12" />
                            </svg>
                            <span>Sign Out</span>
                        </button>
                    </form>
                @endif

                <button
                    type="button"
                    data-nav-toggle
                    aria-expanded="false"
                    aria-controls="primary-navigation-menu"
                    aria-label="Toggle navigation menu"
                    class="inline-flex size-11 items-center justify-center rounded-lg border border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700 lg:hidden cursor-pointer"
                >
                    <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" x2="20" y1="12" y2="12" />
                        <line x1="4" x2="20" y1="6" y2="6" />
                        <line x1="4" x2="20" y1="18" y2="18" />
                    </svg>
                </button>
            </div>
        </div>

        @if ($navUser)
            <nav id="primary-navigation-menu" data-nav-menu aria-label="Primary Navigation" class="hidden border-t border-[var(--color-border-subtle)] bg-[var(--color-nav-surface)] text-[var(--color-ink-secondary)] lg:block">
                <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-2 sm:px-6 lg:flex-row lg:flex-nowrap lg:items-center lg:gap-1 lg:overflow-x-auto lg:px-8">
                    @php
                        $navLinkBase = 'inline-flex min-h-11 shrink-0 whitespace-nowrap items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors';
                        $navActive = 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)] font-semibold ring-1 ring-inset ring-[var(--color-accent-border)]';
                        $navIdle = 'text-[var(--color-ink-secondary)] hover:bg-[var(--color-surface-header)] hover:text-[var(--color-ink-primary)]';
                    @endphp

                    <a href="{{ route('dashboard') }}" class="{{ $navLinkBase }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                        <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="9" x="3" y="3" rx="1" />
                            <rect width="7" height="5" x="14" y="3" rx="1" />
                            <rect width="7" height="9" x="14" y="12" rx="1" />
                            <rect width="7" height="5" x="3" y="16" rx="1" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('profile.show') }}" class="{{ $navLinkBase }} {{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                        <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                        <span>Profile &amp; Security</span>
                    </a>

                    <a href="{{ route('announcements.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('announcements.*') ? $navActive : $navIdle }}">
                        <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 11 18-5v12L3 14v-3z" />
                            <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
                        </svg>
                        <span>Announcements</span>
                    </a>

                    @if ($navUser->role === 'student')
                        <a href="{{ route('student.timetable') }}" class="{{ $navLinkBase }} {{ request()->routeIs('student.timetable') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                                <line x1="16" x2="16" y1="2" y2="6" />
                                <line x1="8" x2="8" y1="2" y2="6" />
                                <line x1="3" x2="21" y1="10" y2="10" />
                            </svg>
                            <span>My Timetable</span>
                        </a>

                        <a href="{{ route('student.grades.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('student.grades.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                                <path d="M6 12v5c3 3 9 3 12 0v-5" />
                            </svg>
                            <span>My Grades</span>
                        </a>
                    @elseif ($navUser->role === 'lecturer')
                        <a href="{{ route('lecturer.courses.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('lecturer.courses.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                            </svg>
                            <span>My Teaching Courses</span>
                        </a>
                    @elseif ($navUser->role === 'admin')
                        <a href="{{ route('admin.users.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.users.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>Users</span>
                        </a>

                        <a href="{{ route('admin.courses.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.courses.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                            </svg>
                            <span>Courses</span>
                        </a>

                        <a href="{{ route('admin.announcements.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.announcements.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" x2="8" y1="13" y2="13" />
                                <line x1="16" x2="8" y1="17" y2="17" />
                            </svg>
                            <span>Manage Notices</span>
                        </a>

                        <a href="{{ route('admin.security.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.security.*') ? $navActive : $navIdle }}">
                            <svg class="size-4 shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                <path d="M12 8v4" />
                                <path d="M12 16h.01" />
                            </svg>
                            <span>Security &amp; IDS</span>
                        </a>
                    @endif
                </div>
            </nav>
        @endif
    </header>

    <main id="main-content" tabindex="-1" class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            @hasSection('heading')
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-[var(--color-ink-primary)] sm:text-3xl">@yield('heading')</h1>
                        @hasSection('subheading')
                            <p class="mt-1 text-sm text-[var(--color-ink-muted)]">@yield('subheading')</p>
                        @endif
                    </div>
                    @yield('header-actions')
                </div>
            @endif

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
                        <p class="font-semibold">Action could not be completed:</p>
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

    <footer class="border-t border-[var(--color-border-subtle)] bg-[var(--color-surface)] py-4 text-xs text-[var(--color-ink-muted)]">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 sm:flex-row sm:px-6 lg:px-8">
            <p>Secure Campus SSO &amp; Student Portal &bull; Session protected by HttpOnly cookie &amp; idle timeout enforcement</p>
            <p class="font-mono text-[11px] text-[var(--color-ink-muted)]">Strict CSP &bull; RBAC &amp; Policy Audited</p>
        </div>
    </footer>
</body>
</html>
