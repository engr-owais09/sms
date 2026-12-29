@extends('layouts.app')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center py-8 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-sm border border-slate-200 p-8 space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.auth.reset_title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $tenant ? $tenant->name : __('sms.auth.platform_subtitle') }}</p>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset_email" class="block text-xs font-semibold uppercase text-slate-600 mb-1">
                    {{ __('sms.auth.email') }}
                </label>
                <input
                    id="reset_email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="reset_password" class="block text-xs font-semibold uppercase text-slate-600 mb-1">
                    {{ __('sms.auth.new_password') }}
                </label>
                <input
                    id="reset_password"
                    type="password"
                    name="password"
                    required
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="reset_password_confirmation" class="block text-xs font-semibold uppercase text-slate-600 mb-1">
                    {{ __('sms.auth.confirm_password') }}
                </label>
                <input
                    id="reset_password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm transition text-sm">
                {{ __('sms.auth.reset_submit') }}
            </button>
        </form>
    </div>
</div>
@endsection
