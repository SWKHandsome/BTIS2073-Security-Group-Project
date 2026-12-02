@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Campus Portal Dashboard')
@section('subheading', 'Role-tailored academic workspace and institutional notices.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Account Summary"
            :title="'Welcome, ' . $user->name"
            subtitle="Authenticated institutional identity &amp; role workspace"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                    <circle cx="12" cy="7" r="4" />
                </svg>
            </x-slot:icon>

            <x-slot:headerActions>
                <a href="{{ route('profile.show') }}" class="ui-btn-secondary">
                    My Profile &amp; Security
                </a>
                @if ($user->role === 'lecturer')
                    <a href="{{ route('lecturer.courses.index') }}" class="ui-btn-primary">
                        Open Teaching Courses
                    </a>
                @elseif ($user->role === 'admin')
                    <a href="{{ route('admin.security.index') }}" class="ui-btn-navy">
                        Security &amp; IDS Dashboard
                    </a>
                @endif
            </x-slot:headerActions>

            <div class="flex flex-wrap items-center gap-2.5 text-sm">
                <x-ui.badge tone="neutral" class="font-mono">
                    ID: {{ $user->user_code }}
                </x-ui.badge>
                <x-ui.badge tone="accent">
                    Role: {{ ucfirst($user->role) }}
                </x-ui.badge>
                @if ($user->programme)
                    <x-ui.badge tone="success">
                        Programme: {{ $user->programme }}
                    </x-ui.badge>
                @endif
            </div>
        </x-ui.section-card>

        @if ($user->role === 'student')
            <section aria-label="Student Quick Overview" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.kpi-card
                    label="Enrolled Courses"
                    :value="$enrolledCount"
                    caption="Current semester programme modules"
                    tone="accent"
                    :href="route('student.timetable')"
                    link-label="View Timetable"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                            <line x1="16" x2="16" y1="2" y2="6" />
                            <line x1="8" x2="8" y1="2" y2="6" />
                            <line x1="3" x2="21" y1="10" y2="10" />
                        </svg>
                    </x-slot:icon>
                </x-ui.kpi-card>

                <x-ui.kpi-card
                    label="Published Grades"
                    :value="$gradesCount"
                    caption="Verified assessment records"
                    tone="success"
                    :href="route('student.grades.index')"
                    link-label="View Grades"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                            <path d="M6 12v5c3 3 9 3 12 0v-5" />
                        </svg>
                    </x-slot:icon>
                </x-ui.kpi-card>
            </section>
        @elseif ($user->role === 'admin')
            <section aria-label="Administrator Quick Links" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.action-card
                    :href="route('admin.users.index')"
                    category="Identity"
                    title="User Management"
                    description="Provision accounts, ban/unban, and clear lockouts."
                    tone="accent"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </x-slot:icon>
                </x-ui.action-card>

                <x-ui.action-card
                    :href="route('admin.courses.index')"
                    category="Curriculum"
                    title="Course Management"
                    description="Create courses, auto-enroll cohorts, and assign lecturers."
                    tone="royal"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                        </svg>
                    </x-slot:icon>
                </x-ui.action-card>

                <x-ui.action-card
                    :href="route('admin.announcements.index')"
                    category="Communications"
                    title="Manage Announcements"
                    description="Publish, edit, and remove campus-wide notices."
                    tone="success"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 11 18-5v12L3 14v-3z" />
                            <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
                        </svg>
                    </x-slot:icon>
                </x-ui.action-card>

                <x-ui.action-card
                    :href="route('admin.security.index')"
                    category="Security Ops"
                    title="Security &amp; IDS Dashboard"
                    description="Inspect audit logs, severity alerts, and IP lockouts."
                    tone="critical"
                >
                    <x-slot:icon>
                        <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="M12 8v4" />
                            <path d="M12 16h.01" />
                        </svg>
                    </x-slot:icon>
                </x-ui.action-card>
            </section>
        @endif

        <x-ui.section-card
            aria-label="Latest Announcements"
            title="Latest Campus Announcements"
            subtitle="Official communications from Campus Administration."
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 11 18-5v12L3 14v-3z" />
                    <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
                </svg>
            </x-slot:icon>

            <x-slot:headerActions>
                <a href="{{ route('announcements.index') }}" class="ui-btn-secondary text-xs">
                    View All Announcements
                </a>
            </x-slot:headerActions>

            <div class="space-y-4">
                @forelse ($announcements as $announcement)
                    <x-ui.notice-card
                        heading-tag="h3"
                        :title="$announcement->title"
                        badge="Official Notice"
                        badge-tone="info"
                        :author="$announcement->author?->name ?? 'Campus Administration'"
                        :timestamp="$announcement->created_at"
                    >
                        {{ $announcement->content }}
                    </x-ui.notice-card>
                @empty
                    <x-ui.empty-state message="No campus announcements available." />
                @endforelse
            </div>
        </x-ui.section-card>
    </div>
@endsection
