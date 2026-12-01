@extends('layouts.app')

@section('title', 'Grade Details')
@section('heading', 'Grade Record Details')
@section('subheading', 'Verified individual assessment breakdown.')

@section('header-actions')
    <a href="{{ route('student.grades.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
        Back to My Grades
    </a>
@endsection

@section('content')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Course Code</dt>
                <dd class="font-mono font-bold text-sky-900">{{ $grade->course?->course_code }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Course Name</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $grade->course?->course_name }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Score</dt>
                <dd class="font-mono text-base font-bold text-slate-900 tabular-nums-data">{{ $grade->score }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Grade Letter</dt>
                <dd>
                    <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-0.5 font-mono text-xs font-bold text-emerald-900">
                        {{ $grade->grade_letter }}
                    </span>
                </dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Lecturer</dt>
                <dd class="font-medium text-slate-800">{{ $grade->course?->lecturer?->name ?? 'TBA' }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Updated By</dt>
                <dd class="font-medium text-slate-800">{{ $grade->updatedBy?->name ?? 'Lecturer' }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-slate-500">Last Updated</dt>
                <dd class="font-mono text-xs text-slate-700">{{ $grade->updated_at }}</dd>
            </div>
        </dl>
    </div>
@endsection
