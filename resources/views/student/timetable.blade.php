@extends('layouts.app')

@section('title', 'My Timetable')
@section('heading', 'My Course Timetable')
@section('subheading', 'Enrolled courses for your academic programme.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Student Timetable Summary"
            :title="$student->name . ' (' . $student->user_code . ')'"
            :subtitle="'Academic Programme: ' . ($student->programme ?? 'Unassigned')"
            :padding="$enrollments->isEmpty() ? 'normal' : 'none'"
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
                <x-ui.badge tone="success" class="tabular-nums-data">
                    {{ $enrollments->count() }} Enrolled Course(s)
                </x-ui.badge>
            </x-slot:badge>

            @if ($enrollments->isEmpty())
                <x-ui.empty-state message="You are not enrolled in any courses yet." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Course Code</th>
                                <th scope="col" class="px-5 py-3.5">Course Name</th>
                                <th scope="col" class="px-5 py-3.5">Programme</th>
                                <th scope="col" class="px-5 py-3.5">Schedule</th>
                                <th scope="col" class="px-5 py-3.5">Lecturer</th>
                            </tr>
                        </thead>
                        <tbody class="ui-table-body">
                            @foreach ($enrollments as $enrollment)
                                <tr class="ui-table-row">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-[var(--color-accent-ink)]">
                                        {{ $enrollment->course?->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-[var(--color-ink-primary)]">
                                        {{ $enrollment->course?->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <x-ui.badge tone="neutral">{{ $enrollment->course?->programme }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4 text-[var(--color-ink-secondary)]">
                                        {{ $enrollment->course?->schedule_info }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-[var(--color-ink-secondary)]">
                                        {{ $enrollment->course?->lecturer?->name ?? 'TBA' }}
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
