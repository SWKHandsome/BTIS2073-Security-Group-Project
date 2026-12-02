@extends('layouts.app')

@section('title', 'Course Management')
@section('heading', 'Lightweight Course Management')
@section('subheading', 'Create courses with programme auto-enrollment and manage lecturer assignments and schedules.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Create Course"
            title="Create New Course &amp; Auto-Enroll Students"
            subtitle="Creating a course automatically enrolls all active and pending students matching the selected programme."
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info">Auto-Enrollment</x-ui.badge>
            </x-slot:badge>

            <form method="POST" action="{{ route('admin.courses.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
                @csrf

                <div class="sm:col-span-2">
                    <label for="course_code" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Course Code <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="course_code"
                        name="course_code"
                        type="text"
                        value="{{ old('course_code') }}"
                        required
                        maxlength="20"
                        placeholder="e.g. BTIS2093"
                        class="ui-input mt-1.5 font-mono placeholder:font-sans"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="course_name" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Course Name <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="course_name"
                        name="course_name"
                        type="text"
                        value="{{ old('course_name') }}"
                        required
                        maxlength="255"
                        class="ui-input mt-1.5"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="programme" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Programme <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <select id="programme" name="programme" required class="ui-input mt-1.5">
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                        <option value="ALL" @selected(old('programme') === 'ALL')>ALL (All Programmes)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="lecturer_id" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Assigned Lecturer <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <select id="lecturer_id" name="lecturer_id" required class="ui-input mt-1.5">
                        @foreach ($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected((string) old('lecturer_id') === (string) $lecturer->id)>
                                {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="schedule_info" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Schedule &amp; Venue <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="schedule_info"
                        name="schedule_info"
                        type="text"
                        value="{{ old('schedule_info') }}"
                        required
                        maxlength="255"
                        placeholder="e.g. Fri 14:00-17:00, Lab B301"
                        class="ui-input mt-1.5"
                    >
                </div>

                <div class="sm:col-span-12 flex justify-end">
                    <button type="submit" class="ui-btn-primary px-5">
                        Create Course
                    </button>
                </div>
            </form>
        </x-ui.section-card>

        <x-ui.section-card
            aria-label="Existing Courses"
            title="Campus Courses"
            :subtitle="'Signed in as Administrator: ' . $admin->name . ' (' . $admin->user_code . ')'"
            padding="none"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="18" height="18" x="3" y="4" rx="2" ry="2" />
                    <line x1="16" x2="16" y1="2" y2="6" />
                    <line x1="8" x2="8" y1="2" y2="6" />
                    <line x1="3" x2="21" y1="10" y2="10" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="neutral" class="tabular-nums-data">
                    {{ $courses->count() }} Course(s)
                </x-ui.badge>
            </x-slot:badge>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Course Code</th>
                            <th scope="col" class="px-4 py-3.5">Course Name</th>
                            <th scope="col" class="px-4 py-3.5">Programme</th>
                            <th scope="col" class="px-4 py-3.5">Enrolled Students</th>
                            <th scope="col" class="px-4 py-3.5">Assigned Lecturer &amp; Schedule</th>
                        </tr>
                    </thead>
                    <tbody class="ui-table-body">
                        @foreach ($courses as $course)
                            <tr class="ui-table-row">
                                <td class="whitespace-nowrap px-4 py-4 font-mono text-xs font-bold text-[var(--color-accent-ink)]">
                                    {{ $course->course_code }}
                                </td>
                                <td class="px-4 py-4 font-medium text-[var(--color-ink-primary)]">
                                    {{ $course->course_name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-ui.badge tone="neutral">{{ $course->programme }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 font-mono font-semibold text-[var(--color-ink-primary)] tabular-nums-data">
                                    {{ $course->enrollments_count }}
                                </td>
                                <td class="px-4 py-4">
                                    <form method="POST" action="{{ route('admin.courses.update', $course) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')

                                        <div>
                                            <label for="lecturer-{{ $course->id }}" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Lecturer</label>
                                            <select
                                                id="lecturer-{{ $course->id }}"
                                                name="lecturer_id"
                                                required
                                                class="ui-input mt-1 w-auto px-3 py-2 text-xs"
                                            >
                                                @foreach ($lecturers as $lecturer)
                                                    <option value="{{ $lecturer->id }}" @selected((int) $course->lecturer_id === (int) $lecturer->id)>
                                                        {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="min-w-48 flex-1">
                                            <label for="schedule-{{ $course->id }}" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Schedule</label>
                                            <input
                                                id="schedule-{{ $course->id }}"
                                                name="schedule_info"
                                                type="text"
                                                value="{{ $course->schedule_info }}"
                                                required
                                                maxlength="255"
                                                class="ui-input mt-1 px-3 py-2 text-xs"
                                            >
                                        </div>

                                        <button type="submit" class="ui-btn-secondary px-3.5 py-2 text-xs">
                                            Update Assignment
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.section-card>
    </div>
@endsection
