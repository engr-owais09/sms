<div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <!-- Progress Indicator Header -->
    <div class="bg-slate-900 text-white p-6 sm:p-8">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">
                {{ $isRtl ? 'آن بورڈنگ وزرڈ' : 'Institute Setup Wizard' }}
            </span>
            <span class="text-sm font-medium text-slate-300">
                {{ $isRtl ? "مرحلہ {$currentStep} از {$totalSteps}" : "Step {$currentStep} of {$totalSteps}" }}
            </span>
        </div>
        
        <!-- Progress Bar -->
        <div class="w-full bg-slate-800 rounded-full h-2">
            <div class="bg-indigo-500 h-2 rounded-full transition-all duration-300" style="width: {{ ($currentStep / $totalSteps) * 100 }}%"></div>
        </div>
    </div>

    <div class="p-6 sm:p-8">
        <!-- Anti-abuse Honeypot -->
        <div class="hidden" aria-hidden="true">
            <label for="website_url_trap">Website</label>
            <input id="website_url_trap" type="text" wire:model="websiteUrl" tabindex="-1" autocomplete="off">
        </div>

        @if($antiAbuseError)
            <div class="mb-5 bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 rounded-lg text-sm">
                ✕ {{ $antiAbuseError }}
            </div>
        @endif

        <!-- STEP 1: Institute Type Selection -->
        @if($currentStep === 1)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'اپنے تعلیمی ادارے کی قسم منتخب کریں' : 'Select your Institute Type' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'ہم آپ کے منتخب کردہ ماڈل کے مطابق ماڈیولز اور ترتیبات خودکار بنائیں گے۔' : 'We will customize default workflows, terminology, and modules based on your model.' }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <label class="relative flex flex-col p-5 border-2 rounded-xl cursor-pointer transition-all {{ $type === 'school' ? 'border-indigo-600 bg-indigo-50/40 shadow-sm' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" wire:model.live="type" value="school" class="sr-only">
                        <div class="flex items-center justify-between mb-3">
                            <span class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xl">🏫</span>
                            @if($type === 'school')
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs">✓</span>
                            @endif
                        </div>
                        <span class="font-bold text-lg text-slate-900">{{ $isRtl ? 'اسکول (K-12)' : 'Formal School (K-12)' }}</span>
                        <span class="text-xs text-slate-500 mt-1">
                            {{ $isRtl ? 'کلاسز، سیکشنز، سالانہ امتحانات، حاضری، اور باقاعدہ فیس چالان۔' : 'Academic years, classes, sections, promotions, daily homeroom attendance, and term report cards.' }}
                        </span>
                    </label>

                    <label class="relative flex flex-col p-5 border-2 rounded-xl cursor-pointer transition-all {{ $type === 'academy' ? 'border-indigo-600 bg-indigo-50/40 shadow-sm' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" wire:model.live="type" value="academy" class="sr-only">
                        <div class="flex items-center justify-between mb-3">
                            <span class="w-10 h-10 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xl">🎓</span>
                            @if($type === 'academy')
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs">✓</span>
                            @endif
                        </div>
                        <span class="font-bold text-lg text-slate-900">{{ $isRtl ? 'اکیڈمی / کوچنگ سینٹر' : 'Academy / Coaching Center' }}</span>
                        <span class="text-xs text-slate-500 mt-1">
                            {{ $isRtl ? 'مضامین، بیجز، کریش کورسز، انٹری ٹیسٹ، اور قسط وار فیس ماڈل۔' : 'Programs, dynamic courses, rolling batches, flexible subject enrollment, and installment fee plans.' }}
                        </span>
                    </label>

                    <label class="relative flex flex-col p-5 border-2 rounded-xl cursor-pointer transition-all {{ in_array($type, ['hybrid', 'both'], true) ? 'border-indigo-600 bg-indigo-50/40 shadow-sm' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" wire:model.live="type" value="hybrid" class="sr-only">
                        <div class="flex items-center justify-between mb-3">
                            <span class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xl">🏛️</span>
                            @if(in_array($type, ['hybrid', 'both'], true))
                                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs">✓</span>
                            @endif
                        </div>
                        <span class="font-bold text-lg text-slate-900">{{ $isRtl ? 'ہائبرڈ (اسکول + اکیڈمی)' : 'Hybrid (School + Academy)' }}</span>
                        <span class="text-xs text-slate-500 mt-1">
                            {{ $isRtl ? 'صبح باقاعدہ اسکول اور شام کوچنگ بیجز ایک ہی کیمپس میں۔' : 'Combined morning K-12 school classes and evening coaching batches on one unified ledger.' }}
                        </span>
                    </label>
                </div>

                @if(isset($plans) && $plans->isNotEmpty())
                    <div class="mt-7 pt-6 border-t border-slate-200 space-y-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ __('sms.onboarding.plan_heading') }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ __('sms.onboarding.plan_subtitle') }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($plans as $plan)
                                <label class="p-4 border-2 rounded-xl cursor-pointer transition-all {{ $selectedPlanCode === $plan->code ? 'border-indigo-600 bg-indigo-50/40 shadow-sm' : 'border-slate-200 hover:border-slate-300' }}">
                                    <input type="radio" wire:model.live="selectedPlanCode" value="{{ $plan->code }}" class="sr-only">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-sm text-slate-900"><bdi dir="ltr">{{ $plan->name }}</bdi></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $plan->billingCycleLabel() }} · {{ $plan->pricingModelLabel() }}</div>
                                        </div>
                                        @if($selectedPlanCode === $plan->code)
                                            <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs shrink-0">✓</span>
                                        @endif
                                    </div>
                                    <div class="mt-2 font-mono text-xs font-bold text-indigo-700" dir="ltr">
                                        PKR {{ number_format((float) $plan->price_pkr, 0) }}
                                        @if($plan->isPerStudentRent())
                                            <span class="text-emerald-700">+ PKR {{ number_format($plan->startingStudentRatePkr(), 0) }}→{{ number_format($plan->lowestStudentRatePkr(), 0) }}/stu/mo</span>
                                        @endif
                                    </div>
                                    @if($plan->unlimited_students && $plan->unlimited_campuses)
                                        <div class="text-[10px] text-slate-600 mt-1">
                                            ✓ Unlimited Students & Campuses (1 incl.{{ (float) $plan->extra_campus_rate_pkr > 0 ? ', +PKR ' . number_format((float) $plan->extra_campus_rate_pkr, 0) . '/extra' : '' }})
                                        </div>
                                    @endif
                                    @if($plan->promo_badge)
                                        <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900">
                                            <bdi dir="ltr">{{ $plan->promo_badge }}</bdi>
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                        <div class="pt-2 space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                {{ __('sms.onboarding.activation_heading') }}
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="p-3.5 border-2 rounded-xl cursor-pointer {{ $activationMode === 'trial' ? 'border-emerald-600 bg-emerald-50/40' : 'border-slate-200' }}">
                                    <input type="radio" wire:model.live="activationMode" value="trial" class="sr-only">
                                    <div class="font-bold text-sm text-slate-900">{{ __('sms.onboarding.mode_trial_title') }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ __('sms.onboarding.mode_trial_desc') }}</div>
                                </label>
                                <label class="p-3.5 border-2 rounded-xl cursor-pointer {{ $activationMode === 'paid' ? 'border-indigo-600 bg-indigo-50/40' : 'border-slate-200' }}">
                                    <input type="radio" wire:model.live="activationMode" value="paid" class="sr-only">
                                    <div class="font-bold text-sm text-slate-900">{{ __('sms.onboarding.mode_paid_title') }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ __('sms.onboarding.mode_paid_desc') }}</div>
                                </label>
                            </div>

                            @if($activationMode === 'paid')
                                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                                    <p class="text-xs text-amber-900">{{ __('sms.onboarding.paid_instructions') }}</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="onb_payment_method" class="block text-[11px] font-semibold text-slate-700 uppercase mb-1">{{ __('sms.onboarding.payment_method') }}</label>
                                            <select id="onb_payment_method" wire:model.live="paymentMethod" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                                                <option value="bank_transfer">Bank Transfer</option>
                                                <option value="jazzcash">JazzCash</option>
                                                <option value="easypaisa">Easypaisa</option>
                                                <option value="1bill">1Link 1Bill</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label for="onb_payment_ref" class="block text-[11px] font-semibold text-slate-700 uppercase mb-1">{{ __('sms.onboarding.payment_reference') }}</label>
                                            <input id="onb_payment_ref" type="text" wire:model="paymentReference" dir="ltr" placeholder="e.g. TXN-98451230" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white font-mono">
                                            @error('paymentReference') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- STEP 2: Legal Profile -->
        @if($currentStep === 2)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'ادارے کی بنیادی معلومات' : 'Institute Basic Information' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'یہ معلومات فیس چالان اور سرکاری دستاویزات پر ظاہر ہوں گی۔' : 'This information will be displayed on fee vouchers and student credentials.' }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'ادارے کا نام' : 'Institute Legal Name' }} *</label>
                        <input type="text" wire:model="name" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="{{ $isRtl ? 'مثلاً: آکسفورڈ گرائمر اسکول' : 'e.g. Beaconhouse Cambridge Campus' }}">
                        @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'ورک اسپیس سب ڈومین' : 'Workspace Subdomain (Slug)' }} *</label>
                            <div class="flex rounded-lg shadow-sm">
                                <input type="text" wire:model="slug" class="flex-1 px-3.5 py-2.5 border border-slate-300 rounded-s-lg focus:ring-2 focus:ring-indigo-500" placeholder="beacon">
                                <span dir="ltr" class="inline-flex items-center px-3 rounded-e-lg border border-s-0 border-slate-300 bg-slate-50 text-slate-500 text-xs">.{{ $baseDomain ?? config('app.base_domain', 'educore.test') }}</span>
                            </div>
                            @error('slug') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'رجسٹریشن نمبر' : 'Registration / License No.' }}</label>
                            <input type="text" wire:model="registrationNo" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="REG-2026-9901">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'رابطہ ای میل' : 'Official Email' }} *</label>
                            <input type="email" wire:model="email" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="admin@institute.pk">
                            @error('email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'فون نمبر' : 'Phone Number' }} *</label>
                            <input type="text" wire:model="phone" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="03001234567">
                            @error('phone') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'شہر' : 'City' }} *</label>
                            <input type="text" wire:model="city" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="Karachi">
                            @error('city') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'ایڈمنسٹریٹر پاس ورڈ' : 'Owner Account Password' }} *</label>
                        <input type="password" wire:model="ownerPassword" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500" placeholder="{{ $isRtl ? 'کم از کم 8 حروف' : 'Minimum 8 characters' }}">
                        @error('ownerPassword') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 3: Branding & Locale -->
        @if($currentStep === 3)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'برانڈنگ اور زبان کی ترتیب' : 'Branding & Language Preferences' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'اپنے پورٹل کی رنگت اور بنیادی زبان کا انتخاب کریں۔' : 'Select your theme brand color and default portal language.' }}
                </p>

                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">{{ $isRtl ? 'بنیادی زبان' : 'Default Interface Language' }}</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="p-4 border-2 rounded-xl flex items-center justify-between cursor-pointer {{ $defaultLocale === 'en' ? 'border-indigo-600 bg-indigo-50/30' : 'border-slate-200' }}">
                                <input type="radio" wire:model.live="defaultLocale" value="en" class="sr-only">
                                <span class="font-semibold text-slate-800">English (LTR)</span>
                                @if($defaultLocale === 'en') <span class="text-indigo-600 font-bold">✓</span> @endif
                            </label>

                            <label class="p-4 border-2 rounded-xl flex items-center justify-between cursor-pointer {{ $defaultLocale === 'ur' ? 'border-indigo-600 bg-indigo-50/30' : 'border-slate-200' }}">
                                <input type="radio" wire:model.live="defaultLocale" value="ur" class="sr-only">
                                <span class="font-semibold text-slate-800">اردو (RTL)</span>
                                @if($defaultLocale === 'ur') <span class="text-indigo-600 font-bold">✓</span> @endif
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">{{ $isRtl ? 'برانڈ رنگ' : 'Primary Brand Color' }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" wire:model="brandColor" class="w-12 h-12 rounded-lg cursor-pointer border border-slate-300">
                            <span class="text-sm font-mono text-slate-600">{{ $brandColor }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 4: Primary Branch -->
        @if($currentStep === 4)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'مرکزی کیمپس کی تفصیلات' : 'Primary Campus / Branch Configuration' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'آپ بعد میں مزید کیمپس بھی شامل کر سکتے ہیں۔' : 'Every institute has at least one main branch. You can add more campuses later.' }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'کیمپس کا نام' : 'Campus / Branch Name' }} *</label>
                        <input type="text" wire:model="branchName" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="Main Campus">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'کیمپس کا پتہ' : 'Campus Address' }}</label>
                        <textarea wire:model="branchAddress" rows="3" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="{{ $isRtl ? 'مثلاً: بلاک 5، گلشن اقبال، کراچی' : 'e.g. Plot 12-B, Sector F-8, Islamabad' }}"></textarea>
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 5: Academic Calendar -->
        @if($currentStep === 5)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'تعلیمی کیلنڈر اور سیشن' : 'Academic Calendar & Session' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'موجودہ فعال سیشن کی تاریخیں درج کریں۔' : 'Configure the dates and operational days for your current academic session.' }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'سیشن کا نام' : 'Session Title' }} *</label>
                        <input type="text" wire:model="sessionName" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'آغاز کی تاریخ' : 'Session Start Date' }} *</label>
                            <input type="date" wire:model="startDate" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'اختتام کی تاریخ' : 'Session End Date' }} *</label>
                            <input type="date" wire:model="endDate" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg">
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 6: Starter Cohort Templates -->
        @if($currentStep === 6)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'ابتدائی کلاسز اور کورسز کے ٹیمپلیٹس' : 'Starter Classes / Program Templates' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'خالی ڈیش بورڈ کے بجائے، ہم آپ کے لیے یہ معیاری ڈھانچہ پہلے سے تیار کر دیں گے۔' : 'To avoid starting with an empty workspace, we pre-seed these standard Pakistani educational cohorts.' }}
                </p>

                <div class="space-y-3">
                    @foreach($selectedTemplates as $index => $tmpl)
                        <div class="flex items-center justify-between p-3.5 rounded-lg border border-slate-200 bg-slate-50">
                            <span class="font-medium text-slate-800 text-sm">✓ {{ $tmpl }}</span>
                            <span class="text-xs bg-indigo-100 text-indigo-700 font-semibold px-2 py-0.5 rounded">
                                {{ $isRtl ? 'خودکار فعال' : 'Auto Seeded' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- STEP 7: Fee Configuration -->
        @if($currentStep === 7)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'فیس پالیسی اور چالان ترتیبات' : 'Fee Rules & Voucher Defaults' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'ماہانہ فیس چالان کی آخری تاریخ اور لیٹ فائن پالیسی۔' : 'Configure monthly fee challan due dates and late payment penalties.' }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'ماہانہ آخری تاریخ' : 'Monthly Due Day' }} *</label>
                        <select wire:model="feeDueDay" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg">
                            <option value="5">5th of every month</option>
                            <option value="10">10th of every month</option>
                            <option value="15">15th of every month</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $isRtl ? 'تاخیری فیس جرمانہ (روپے)' : 'Late Payment Fine (PKR)' }} *</label>
                        <input type="number" wire:model="lateFeeAmount" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg" placeholder="500">
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 8: Staff Invitations -->
        @if($currentStep === 8)
            <div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'اسٹاف اور ایڈمنسٹریٹر کی شمولیت' : 'Staff & Leadership Invitations' }}
                </h2>
                <p class="text-sm text-slate-500 mb-6">
                    {{ $isRtl ? 'اپنے پرنسپل یا چیف کیشئر کو دعوت نامہ بھیجیں (اختیاری)۔' : 'Invite your Principal, Academic In-charge, or Head Cashier to collaborate.' }}
                </p>

                <div class="space-y-4">
                    <div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">{{ $isRtl ? 'پرنسپل / اکیڈمک ہیڈ' : 'Principal / Academic Head' }}</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" wire:model="principalName" class="px-3.5 py-2 border border-slate-300 rounded-lg text-sm" placeholder="{{ $isRtl ? 'نام' : 'Full Name' }}">
                            <input type="email" wire:model="principalEmail" class="px-3.5 py-2 border border-slate-300 rounded-lg text-sm" placeholder="{{ $isRtl ? 'ای میل' : 'Email Address' }}">
                        </div>
                    </div>

                    <div class="p-4 border border-slate-200 rounded-xl bg-slate-50/50">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">{{ $isRtl ? 'اکاؤنٹنٹ / کیشئر' : 'Accountant / Cashier' }}</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" wire:model="cashierName" class="px-3.5 py-2 border border-slate-300 rounded-lg text-sm" placeholder="{{ $isRtl ? 'نام' : 'Full Name' }}">
                            <input type="email" wire:model="cashierEmail" class="px-3.5 py-2 border border-slate-300 rounded-lg text-sm" placeholder="{{ $isRtl ? 'ای میل' : 'Email Address' }}">
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- STEP 9: Completion & Launch -->
        @if($currentStep === 9)
            <div class="text-center py-6">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 font-bold">
                    ✓
                </div>
                <h2 class="text-2xl font-bold text-slate-900 mb-2">
                    {{ $isRtl ? 'مبارک ہو! آپ کا ورک اسپیس تیار ہے' : 'Congratulations! Your Workspace is Ready' }}
                </h2>
                <p class="text-sm text-slate-600 max-w-md mx-auto mb-6">
                    {{ $isRtl ? 'آپ کا تعلیمی پورٹل، ڈیٹابیس آئسولیشن، اور ابتدائی کلاسز کامیابی کے ساتھ تشکیل پا چکے ہیں۔' : 'Your isolated tenant database context, user roles, and initial templates have been seeded successfully.' }}
                </p>

                @if($activationMode === 'paid')
                    <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 max-w-md mx-auto mb-5 text-start text-xs">
                        <div class="font-bold text-sm mb-1">{{ __('sms.onboarding.pending_verification_title') }}</div>
                        <p>{{ __('sms.onboarding.pending_verification_desc', ['ref' => $paymentReference]) }}</p>
                    </div>
                @endif

                <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 max-w-md mx-auto mb-6 text-start">
                    <span class="block text-xs font-semibold text-indigo-700 uppercase tracking-wider mb-1">
                        {{ $isRtl ? 'ورک اسپیس کا پتہ' : 'Direct Workspace URL' }}
                    </span>
                    <a href="{{ $workspaceUrl }}" class="font-mono text-sm text-indigo-900 font-bold underline break-all">
                        {{ $workspaceUrl }}
                    </a>
                </div>

                <a href="{{ $workspaceUrl }}" class="inline-flex items-center px-6 py-3 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow hover:bg-indigo-700 transition-all">
                    {{ $isRtl ? 'ڈیش بورڈ پر جائیں' : 'Enter Institute Dashboard →' }}
                </a>
            </div>
        @endif

        <!-- Action Navigation Buttons -->
        @if($currentStep < 9)
            <div class="mt-8 pt-6 border-t border-slate-200 flex items-center justify-between">
                @if($currentStep > 1)
                    <button type="button" wire:click="previousStep" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 font-semibold text-sm hover:bg-slate-50 transition-all">
                        {{ $isRtl ? '← واپس' : '← Previous' }}
                    </button>
                @else
                    <div></div>
                @endif

                <button type="button" wire:click="nextStep" class="px-6 py-2.5 rounded-lg bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 shadow-sm transition-all flex items-center gap-2">
                    <span>{{ $currentStep === 8 ? ($isRtl ? 'ورک اسپیس مکمل کریں' : 'Finish & Launch') : ($isRtl ? 'اگلا مرحلہ →' : 'Continue →') }}</span>
                </button>
            </div>
        @endif
    </div>
</div>
