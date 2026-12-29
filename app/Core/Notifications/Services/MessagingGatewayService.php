<?php

namespace App\Core\Notifications\Services;

use App\Core\Notifications\Models\NotificationDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MessagingGatewayService
{
    /**
     * Send a notification via the configured driver ('sandbox' or 'http_webhook').
     */
    public function send(
        string $tenantId,
        string $channel,
        string $recipient,
        string $message,
        string $locale = 'en',
        bool $respectQuietHours = false,
        ?int $hourOverride = null
    ): NotificationDelivery {
        $hour = $hourOverride ?? (int) now()->format('G');
        if ($respectQuietHours && ($hour >= 21 || $hour < 7)) {
            return NotificationDelivery::create([
                'tenant_id' => $tenantId,
                'channel' => $channel,
                'recipient' => $recipient,
                'locale' => $locale,
                'message' => $message,
                'status' => 'skipped_quiet_hours',
                'cost_pkr' => 0,
            ]);
        }

        $driver = (string) config('services.messaging.driver', 'sandbox');
        $webhookUrl = (string) config('services.messaging.webhook_url', '');

        if ($driver === 'http_webhook' && $webhookUrl !== '') {
            return $this->sendViaWebhook($tenantId, $channel, $recipient, $message, $locale, $webhookUrl);
        }

        $providerId = 'SBX-' . strtoupper(Str::random(10));
        Log::info("Sandbox [{$channel}] message dispatched.", [
            'tenant_id' => $tenantId,
            'recipient' => $recipient,
            'provider_id' => $providerId,
        ]);

        return NotificationDelivery::create([
            'tenant_id' => $tenantId,
            'channel' => $channel,
            'recipient' => $recipient,
            'locale' => $locale,
            'message' => $message,
            'provider_id' => $providerId,
            'status' => 'sent',
            'cost_pkr' => $channel === 'sms' ? 1.50 : ($channel === 'whatsapp' ? 2.00 : 0.00),
        ]);
    }

    protected function sendViaWebhook(
        string $tenantId,
        string $channel,
        string $recipient,
        string $message,
        string $locale,
        string $webhookUrl
    ): NotificationDelivery {
        $token = (string) config('services.messaging.webhook_token', '');
        $from = $channel === 'whatsapp'
            ? (string) config('services.messaging.whatsapp_from', '')
            : (string) config('services.messaging.sms_sender_id', 'EduCore');

        try {
            $request = Http::timeout(8)->acceptJson();
            if ($token !== '') {
                $request = $request->withToken($token);
            }

            $response = $request->post($webhookUrl, [
                'tenant_id' => $tenantId,
                'channel' => $channel,
                'to' => $recipient,
                'from' => $from,
                'message' => $message,
                'locale' => $locale,
            ]);

            if ($response->successful()) {
                $providerId = (string) ($response->json('id') ?? $response->json('message_id') ?? ('WH-' . strtoupper(Str::random(10))));

                return NotificationDelivery::create([
                    'tenant_id' => $tenantId,
                    'channel' => $channel,
                    'recipient' => $recipient,
                    'locale' => $locale,
                    'message' => $message,
                    'provider_id' => $providerId,
                    'status' => 'sent',
                    'cost_pkr' => $channel === 'sms' ? 1.50 : ($channel === 'whatsapp' ? 2.00 : 0.00),
                ]);
            }

            Log::warning("Messaging webhook returned HTTP {$response->status()}.", [
                'tenant_id' => $tenantId,
                'channel' => $channel,
                'recipient' => $recipient,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Messaging webhook exception.', [
                'tenant_id' => $tenantId,
                'channel' => $channel,
                'recipient' => $recipient,
                'exception' => $e->getMessage(),
            ]);
        }

        return NotificationDelivery::create([
            'tenant_id' => $tenantId,
            'channel' => $channel,
            'recipient' => $recipient,
            'locale' => $locale,
            'message' => $message,
            'status' => 'failed',
            'cost_pkr' => 0,
        ]);
    }

    public function sendFeeReceiptAlert(
        string $tenantId,
        string $recipient,
        string $studentName,
        string $receiptNo,
        float $amountPkr,
        string $channel = 'whatsapp',
        string $locale = 'en'
    ): NotificationDelivery {
        $msg = $locale === 'ur'
            ? "فیس وصولی کی تصدیق: {$studentName} کی رقم PKR " . number_format($amountPkr, 0) . " موصول ہو گئی۔ رسید نمبر: {$receiptNo}۔ شکریہ!"
            : "Fee payment received for {$studentName}: PKR " . number_format($amountPkr, 0) . ". Receipt #: {$receiptNo}. Thank you!";

        return $this->send($tenantId, $channel, $recipient, $msg, $locale);
    }

    public function sendAbsentAlert(
        string $tenantId,
        string $recipient,
        string $studentName,
        string $date,
        string $channel = 'whatsapp',
        string $locale = 'en'
    ): NotificationDelivery {
        $msg = $locale === 'ur'
            ? "حاضری اطلاع: {$studentName} آج {$date} کو غیر حاضر ہیں۔"
            : "Attendance alert: {$studentName} was marked absent on {$date}.";

        return $this->send($tenantId, $channel, $recipient, $msg, $locale, respectQuietHours: true);
    }
}
