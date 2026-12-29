@extends('layouts.app')

@section('content')
<div class="min-h-[70vh] flex items-center justify-center py-8 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-sm border border-slate-200 p-8 space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.auth.forgot_title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.auth.forgot_subtitle') }}</p>
        </div>

        @if(session('status'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="forgot_email" class="block text-xs font-semibold uppercase text-slate-600 mb-1">
                    {{ __('sms.auth.email') }}
                </label>
                <input
                    id="forgot_email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="name@institute.pk"
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-sm transition text-sm">
                {{ __('sms.auth.send_reset_link') }}
            </button>

            <div class="text-center text-xs">
                <a href="{{ route('login') }}" class="text-indigo-600 font-semibold hover:underline">
                    ← {{ __('sms.auth.back_to_login') }}
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
