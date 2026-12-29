<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('sms.branches.title') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ __('sms.branches.subtitle') }}</p>
        </div>

        @if(!empty($unlimitedBranches))
            <div class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-bold border bg-indigo-50 border-indigo-200 text-indigo-800">
                <x-icon name="building-office" class="w-4 h-4 shrink-0" />
                <span dir="ltr">{{ $usedBranches }} / ∞ {{ __('sms.super_admin.unlimited_label') }}</span>
            </div>
        @elseif($maxBranches !== null)
            @php
                $atLimit = $usedBranches >= $maxBranches;
            @endphp
            <div class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-lg text-xs font-bold border {{ $atLimit ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-indigo-50 border-indigo-200 text-indigo-800' }}">
                <x-icon name="building-office" class="w-4 h-4 shrink-0" />
                <span>{{ __('sms.branches.quota_usage', ['used' => $usedBranches, 'max' => $maxBranches]) }}</span>
            </div>
        @endif
    </div>

    @if($successMessage)
        <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 rounded-lg text-sm">✓ {{ $successMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">✕ {{ $errorMessage }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create / Edit Campus Form -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-2">
                {{ $editingBranchId ? __('sms.branches.edit_heading') : __('sms.branches.add_heading') }}
            </h2>

            <form wire:submit="saveBranch" class="space-y-3">
                <div>
                    <label for="branch_name" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.branches.label_name') }}</label>
                    <input id="branch_name" type="text" wire:model="name" placeholder="{{ __('sms.branches.placeholder_name') }}" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="branch_code" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.branches.label_code') }}</label>
                        <input id="branch_code" type="text" wire:model="code" dir="ltr" placeholder="BR-02" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono uppercase">
                        @error('code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="branch_city" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.branches.label_city') }}</label>
                        <input id="branch_city" type="text" wire:model="city" placeholder="{{ __('sms.branches.placeholder_city') }}" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                        @error('city') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label for="branch_phone" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.branches.label_phone') }}</label>
                    <input id="branch_phone" type="text" wire:model="phone" dir="ltr" placeholder="+923001234567" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg font-mono">
                    @error('phone') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="branch_address" class="block text-xs font-semibold text-slate-600 uppercase mb-1">{{ __('sms.branches.label_address') }}</label>
                    <textarea id="branch_address" wire:model="address" rows="2" placeholder="{{ __('sms.branches.placeholder_address') }}" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg"></textarea>
                    @error('address') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col sm:flex-row gap-2 pt-1">
                    <button type="submit" class="flex-1 py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-sm">
                        {{ $editingBranchId ? __('sms.branches.btn_update') : __('sms.branches.btn_save') }}
                    </button>
                    @if($editingBranchId)
                        <button type="button" wire:click="cancelEdit" class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-sm">
                            {{ __('sms.branches.btn_cancel') }}
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <!-- Branches Table -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('sms.branches.list_heading') }}</h2>
                <span class="text-xs text-slate-500 font-semibold">{{ $branches->count() }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-600">
                    <thead class="bg-slate-50 uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 text-start">{{ __('sms.branches.col_campus') }}</th>
                            <th class="py-3 px-4 text-start">{{ __('sms.branches.col_location') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.branches.col_counts') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.common.status') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('sms.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($branches as $branch)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900">{{ $branch->name }}</span>
                                        @if($branch->is_main)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                {{ __('sms.branches.main_badge') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5">
                                        <span dir="ltr" class="inline-block font-mono text-[11px] text-slate-500">{{ $branch->code }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-800">{{ $branch->city }}</div>
                                    @if($branch->address)
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $branch->address }}</div>
                                    @endif
                                    @if($branch->phone)
                                        <div class="mt-0.5">
                                            <span dir="ltr" class="inline-block font-mono text-[11px] text-slate-500">{{ $branch->phone }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="text-[11px] text-slate-700">
                                        <span class="font-bold">{{ $branch->users_count }}</span> {{ __('sms.branches.staff_label') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        <span class="font-bold">{{ $branch->students_count }}</span> {{ __('sms.branches.students_label') }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $branch->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $branch->status === 'active' ? __('sms.common.active') : __('sms.common.inactive') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="editBranch('{{ $branch->id }}')" class="text-indigo-600 font-bold hover:underline">
                                            {{ __('sms.common.edit') }}
                                        </button>
                                        @if(!$branch->is_main)
                                            <button type="button" wire:click="toggleStatus('{{ $branch->id }}')" class="{{ $branch->status === 'active' ? 'text-amber-700' : 'text-emerald-700' }} font-bold hover:underline">
                                                {{ $branch->status === 'active' ? __('sms.branches.btn_deactivate') : __('sms.branches.btn_activate') }}
                                            </button>
                                            @if($branch->users_count === 0 && $branch->students_count === 0)
                                                <button type="button" wire:click="deleteBranch('{{ $branch->id }}')" class="text-rose-600 font-bold hover:underline">
                                                    {{ __('sms.common.delete') }}
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">{{ __('sms.branches.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
