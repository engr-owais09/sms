<?php

namespace App\Modules\Institute\Livewire;

use App\Core\Audit\Services\TenantAuditService;
use App\Core\Notifications\Models\NotificationDelivery;
use App\Core\Notifications\Services\MessagingGatewayService;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Institute\Models\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class InstituteSettingsManager extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $defaultLocale = 'en';
    public string $registrationNo = '';
    public string $contactPhone = '';
    public string $brandColor = '#1e40af';
    public int $feeDueDay = 10;
    public string $lateFeeType = 'fixed';
    public float $lateFeeAmount = 500.00;
    public string $voucherFooterNote = '';

    public ?string $currentLogoPath = null;
    public $logoFile = null;

    public string $testChannel = 'whatsapp';
    public string $testRecipient = '';

    public ?string $successMessage = null;
    public ?string $errorMessage = null;

    protected function authorizeActor(): User
    {
        $actor = auth()->user();
        if (!$actor) {
            throw new AuthenticationException('Unauthenticated.');
        }

        $tenant = app(TenantContext::class)->getTenant();
        if (!$actor->isSuperAdmin() && (!$tenant || $actor->tenant_id !== $tenant->id)) {
            throw new AuthorizationException('You do not belong to this workspace.');
        }

        if (!$actor->isSuperAdmin() && !$actor->can('institute.edit_settings')) {
            throw new AuthorizationException('You do not have permission to edit institute settings.');
        }

        return $actor;
    }

    public function mount(): void
    {
        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return;
        }

        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        $this->name = (string) $tenant->name;
        $this->defaultLocale = in_array($tenant->default_locale, ['en', 'ur'], true) ? $tenant->default_locale : 'en';
        $this->registrationNo = (string) ($settings['registration_no'] ?? '');
        $this->contactPhone = (string) ($settings['contact_phone'] ?? '');
        $this->brandColor = (string) ($settings['brand_color'] ?? '#1e40af');
        $this->feeDueDay = (int) ($settings['fee_due_day'] ?? 10);
        $rawLateFeeType = $settings['late_fee_type'] ?? 'fixed';
        $this->lateFeeType = in_array($rawLateFeeType, ['fixed', 'percentage'], true) ? $rawLateFeeType : 'fixed';
        $this->lateFeeAmount = (float) ($settings['late_fee_amount'] ?? 500.00);
        $this->voucherFooterNote = (string) ($settings['voucher_footer_note'] ?? '');
        $this->currentLogoPath = $settings['logo_path'] ?? null;
    }

    public function saveSettings(): void
    {
        $actor = $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            $this->errorMessage = __('sms.institute_settings.err_no_tenant');
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'defaultLocale' => ['required', 'in:en,ur'],
            'registrationNo' => ['nullable', 'string', 'max:60'],
            'contactPhone' => ['nullable', 'string', 'max:50'],
            'brandColor' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'feeDueDay' => ['required', 'integer', 'between:1,28'],
            'lateFeeType' => ['required', 'in:fixed,percentage'],
            'lateFeeAmount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'voucherFooterNote' => ['nullable', 'string', 'max:300'],
            'logoFile' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $settings = is_array($tenant->settings) ? $tenant->settings : [];

        if ($this->logoFile) {
            if (!empty($settings['logo_path']) && Storage::disk('public')->exists($settings['logo_path'])) {
                Storage::disk('public')->delete($settings['logo_path']);
            }
            $logoPath = Storage::disk('public')->putFile("tenants/{$tenant->id}/logo", $this->logoFile);
            $settings['logo_path'] = $logoPath;
            $this->currentLogoPath = $logoPath;
            $this->logoFile = null;
        }

        $settings['registration_no'] = trim($this->registrationNo) !== '' ? trim($this->registrationNo) : null;
        $settings['contact_phone'] = trim($this->contactPhone) !== '' ? trim($this->contactPhone) : null;
        $settings['brand_color'] = $this->brandColor;
        $settings['fee_due_day'] = $this->feeDueDay;
        $settings['late_fee_type'] = $this->lateFeeType;
        $settings['late_fee_amount'] = round($this->lateFeeAmount, 2);
        $settings['voucher_footer_note'] = trim($this->voucherFooterNote) !== '' ? trim($this->voucherFooterNote) : null;

        $tenant->update([
            'name' => trim($this->name),
            'default_locale' => $this->defaultLocale,
            'settings' => $settings,
        ]);

        app(TenantContext::class)->setTenant($tenant->fresh());

        TenantAuditService::record(
            'institute.settings_updated',
            Tenant::class,
            $tenant->id,
            ['name' => $tenant->name, 'brand_color' => $this->brandColor, 'fee_due_day' => $this->feeDueDay],
            $tenant->id,
            $actor->id
        );

        $this->successMessage = __('sms.institute_settings.msg_saved');
    }

    public function removeLogo(): void
    {
        $this->authorizeActor();
        $this->successMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return;
        }

        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        if (!empty($settings['logo_path']) && Storage::disk('public')->exists($settings['logo_path'])) {
            Storage::disk('public')->delete($settings['logo_path']);
        }
        unset($settings['logo_path']);

        $tenant->update(['settings' => $settings]);
        $this->currentLogoPath = null;
        $this->successMessage = __('sms.institute_settings.msg_logo_removed');
    }

    public function sendTestAlert(): void
    {
        $this->authorizeActor();
        $this->successMessage = null;
        $this->errorMessage = null;

        $tenant = app(TenantContext::class)->getTenant();
        if (!$tenant) {
            return;
        }

        $this->validate([
            'testChannel' => ['required', 'in:whatsapp,sms'],
            'testRecipient' => ['required', 'string', 'min:7', 'max:30'],
        ]);

        $delivery = app(MessagingGatewayService::class)->send(
            $tenant->id,
            $this->testChannel,
            trim($this->testRecipient),
            "Test alert from {$tenant->name} via EduCore (" . strtoupper($this->testChannel) . ').',
            $tenant->default_locale ?? 'en'
        );

        if ($delivery->status === 'sent') {
            $this->testRecipient = '';
            $this->successMessage = __('sms.institute_settings.msg_test_sent', ['channel' => strtoupper($delivery->channel)]);
        } else {
            $this->errorMessage = __('sms.institute_settings.msg_test_failed', ['status' => $delivery->status]);
        }
    }

    public function render()
    {
        $tenant = app(TenantContext::class)->getTenant();

        return view('livewire.institute.institute-settings-manager', [
            'tenant' => $tenant,
            'messagingDriver' => config('services.messaging.driver', 'sandbox'),
            'recentDeliveries' => $tenant
                ? NotificationDelivery::where('tenant_id', $tenant->id)->latest()->limit(10)->get()
                : collect(),
        ]);
    }
}
