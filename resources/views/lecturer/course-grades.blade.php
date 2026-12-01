@extends('layouts.app')

@section('title', $course->course_code . ' Grade Management')
@section('heading', $course->course_code . ' — ' . $course->course_name)
@section('subheading', 'Enter or update numeric scores (0–100) for enrolled students.')

@section('header-actions')
    <a href="{{ route('lecturer.courses.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
        Back to My Teaching Courses
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-700">
            <span>Lecturer: <strong class="font-semibold text-slate-900">{{ $lecturer->name }}</strong> (<span class="font-mono">{{ $lecturer->user_code }}</span>)</span>
            <span>Programme: <strong class="font-semibold text-sky-900">{{ $course->programme }}</strong></span>
            <span>Schedule: <strong class="font-semibold text-slate-900">{{ $course->schedule_info }}</strong></span>
        </div>

        @if ($enrollments->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                No students are enrolled in this course yet.
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Student Code</th>
                                <th scope="col" class="px-5 py-3.5">Student Name</th>
                                <th scope="col" class="px-5 py-3.5">Programme</th>
                                <th scope="col" class="px-5 py-3.5">Current Score</th>
                                <th scope="col" class="px-5 py-3.5">Grade Letter</th>
                                <th scope="col" class="px-5 py-3.5">Update Grade</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($enrollments as $enrollment)
                                @php
                                    $student = $enrollment->student;
                                    $grade = $student ? $gradesByStudent->get($student->id) : null;
                                @endphp
                                @if ($student)
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-slate-900">
                                            {{ $student->user_code }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">
                                            {{ $student->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                            {{ $student->programme ?? 'N/A' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-slate-900 tabular-nums-data">
                                            {{ $grade !== null ? $grade->score : 'Not graded' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            @if ($grade !== null)
                                                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-mono text-xs font-bold text-emerald-900">
                                                    {{ $grade->grade_letter }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4">
                                            <form method="POST" action="{{ route('lecturer.courses.grades.update', [$course, $student]) }}" class="flex flex-wrap items-end gap-2">
                                                @csrf
                                                <div>
                                                    <label for="score-{{ $student->id }}" class="block text-xs font-semibold text-slate-700">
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
                                                        class="mt-1 block min-h-11 w-24 rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 tabular-nums-data focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                                                    >
                                                </div>
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-sky-700 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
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
            </div>
        @endif
    </div>
@endsection
