@extends('layouts.app')

@section('title', 'Grade Details')
@section('heading', 'Grade Record Details')
@section('subheading', 'Verified individual assessment breakdown.')

@section('header-actions')
    <a href="{{ route('student.grades.index') }}" class="ui-btn-secondary">
        Back to My Grades
    </a>
@endsection

@section('content')
    <x-ui.section-card
        aria-label="Individual Grade Breakdown"
        :title="($grade->course?->course_code ?? '') . ' — ' . ($grade->course?->course_name ?? 'Course Assessment')"
        subtitle="Policy-scoped academic record"
        class="max-w-2xl"
    >
        <x-slot:icon>
            <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                <path d="M6 12v5c3 3 9 3 12 0v-5" />
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <x-ui.badge tone="success" class="font-mono font-bold">
                Grade {{ $grade->grade_letter }}
            </x-ui.badge>
        </x-slot:badge>

        <dl class="divide-y divide-[var(--color-border-subtle)] text-sm">
            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Course Code</dt>
                <dd class="font-mono font-bold text-[var(--color-accent-ink)]">{{ $grade->course?->course_code }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Course Name</dt>
                <dd class="font-semibold text-[var(--color-ink-primary)] text-right">{{ $grade->course?->course_name }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Score</dt>
                <dd class="font-mono text-base font-bold text-[var(--color-ink-primary)] tabular-nums-data">{{ $grade->score }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Grade Letter</dt>
                <dd>
                    <x-ui.badge tone="success" class="font-mono font-bold">
                        {{ $grade->grade_letter }}
                    </x-ui.badge>
                </dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Lecturer</dt>
                <dd class="font-medium text-[var(--color-ink-secondary)]">{{ $grade->course?->lecturer?->name ?? 'TBA' }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Updated By</dt>
                <dd class="font-medium text-[var(--color-ink-secondary)]">{{ $grade->updatedBy?->name ?? 'Lecturer' }}</dd>
            </div>

            <div class="py-3.5 flex justify-between gap-4">
                <dt class="font-medium text-[var(--color-ink-muted)]">Last Updated</dt>
                <dd class="font-mono text-xs text-[var(--color-ink-muted)] tabular-nums-data">{{ \App\Support\DisplayTime::format($grade->updated_at) }}</dd>
            </div>
        </dl>
    </x-ui.section-card>
@endsection
