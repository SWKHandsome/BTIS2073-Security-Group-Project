@extends('layouts.app')

@section('title', 'Campus Announcements')
@section('heading', 'Campus Announcements')
@section('subheading', 'Official security advisories, academic schedules, and institutional bulletins.')

@section('content')
    <div class="space-y-4">
        @forelse ($announcements as $announcement)
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-lg font-bold text-slate-900">{{ $announcement->title }}</h2>
                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-900">
                        Official Notice
                    </span>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-slate-700 max-w-prose">{{ $announcement->content }}</p>
                <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                    Posted by <span class="font-medium text-slate-700">{{ $announcement->author?->name ?? 'Campus Administration' }}</span> on <span class="font-mono">{{ $announcement->created_at }}</span>
                </p>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                No campus announcements have been posted yet.
            </div>
        @endforelse
    </div>
@endsection
