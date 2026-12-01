@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Campus Portal Dashboard')
@section('subheading', 'Role-tailored academic workspace and institutional notices.')

@section('content')
    <div class="space-y-6">
        <section aria-label="Account Summary" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-800">Authenticated Identity</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-900">Welcome, {{ $user->name }}</h2>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-xs font-semibold text-slate-800">
                            ID: {{ $user->user_code }}
                        </span>
                        <span class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-900">
                            Role: {{ ucfirst($user->role) }}
                        </span>
                        @if ($user->programme)
                            <span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                Programme: {{ $user->programme }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('profile.show') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        My Profile &amp; Security
                    </a>
                    @if ($user->role === 'lecturer')
                        <a href="{{ route('lecturer.courses.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors">
                            Open Teaching Courses
                        </a>
                    @elseif ($user->role === 'admin')
                        <a href="{{ route('admin.security.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition-colors">
                            Security &amp; IDS Dashboard
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($user->role === 'student')
            <section aria-label="Student Quick Overview" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Enrolled Courses</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $enrolledCount }}</p>
                        <p class="mt-1 text-sm text-slate-600">Current semester programme modules</p>
                    </div>
                    <a href="{{ route('student.timetable') }}" class="inline-flex min-h-11 shrink-0 items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors">
                        View Timetable
                    </a>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Published Grades</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums-data">{{ $gradesCount }}</p>
                        <p class="mt-1 text-sm text-slate-600">Verified assessment records</p>
                    </div>
                    <a href="{{ route('student.grades.index') }}" class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        View Grades
                    </a>
                </div>
            </section>
        @elseif ($user->role === 'admin')
            <section aria-label="Administrator Quick Links" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('admin.users.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-sky-300 hover:shadow-sm transition-all">
                    <p class="text-sm font-bold text-slate-900">User Management</p>
                    <p class="mt-1 text-xs text-slate-600">Provision accounts, ban/unban, and clear lockouts.</p>
                </a>
                <a href="{{ route('admin.courses.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-sky-300 hover:shadow-sm transition-all">
                    <p class="text-sm font-bold text-slate-900">Course Management</p>
                    <p class="mt-1 text-xs text-slate-600">Create courses, auto-enroll cohorts, and assign lecturers.</p>
                </a>
                <a href="{{ route('admin.announcements.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-sky-300 hover:shadow-sm transition-all">
                    <p class="text-sm font-bold text-slate-900">Manage Announcements</p>
                    <p class="mt-1 text-xs text-slate-600">Publish, edit, and remove campus-wide notices.</p>
                </a>
                <a href="{{ route('admin.security.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-sky-300 hover:shadow-sm transition-all">
                    <p class="text-sm font-bold text-slate-900">Security &amp; IDS Dashboard</p>
                    <p class="mt-1 text-xs text-slate-600">Inspect audit logs, severity alerts, and IP lockouts.</p>
                </a>
            </section>
        @endif

        <section aria-label="Latest Announcements" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Latest Campus Announcements</h2>
                    <p class="text-xs text-slate-600">Official communications from Campus Administration.</p>
                </div>
                <a href="{{ route('announcements.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    View All Announcements
                </a>
            </div>

            <div class="mt-4 space-y-4">
                @forelse ($announcements as $announcement)
                    <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <h3 class="text-base font-bold text-slate-900">{{ $announcement->title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-700 max-w-prose">{{ $announcement->content }}</p>
                        <p class="mt-2 text-xs text-slate-500">
                            Posted by <span class="font-medium text-slate-700">{{ $announcement->author?->name ?? 'Campus Administration' }}</span> on <span class="font-mono">{{ $announcement->created_at }}</span>
                        </p>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-600">
                        No campus announcements available.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
