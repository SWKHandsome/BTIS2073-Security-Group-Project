@extends('layouts.app')

@section('title', 'Course Management')
@section('heading', 'Lightweight Course Management')
@section('subheading', 'Create courses with programme auto-enrollment and manage lecturer assignments and schedules.')

@section('content')
    <div class="space-y-6">
        <section aria-label="Create Course" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900">Create New Course &amp; Auto-Enroll Students</h2>
            <p class="mt-1 text-xs text-slate-600">Creating a course automatically enrolls all active and pending students matching the selected programme.</p>

            <form method="POST" action="{{ route('admin.courses.store') }}" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
                @csrf

                <div class="sm:col-span-2">
                    <label for="course_code" class="block text-sm font-semibold text-slate-800">
                        Course Code <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="course_code"
                        name="course_code"
                        type="text"
                        value="{{ old('course_code') }}"
                        required
                        maxlength="20"
                        placeholder="e.g. BTIS2093"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-3">
                    <label for="course_name" class="block text-sm font-semibold text-slate-800">
                        Course Name <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="course_name"
                        name="course_name"
                        type="text"
                        value="{{ old('course_name') }}"
                        required
                        maxlength="255"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="programme" class="block text-sm font-semibold text-slate-800">
                        Programme <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="programme"
                        name="programme"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                        <option value="BIT" @selected(old('programme') === 'BIT')>BIT</option>
                        <option value="BCS" @selected(old('programme') === 'BCS')>BCS</option>
                        <option value="ALL" @selected(old('programme') === 'ALL')>ALL (All Programmes)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="lecturer_id" class="block text-sm font-semibold text-slate-800">
                        Assigned Lecturer <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="lecturer_id"
                        name="lecturer_id"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                        @foreach ($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected((string) old('lecturer_id') === (string) $lecturer->id)>
                                {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label for="schedule_info" class="block text-sm font-semibold text-slate-800">
                        Schedule &amp; Venue <span class="text-red-700" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="schedule_info"
                        name="schedule_info"
                        type="text"
                        value="{{ old('schedule_info') }}"
                        required
                        maxlength="255"
                        placeholder="e.g. Fri 14:00-17:00, Lab B301"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-12 flex justify-end">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-sky-700 px-5 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition-colors cursor-pointer">
                        Create Course
                    </button>
                </div>
            </form>
        </section>

        <section aria-label="Existing Courses" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Campus Courses</h2>
                    <p class="text-xs text-slate-600">Signed in as Administrator: <strong class="font-semibold text-slate-800">{{ $admin->name }}</strong> (<span class="font-mono">{{ $admin->user_code }}</span>)</p>
                </div>
                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums-data">
                    {{ $courses->count() }} Course(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Course Code</th>
                            <th scope="col" class="px-4 py-3.5">Course Name</th>
                            <th scope="col" class="px-4 py-3.5">Programme</th>
                            <th scope="col" class="px-4 py-3.5">Enrolled Students</th>
                            <th scope="col" class="px-4 py-3.5">Assigned Lecturer &amp; Schedule</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($courses as $course)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="whitespace-nowrap px-4 py-4 font-mono text-xs font-bold text-sky-900">
                                    {{ $course->course_code }}
                                </td>
                                <td class="px-4 py-4 font-medium text-slate-900">
                                    {{ $course->course_name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        {{ $course->programme }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 font-mono font-semibold text-slate-900 tabular-nums-data">
                                    {{ $course->enrollments_count }}
                                </td>
                                <td class="px-4 py-4">
                                    <form method="POST" action="{{ route('admin.courses.update', $course) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')

                                        <div>
                                            <label for="lecturer-{{ $course->id }}" class="block text-xs font-semibold text-slate-700">Lecturer</label>
                                            <select
                                                id="lecturer-{{ $course->id }}"
                                                name="lecturer_id"
                                                required
                                                class="mt-1 block min-h-11 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                                            >
                                                @foreach ($lecturers as $lecturer)
                                                    <option value="{{ $lecturer->id }}" @selected((int) $course->lecturer_id === (int) $lecturer->id)>
                                                        {{ $lecturer->user_code }} &mdash; {{ $lecturer->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="min-w-48 flex-1">
                                            <label for="schedule-{{ $course->id }}" class="block text-xs font-semibold text-slate-700">Schedule</label>
                                            <input
                                                id="schedule-{{ $course->id }}"
                                                name="schedule_info"
                                                type="text"
                                                value="{{ $course->schedule_info }}"
                                                required
                                                maxlength="255"
                                                class="mt-1 block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                                            >
                                        </div>

                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition-colors cursor-pointer">
                                            Update Assignment
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
