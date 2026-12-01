@extends('layouts.app')

@section('title', 'Manage Announcements')
@section('heading', 'Manage Campus Announcements')
@section('subheading', 'Publish, edit, or delete official institutional announcements.')

@section('content')
    <div class="space-y-6">
        <section aria-label="Publish Announcement" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900">Publish New Announcement</h2>
            <p class="mt-1 text-xs text-slate-600">Signed in as Administrator: <strong class="font-semibold text-slate-800">{{ $admin->name }}</strong> (<span class="font-mono">{{ $admin->user_code }}</span>)</p>

            <form method="POST" action="{{ route('admin.announcements.store') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="title" class="block text-sm font-semibold text-slate-800">
                        Title <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        maxlength="255"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="content" class="block text-sm font-semibold text-slate-800">
                        Content <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <textarea
                        id="content"
                        name="content"
                        rows="4"
                        required
                        maxlength="5000"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >{{ old('content') }}</textarea>
                </div>

                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
                    Publish Announcement
                </button>
            </form>
        </section>

        <section aria-label="Published Announcements" class="space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Published Campus Announcements</h2>

            @forelse ($announcements as $announcement)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                    <div class="border-b border-slate-100 pb-4">
                        <h3 class="text-base font-bold text-slate-900">{{ $announcement->title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-700 max-w-prose">{{ $announcement->content }}</p>
                        <p class="mt-2 text-xs text-slate-500">
                            Posted by <span class="font-medium text-slate-700">{{ $announcement->author?->name ?? 'Administrator' }}</span> on <span class="font-mono">{{ $announcement->created_at }}</span>
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="title-{{ $announcement->id }}" class="block text-xs font-semibold text-slate-700">Edit Title</label>
                            <input
                                id="title-{{ $announcement->id }}"
                                name="title"
                                type="text"
                                value="{{ $announcement->title }}"
                                required
                                maxlength="255"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >
                        </div>

                        <div>
                            <label for="content-{{ $announcement->id }}" class="block text-xs font-semibold text-slate-700">Edit Content</label>
                            <textarea
                                id="content-{{ $announcement->id }}"
                                name="content"
                                rows="3"
                                required
                                maxlength="5000"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                            >{{ $announcement->content }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition-colors cursor-pointer">
                                Save Changes
                            </button>
                        </div>
                    </form>

                    <div class="flex justify-end border-t border-slate-100 pt-3">
                        <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" data-confirm="Delete this campus announcement permanently?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700 transition-colors cursor-pointer">
                                Delete Announcement
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
                    No announcements have been published yet.
                </div>
            @endforelse
        </section>
    </div>
@endsection
