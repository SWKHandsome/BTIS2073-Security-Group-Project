@extends('layouts.app')

@section('title', 'Campus Announcements')
@section('heading', 'Campus Announcements')
@section('subheading', 'Official security advisories, academic schedules, and institutional bulletins.')

@section('content')
    <div class="space-y-4">
        @forelse ($announcements as $announcement)
            <x-ui.notice-card
                :title="$announcement->title"
                badge="Official Notice"
                badge-tone="info"
                :author="$announcement->author?->name ?? 'Campus Administration'"
                :timestamp="$announcement->created_at"
            >
                {{ $announcement->content }}
            </x-ui.notice-card>
        @empty
            <x-ui.empty-state message="No campus announcements have been posted yet." />
        @endforelse
    </div>
@endsection
