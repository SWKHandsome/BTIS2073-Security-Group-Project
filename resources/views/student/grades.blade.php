@extends('layouts.app')

@section('title', 'My Grades')
@section('heading', 'My Academic Grades')
@section('subheading', 'Official course scores and grade letters restricted strictly to your student record.')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm text-slate-700">
                Student: <strong class="font-semibold text-slate-900">{{ $student->name }}</strong>
                (<span class="font-mono text-slate-800">{{ $student->user_code }}</span>)
            </div>
            <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-900 tabular-nums-data">
                {{ $grades->count() }} Graded Course(s)
            </span>
        </div>

        @if ($grades->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                No grades have been recorded for your courses yet.
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Course Code</th>
                                <th scope="col" class="px-5 py-3.5">Course Name</th>
                                <th scope="col" class="px-5 py-3.5">Score</th>
                                <th scope="col" class="px-5 py-3.5">Grade</th>
                                <th scope="col" class="px-5 py-3.5">Updated By</th>
                                <th scope="col" class="px-5 py-3.5">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($grades as $grade)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-bold text-sky-900">
                                        {{ $grade->course?->course_code }}
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900">
                                        {{ $grade->course?->course_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-slate-900 tabular-nums-data">
                                        {{ $grade->score }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-mono text-xs font-bold text-emerald-900">
                                            {{ $grade->grade_letter }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $grade->updatedBy?->name ?? 'Lecturer' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('student.grades.show', $grade) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                            View Details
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
