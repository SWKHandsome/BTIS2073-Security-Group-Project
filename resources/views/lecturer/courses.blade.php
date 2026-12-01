@extends('layouts.app')

@section('title', 'My Teaching Courses')
@section('heading', 'My Teaching Courses & Timetable')
@section('subheading', 'Assigned courses and enrolled cohort grading access.')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-700">
                Lecturer: <strong class="font-semibold text-slate-900">{{ $lecturer->name }}</strong>
                (<span class="font-mono text-slate-800">{{ $lecturer->user_code }}</span>)
            </div>
            <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-900 tabular-nums-data">
                {{ $courses->count() }} Assigned Course(s)
            </span>
        </div>

        @if ($courses->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                You are not assigned to any courses yet.
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Course Code</th>
                                <th scope="col" class="px-5 py-3.5">Course Name</th>
                                <th scope="col" class="px-5 py-3.5">Programme</th>
                                <th scope="col" class="px-5 py-3.5">Schedule</th>
                                <th scope="col" class="px-5 py-3.5">Enrolled Students</th>
                                <th scope="col" class="px-5 py-3.5">Grades</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($courses as $course)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-sky-900">
                                        {{ $course->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900">
                                        {{ $course->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                            {{ $course->programme }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $course->schedule_info }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-slate-900 tabular-nums-data">
                                        {{ $course->enrollments_count }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('lecturer.courses.grades', $course) }}" class="inline-flex min-h-11 items-center rounded-lg bg-sky-700 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-800 transition-colors">
                                            Manage Grades
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
