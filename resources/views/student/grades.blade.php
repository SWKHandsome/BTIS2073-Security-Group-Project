@extends('layouts.app')

@section('title', 'My Grades')
@section('heading', 'My Academic Grades')
@section('subheading', 'Official course scores and grade letters restricted strictly to your student record.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Academic Grades Record"
            :title="$student->name . ' (' . $student->user_code . ')'"
            subtitle="Verified assessment transcript"
            :padding="$grades->isEmpty() ? 'normal' : 'none'"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info" class="tabular-nums-data">
                    {{ $grades->count() }} Graded Course(s)
                </x-ui.badge>
            </x-slot:badge>

            @if ($grades->isEmpty())
                <x-ui.empty-state message="No grades have been recorded for your courses yet." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Course Code</th>
                                <th scope="col" class="px-5 py-3.5">Course Name</th>
                                <th scope="col" class="px-5 py-3.5">Score</th>
                                <th scope="col" class="px-5 py-3.5">Grade</th>
                                <th scope="col" class="px-5 py-3.5">Updated By</th>
                                <th scope="col" class="px-5 py-3.5">Details</th>
                            </tr>
                        </thead>
                        <tbody class="ui-table-body">
                            @foreach ($grades as $grade)
                                <tr class="ui-table-row">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-[var(--color-accent-ink)]">
                                        {{ $grade->course?->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-[var(--color-ink-primary)]">
                                        {{ $grade->course?->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-[var(--color-ink-primary)] tabular-nums-data">
                                        {{ $grade->score }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <x-ui.badge tone="success" class="font-mono font-bold">
                                            {{ $grade->grade_letter }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-[var(--color-ink-secondary)]">
                                        {{ $grade->updatedBy?->name ?? 'Lecturer' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('student.grades.show', $grade) }}" class="ui-btn-secondary px-3 py-1.5 text-xs">
                                            View Details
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
