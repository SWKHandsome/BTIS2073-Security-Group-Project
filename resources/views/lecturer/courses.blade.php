@extends('layouts.app')

@section('title', 'My Teaching Courses')
@section('heading', 'My Teaching Courses & Timetable')
@section('subheading', 'Assigned courses and enrolled cohort grading access.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Teaching Courses"
            :title="$lecturer->name . ' (' . $lecturer->user_code . ')'"
            subtitle="Assigned academic modules"
            :padding="$courses->isEmpty() ? 'normal' : 'none'"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info" class="tabular-nums-data">
                    {{ $courses->count() }} Assigned Course(s)
                </x-ui.badge>
            </x-slot:badge>

            @if ($courses->isEmpty())
                <x-ui.empty-state message="You are not assigned to any courses yet." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Course Code</th>
                                <th scope="col" class="px-5 py-3.5">Course Name</th>
                                <th scope="col" class="px-5 py-3.5">Programme</th>
                                <th scope="col" class="px-5 py-3.5">Schedule</th>
                                <th scope="col" class="px-5 py-3.5">Enrolled Students</th>
                                <th scope="col" class="px-5 py-3.5">Grades</th>
                            </tr>
                        </thead>
                        <tbody class="ui-table-body">
                            @foreach ($courses as $course)
                                <tr class="ui-table-row">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-[var(--color-accent-ink)]">
                                        {{ $course->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-[var(--color-ink-primary)]">
                                        {{ $course->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <x-ui.badge tone="neutral">{{ $course->programme }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4 text-[var(--color-ink-secondary)]">
                                        {{ $course->schedule_info }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-[var(--color-ink-primary)] tabular-nums-data">
                                        {{ $course->enrollments_count }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('lecturer.courses.grades', $course) }}" class="ui-btn-primary px-4 py-2 text-xs">
                                            Manage Grades
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.section-card>
    </div>
@endsection
