<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.institute_settings.title') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ __('sms.institute_settings.subtitle') }}</p>
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    <form wire:submit="saveSettings" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Branding & Logo -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.institute_settings.branding_heading') }}</h2>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-2">{{ __('sms.institute_settings.label_logo') }}</label>
                    @if($currentLogoPath)
                        <div class="mb-3 flex items-center gap-3 p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                            <img src="{{ asset('storage/' . $currentLogoPath) }}" alt="Institute logo" class="w-14 h-14 object-contain rounded bg-white border border-slate-200 p-1">
                            <button type="button" wire:click="removeLogo" class="text-xs font-bold text-rose-600 hover:underline">
                                {{ __('sms.institute_settings.btn_remove_logo') }}
                            </button>
                        </div>
                    @endif
                    <input type="file" wire:model="logoFile" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs text-slate-600">
                    @error('logoFile') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="brand_color" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_brand_color') }}</label>
                    <div class="flex items-center gap-3">
                        <input id="brand_color" type="color" wire:model.live="brandColor" class="w-12 h-10 rounded-lg border border-slate-300 cursor-pointer">
                        <label for="brand_color_hex" class="sr-only">{{ __('sms.institute_settings.label_brand_color') }} (Hex)</label>
                        <input id="brand_color_hex" type="text" wire:model.live="brandColor" dir="ltr" class="flex-1 px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                    </div>
                    @error('brandColor') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="default_locale" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_default_locale') }}</label>
                    <select id="default_locale" wire:model="defaultLocale" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                        <option value="en">English (LTR)</option>
                        <option value="ur">اردو (RTL)</option>
                    </select>
                </div>
            </div>

            <!-- Profile & Fee Rules -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('sms.institute_settings.profile_heading') }}</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="inst_name" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_name') }}</label>
                        <input id="inst_name" type="text" wire:model="name" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                        @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="reg_no" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_reg_no') }}</label>
                        <input id="reg_no" type="text" wire:model="registrationNo" dir="ltr" placeholder="REG-2026-001" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                    </div>

                    <div>
                        <label for="contact_phone" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_phone') }}</label>
                        <input id="contact_phone" type="text" wire:model="contactPhone" dir="ltr" placeholder="+923001234567" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                    </div>
                </div>

                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2 pt-2">{{ __('sms.institute_settings.fee_rules_heading') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="fee_due_day" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_due_day') }}</label>
                        <input id="fee_due_day" type="number" min="1" max="28" wire:model="feeDueDay" dir="ltr" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                        @error('feeDueDay') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="late_fee_type" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_late_fee_type') }}</label>
                        <select id="late_fee_type" wire:model="lateFeeType" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                            <option value="fixed">{{ __('sms.institute_settings.late_fixed') }}</option>
                            <option value="percentage">{{ __('sms.institute_settings.late_pct') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="late_fee_amount" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_late_fee_amount') }}</label>
                        <input id="late_fee_amount" type="number" step="0.01" min="0" wire:model="lateFeeAmount" dir="ltr" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                    </div>
                </div>

                <div>
                    <label for="voucher_footer" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_voucher_footer') }}</label>
                    <textarea id="voucher_footer" wire:model="voucherFooterNote" rows="2" placeholder="{{ __('sms.institute_settings.placeholder_voucher_footer') }}" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg"></textarea>
                    @error('voucherFooterNote') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm shadow-sm">
                        {{ __('sms.common.save_changes') }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- WhatsApp / SMS Messaging Test & Recent Delivery Logs -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ __('sms.institute_settings.messaging_heading') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('sms.institute_settings.messaging_subtitle') }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase {{ $messagingDriver === 'http_webhook' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">
                {{ $messagingDriver === 'http_webhook' ? 'Live Webhook' : 'Sandbox Mode' }}
            </span>
        </div>

        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row gap-3 items-end">
            <div class="sm:w-40 w-full">
                <label for="test_msg_channel" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_channel') }}</label>
                <select id="test_msg_channel" wire:model="testChannel" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                    <option value="whatsapp">WhatsApp</option>
                    <option value="sms">SMS</option>
                </select>
            </div>
            <div class="flex-1 w-full">
                <label for="test_msg_recipient" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.institute_settings.label_recipient') }}</label>
                <input id="test_msg_recipient" type="text" wire:model="testRecipient" dir="ltr" placeholder="+923001234567" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                @error('testRecipient') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <button type="button" wire:click="sendTestAlert" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs shrink-0">
                {{ __('sms.institute_settings.btn_send_test') }}
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-600">
                <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-4 text-start">Channel</th>
                        <th class="py-2.5 px-4 text-start">Recipient</th>
                        <th class="py-2.5 px-4 text-start">Message</th>
                        <th class="py-2.5 px-4 text-center">{{ __('sms.common.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentDeliveries ?? [] as $d)
                        <tr>
                            <td class="py-2.5 px-4 uppercase font-semibold">{{ $d->channel }}</td>
                            <td class="py-2.5 px-4 font-mono" dir="ltr">{{ $d->recipient }}</td>
                            <td class="py-2.5 px-4 max-w-md truncate">{{ $d->message }}</td>
                            <td class="py-2.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $d->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : ($d->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ str_replace('_', ' ', $d->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400">{{ __('sms.institute_settings.no_deliveries') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
