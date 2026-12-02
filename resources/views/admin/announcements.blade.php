@extends('layouts.app')

@section('title', 'Manage Announcements')
@section('heading', 'Manage Campus Announcements')
@section('subheading', 'Publish, edit, or delete official institutional announcements.')

@section('content')
    <div class="space-y-6">
        <x-ui.section-card
            aria-label="Publish Announcement"
            title="Publish New Announcement"
            :subtitle="'Signed in as Administrator: ' . $admin->name . ' (' . $admin->user_code . ')'"
        >
            <x-slot:icon>
                <svg class="size-5" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 11 18-5v12L3 14v-3z" />
                    <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6" />
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <x-ui.badge tone="info">Campus Broadcast</x-ui.badge>
            </x-slot:badge>

            <form method="POST" action="{{ route('admin.announcements.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="title" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Title <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        maxlength="255"
                        class="ui-input mt-1.5"
                    >
                </div>

                <div>
                    <label for="content" class="block text-sm font-semibold text-[var(--color-ink-primary)]">
                        Content <span class="text-[var(--color-critical-ink)]" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="content"
                        name="content"
                        rows="4"
                        required
                        maxlength="5000"
                        class="ui-input mt-1.5"
                    >{{ old('content') }}</textarea>
                </div>

                <button type="submit" class="ui-btn-primary px-5">
                    Publish Announcement
                </button>
            </form>
        </x-ui.section-card>

        <section aria-label="Published Announcements" class="space-y-4">
            <h2 class="text-lg font-bold text-[var(--color-ink-primary)]">Published Campus Announcements</h2>

            @forelse ($announcements as $announcement)
                <x-ui.notice-card
                    heading-tag="h3"
                    :title="$announcement->title"
                    badge="Official Notice"
                    badge-tone="info"
                    :author="$announcement->author?->name ?? 'Administrator'"
                    :timestamp="$announcement->created_at"
                >
                    {{ $announcement->content }}

                    <x-slot:footer>
                        <div class="space-y-4">
                            <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" class="space-y-3">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="title-{{ $announcement->id }}" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Edit Title</label>
                                    <input
                                        id="title-{{ $announcement->id }}"
                                        name="title"
                                        type="text"
                                        value="{{ $announcement->title }}"
                                        required
                                        maxlength="255"
                                        class="ui-input mt-1"
                                    >
                                </div>

                                <div>
                                    <label for="content-{{ $announcement->id }}" class="block text-xs font-semibold text-[var(--color-ink-secondary)]">Edit Content</label>
                                    <textarea
                                        id="content-{{ $announcement->id }}"
                                        name="content"
                                        rows="3"
                                        required
                                        maxlength="5000"
                                        class="ui-input mt-1"
                                    >{{ $announcement->content }}</textarea>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <button type="submit" class="ui-btn-secondary text-xs">
                                        Save Changes
                                    </button>
                                </div>
                            </form>

                            <div class="flex justify-end border-t border-[var(--color-border-subtle)] pt-3">
                                <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" data-confirm="Delete this campus announcement permanently?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ui-btn-danger text-xs">
                                        Delete Announcement
                                    </button>
                                </form>
                            </div>
                        </div>
                    </x-slot:footer>
                </x-ui.notice-card>
            @empty
                <x-ui.empty-state message="No announcements have been published yet." />
            @endforelse
        </section>
    </div>
@endsection
