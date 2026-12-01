@extends('layouts.app')

@section('title', 'My Timetable')
@section('heading', 'My Course Timetable')
@section('subheading', 'Enrolled courses for your academic programme.')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-700">
                Student: <strong class="font-semibold text-slate-900">{{ $student->name }}</strong>
                (<span class="font-mono text-slate-800">{{ $student->user_code }}</span>)
                &mdash; Programme: <strong class="font-semibold text-sky-900">{{ $student->programme }}</strong>
            </div>
            <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 tabular-nums-data">
                {{ $enrollments->count() }} Enrolled Course(s)
            </span>
        </div>

        @if ($enrollments->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                You are not enrolled in any courses yet.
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
                                <th scope="col" class="px-5 py-3.5">Lecturer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($enrollments as $enrollment)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-sky-900">
                                        {{ $enrollment->course?->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900">
                                        {{ $enrollment->course?->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                            {{ $enrollment->course?->programme }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $enrollment->course?->schedule_info }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $enrollment->course?->lecturer?->name ?? 'TBA' }}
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
