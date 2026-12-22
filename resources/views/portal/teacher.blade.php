@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ __('sms.portals.teacher_title') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $user->name }} • {{ $tenant->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tenant.attendance.register') }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-lg">{{ __('sms.portals.mark_attendance') }}</a>
            <a href="{{ route('tenant.exams.marks') }}" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-lg">{{ __('sms.portals.enter_marks') }}</a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-5 py-3 border-b border-slate-200 font-bold text-sm text-slate-900">{{ __('sms.portals.my_timetable') }}</div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 font-semibold">
                    <tr>
                        <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_day') }}</th>
                        <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_period') }}</th>
                        <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_class_section') }}</th>
                        <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_subject') }}</th>
                        <th class="py-2.5 px-4 text-start">{{ __('sms.portals.col_room') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($timetable as $slot)
                        <tr>
                            <td class="py-2.5 px-4 font-semibold">{{ __('sms.timetable.days.' . $slot->day_of_week) }}</td>
                            <td class="py-2.5 px-4">{{ $slot->period->label ?? '—' }}</td>
                            <td class="py-2.5 px-4">{{ $slot->section->schoolClass->name ?? '' }} - {{ $slot->section->name ?? '' }}</td>
                            <td class="py-2.5 px-4 font-bold text-slate-900">{{ $slot->subject->name ?? '—' }}</td>
                            <td class="py-2.5 px-4 font-mono">{{ $slot->room->room_code ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('sms.portals.no_slots') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
