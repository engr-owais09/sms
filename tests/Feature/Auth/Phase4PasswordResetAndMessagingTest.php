<?php

namespace Tests\Feature\Auth;

use App\Core\Notifications\Models\NotificationDelivery;
use App\Core\Notifications\Services\MessagingGatewayService;
use App\Core\Tenancy\PostgresTenantContext;
use App\Core\Tenancy\TenantContext;
use App\Modules\Institute\Livewire\InstituteSettingsManager;
use App\Modules\Institute\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4PasswordResetAndMessagingTest extends TestCase
{
    use RefreshDatabase;

    private function provisionSchool(string $slug, string $email): array
    {
        return (new TenantProvisioningService())->provision([
            'name' => ucfirst($slug) . ' School',
            'slug' => $slug,
            'type' => 'school',
            'city' => 'Lahore',
            'owner_name' => 'Owner ' . $slug,
            'owner_email' => $email,
            'owner_password' => 'OldPass#2026',
            'branch_name' => 'Main Campus',
        ]);
    }

    public function test_tenant_scoped_forgot_and_reset_password_blocks_cross_tenant_abuse(): void
    {
        $a = $this->provisionSchool('pwd-alpha', 'owner@pwdalpha.test');
        $b = $this->provisionSchool('pwd-beta', 'owner@pwdbeta.test');

        // Login page links to Forgot Password
        $this->get("http://{$a['tenant']->slug}.localhost/login")
            ->assertOk()
            ->assertSee('Forgot password?');

        // Request reset for non-existent email -> generic message (no enumeration)
        $this->post("http://{$a['tenant']->slug}.localhost/forgot-password", [
            'email' => 'nobody@pwdalpha.test',
        ])->assertSessionHas('status');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@pwdalpha.test']);

        // Request reset for Tenant A owner via Tenant B host -> ignored (cross-tenant isolation!)
        $this->post("http://{$b['tenant']->slug}.localhost/forgot-password", [
            'email' => 'owner@pwdalpha.test',
        ])->assertSessionHas('status');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'owner@pwdalpha.test']);

        // Valid request on Tenant A host creates token
        $this->post("http://{$a['tenant']->slug}.localhost/forgot-password", [
            'email' => 'owner@pwdalpha.test',
        ])->assertSessionHas('status');
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'owner@pwdalpha.test']);

        // Replace with known token to test expiry & reset
        $knownToken = 'test-reset-token-1234567890';
        DB::table('password_reset_tokens')
            ->where('email', 'owner@pwdalpha.test')
            ->update([
                'token' => Hash::make($knownToken),
                'created_at' => now()->subMinutes(75),
            ]);

        // Expired token rejected
        $this->post("http://{$a['tenant']->slug}.localhost/reset-password", [
            'token' => $knownToken,
            'email' => 'owner@pwdalpha.test',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertSessionHasErrors('email');

        // Fresh token blocked on Tenant B host
        DB::table('password_reset_tokens')->insert([
            'email' => 'owner@pwdalpha.test',
            'token' => Hash::make($knownToken),
            'created_at' => now(),
        ]);

        $this->post("http://{$b['tenant']->slug}.localhost/reset-password", [
            'token' => $knownToken,
            'email' => 'owner@pwdalpha.test',
            'password' => 'HijackPass#2026',
            'password_confirmation' => 'HijackPass#2026',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OldPass#2026', $a['owner']->fresh()->password));

        // Fresh token succeeds on Tenant A host
        $this->post("http://{$a['tenant']->slug}.localhost/reset-password", [
            'token' => $knownToken,
            'email' => 'owner@pwdalpha.test',
            'password' => 'NewPass#2026',
            'password_confirmation' => 'NewPass#2026',
        ])->assertRedirect("http://{$a['tenant']->slug}.localhost/login");

        $this->assertTrue(Hash::check('NewPass#2026', $a['owner']->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'owner@pwdalpha.test']);
    }

    public function test_messaging_gateway_webhook_driver_and_settings_test_dispatch(): void
    {
        $a = $this->provisionSchool('msg-alpha', 'owner@msgalpha.test');
        app(TenantContext::class)->setTenant($a['tenant']);
        PostgresTenantContext::set($a['tenant']->id);
        setPermissionsTeamId($a['tenant']->id);

        config([
            'services.messaging.driver' => 'http_webhook',
            'services.messaging.webhook_url' => 'https://gateway.example.test/send',
            'services.messaging.webhook_token' => 'secret-token',
        ]);

        Http::fake([
            'https://gateway.example.test/send' => Http::sequence()
                ->push(['id' => 'WA-MSG-001'], 200)
                ->push(['error' => 'upstream error'], 500)
                ->push(['id' => 'WA-TEST-99'], 200),
        ]);

        $gateway = new MessagingGatewayService();

        $ok = $gateway->sendFeeReceiptAlert($a['tenant']->id, '+923001122334', 'Ali', 'REC-101', 5000);
        $this->assertEquals('sent', $ok->status);
        $this->assertEquals('WA-MSG-001', $ok->provider_id);

        $fail = $gateway->sendAbsentAlert($a['tenant']->id, '+923001122334', 'Ali', '2026-12-29');
        $this->assertContains($fail->status, ['failed', 'skipped_quiet_hours']);

        // Settings page shows Live Webhook badge & lets owner dispatch test alert
        $this->actingAs($a['owner']);
        Livewire::test(InstituteSettingsManager::class)
            ->assertSee('Live Webhook')
            ->set('testChannel', 'whatsapp')
            ->set('testRecipient', '+923009988776')
            ->call('sendTestAlert')
            ->assertSee('sent successfully');

        $this->assertDatabaseHas('notification_deliveries', [
            'tenant_id' => $a['tenant']->id,
            'recipient' => '+923009988776',
            'channel' => 'whatsapp',
            'status' => 'sent',
        ]);
        $this->assertGreaterThanOrEqual(2, NotificationDelivery::where('tenant_id', $a['tenant']->id)->count());
    }
}
