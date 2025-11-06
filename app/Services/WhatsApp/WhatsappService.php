<?php

namespace App\Services\WhatsApp;

use App\Models\Pengajuan;
use App\Models\WhatsappNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    private string $driver;
    private string $apiUrl;
    private string $apiToken;
    private bool $enabled;

    public function __construct()
    {
        $this->driver = config('services.whatsapp.driver', 'fonnte');
        $this->apiUrl = config('services.whatsapp.api_url');
        $this->apiToken = config('services.whatsapp.api_token');
        $this->enabled = config('services.whatsapp.enabled', false);
    }

    /**
     * Send WhatsApp message
     */
    public function send(string $phoneNumber, string $message, ?Pengajuan $pengajuan = null, string $type = 'general'): ?WhatsappNotification
    {
        if (!$this->enabled) {
            Log::info('WhatsApp notifications disabled');
            return null;
        }

        // Create notification record
        $notification = WhatsappNotification::create([
            'pengajuan_id' => $pengajuan?->id,
            'phone_number' => $this->formatPhoneNumber($phoneNumber),
            'type' => $type,
            'message' => $message,
            'status' => 'pending',
            'provider' => $this->driver,
            'scheduled_at' => now(),
        ]);

        try {
            $response = $this->sendViaProvider($notification);
            
            $notification->update([
                'status' => 'sent',
                'provider_response' => json_encode($response),
                'provider_message_id' => $response['message_id'] ?? null,
                'sent_at' => now(),
            ]);

            Log::info('WhatsApp message sent', [
                'notification_id' => $notification->id,
                'phone' => $phoneNumber,
                'type' => $type,
            ]);

            return $notification;
        } catch (\Exception $e) {
            $notification->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'failed_at' => now(),
            ]);

            Log::error('WhatsApp send failed', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage(),
            ]);

            return $notification;
        }
    }

    /**
     * Send via configured provider
     */
    private function sendViaProvider(WhatsappNotification $notification): array
    {
        return match($this->driver) {
            'fonnte' => $this->sendViaFonnte($notification),
            'wablas' => $this->sendViaWablas($notification),
            default => throw new \Exception("Unsupported WhatsApp provider: {$this->driver}"),
        };
    }

    /**
     * Send via Fonnte
     */
    private function sendViaFonnte(WhatsappNotification $notification): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->apiToken,
        ])->post($this->apiUrl, [
            'target' => $notification->phone_number,
            'message' => $notification->message,
        ]);

        if (!$response->successful()) {
            throw new \Exception('Fonnte API error: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Send via Wablas
     */
    private function sendViaWablas(WhatsappNotification $notification): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->apiToken,
        ])->post($this->apiUrl, [
            'phone' => $notification->phone_number,
            'message' => $notification->message,
        ]);

        if (!$response->successful()) {
            throw new \Exception('Wablas API error: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Format phone number to international format
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Convert to +62 format
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (!str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }

        return $phone;
    }

    /**
     * Send token delivery message
     */
    public function sendTokenDelivery(Pengajuan $pengajuan): ?WhatsappNotification
    {
        $trackingUrl = route('tracking.show', ['token' => $pengajuan->token]);
        
        $message = "✅ *SIDALINMAS - Pengajuan Akta Pernikahan*\n\n";
        $message .= "Terima kasih telah mengajukan Akta Pernikahan.\n\n";
        $message .= "📋 *Nomor Pengajuan:* {$pengajuan->nomor_pengajuan}\n";
        $message .= "🔑 *Token Akses:* {$pengajuan->token}\n\n";
        $message .= "🔗 *Link Tracking:*\n{$trackingUrl}\n\n";
        $message .= "⏰ Token berlaku:\n";
        $message .= "- Input: {$pengajuan->token_expires_at->format('d/m/Y H:i')}\n";
        $message .= "- Tracking: {$pengajuan->tracking_expires_at->format('d/m/Y H:i')}\n\n";
        $message .= "Simpan token ini untuk melacak status pengajuan Anda.";

        return $this->send($pengajuan->phone_number, $message, $pengajuan, 'token_delivery');
    }

    /**
     * Send status update
     */
    public function sendStatusUpdate(Pengajuan $pengajuan, string $statusMessage): ?WhatsappNotification
    {
        $message = "🔔 *SIDALINMAS - Update Status*\n\n";
        $message .= "📋 Nomor: {$pengajuan->nomor_pengajuan}\n";
        $message .= "📌 Status: {$statusMessage}\n\n";
        $message .= "Cek detail: " . route('tracking.show', ['token' => $pengajuan->token]);

        return $this->send($pengajuan->phone_number, $message, $pengajuan, 'status_update');
    }

    /**
     * Send akta ready notification
     */
    public function sendAktaReady(Pengajuan $pengajuan): ?WhatsappNotification
    {
        $downloadUrl = route('tracking.download', ['token' => $pengajuan->token]);
        
        $message = "🎉 *SIDALINMAS - Akta Siap!*\n\n";
        $message .= "Akta Pernikahan Anda sudah siap untuk diunduh.\n\n";
        $message .= "📋 Nomor: {$pengajuan->nomor_pengajuan}\n";
        $message .= "📄 Nomor Akta: {$pengajuan->aktaPernikahan->nomor_akta}\n\n";
        $message .= "⬇️ Download:\n{$downloadUrl}\n\n";
        $message .= "Akses berlaku sampai {$pengajuan->tracking_expires_at->format('d/m/Y')}";

        return $this->send($pengajuan->phone_number, $message, $pengajuan, 'akta_ready');
    }
}
