@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.super_admin.audit_logs_title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.super_admin.audit_logs_subtitle') }}</p>
        </div>
        <a href="{{ route('super-admin.dashboard') }}" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
            ← {{ __('sms.nav.tenants') }}
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_timestamp') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_actor') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_institute_name') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_event') }}</th>
                        <th class="py-3 px-4 text-start">{{ __('sms.super_admin.col_details') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono whitespace-nowrap" dir="ltr">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="py-3 px-4">{{ $log->tenant?->name ?? 'Platform' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[11px]">
                                    {{ str_replace('_', ' ', $log->action) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-slate-500 max-w-md truncate" dir="ltr">
                                {{ is_array($log->metadata) ? json_encode($log->metadata) : ($log->metadata ?? '—') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">{{ __('sms.super_admin.no_audit_logs') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
