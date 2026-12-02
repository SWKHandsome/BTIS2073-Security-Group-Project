@extends('layouts.app')

@section('title', $course->course_code . ' Grade Management')
@section('heading', $course->course_code . ' — ' . $course->course_name)
@section('subheading', 'Enter or update numeric scores (0–100) for enrolled students.')

@section('header-actions')
    <a href="{{ route('lecturer.courses.index') }}" class="ui-btn-secondary">
        Back to My Teaching Courses
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Course Grading Cohort"
            :title="$course->course_code . ' Cohort Roster'"
            :subtitle="'Lecturer: ' . $lecturer->name . ' (' . $lecturer->user_code . ') • Schedule: ' . $course->schedule_info"
            :padding="$enrollments->isEmpty() ? 'normal' : 'none'"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9" />
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info">{{ $course->programme }}</x-ui.badge>
            </x-slot:badge>

            @if ($enrollments->isEmpty())
                <x-ui.empty-state message="No students are enrolled in this course yet." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="ui-table-head text-xs font-semibold uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Student Code</th>
                                <th scope="col" class="px-5 py-3.5">Student Name</th>
                                <th scope="col" class="px-5 py-3.5">Programme</th>
                                <th scope="col" class="px-5 py-3.5">Current Score</th>
                                <th scope="col" class="px-5 py-3.5">Grade Letter</th>
                                <th scope="col" class="px-5 py-3.5">Update Grade</th>
                            </tr>
                        </thead>
                        <tbody class="ui-table-body">
                            @foreach ($enrollments as $enrollment)
                                @php
                                    $student = $enrollment->student;
                                    $grade = $student ? $gradesByStudent->get($student->id) : null;
                                @endphp
                                @if ($student)
                                    <tr class="ui-table-row">
                                        <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-[var(--color-ink-primary)]">
                                            {{ $student->user_code }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-[var(--color-ink-primary)]">
                                            {{ $student->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-[var(--color-ink-secondary)]">
                                            {{ $student->programme ?? 'N/A' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-[var(--color-ink-primary)] tabular-nums-data">
                                            {{ $grade !== null ? $grade->score : 'Not graded' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            @if ($grade !== null)
                                                <x-ui.badge tone="success" class="font-mono font-bold">
                                                    {{ $grade->grade_letter }}
                                                </x-ui.badge>
                                            @else
                                                <span class="text-[var(--color-ink-muted)]">-</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4">
                                            <form method="POST" action="{{ route('lecturer.courses.grades.update', [$course, $student]) }}" class="flex flex-wrap items-end gap-2">
                                                @csrf
                                                <div>
                                                    <label for="score-{{ $student->id }}" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">
                                                        Score (0-100)
                                                    </label>
                                                    <input
                                                        id="score-{{ $student->id }}"
                                                        name="score"
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        value="{{ $grade?->score }}"
                                                        required
                                                        class="ui-input mt-1 w-24 px-3 py-2 font-mono tabular-nums-data"
                                                    >
                                                </div>
                                                <button type="submit" class="ui-btn-primary px-4 py-2 text-xs">
                                                    Save Grade
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.section-card>
    </div>
@endsection
