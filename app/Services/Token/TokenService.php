<?php

namespace App\Services\Token;

use App\Models\Pengajuan;
use Illuminate\Support\Str;

class TokenService
{
    /**
     * Characters allowed in tokens (excluding ambiguous ones: 0, O, I, l, 1)
     */
    private const ALLOWED_CHARS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * Generate a unique token
     */
    public function generate(int $length = 12): string
    {
        do {
            $token = $this->generateRandomToken($length);
        } while ($this->tokenExists($token));

        return $token;
    }

    /**
     * Generate random token string
     */
    private function generateRandomToken(int $length): string
    {
        $token = '';
        $charsetLength = strlen(self::ALLOWED_CHARS);

        for ($i = 0; $i < $length; $i++) {
            $token .= self::ALLOWED_CHARS[random_int(0, $charsetLength - 1)];
        }

        return $token;
    }

    /**
     * Check if token exists
     */
    private function tokenExists(string $token): bool
    {
        return Pengajuan::where('token', $token)->exists();
    }

    /**
     * Set token expiration dates
     */
    public function setTokenExpiration(Pengajuan $pengajuan): void
    {
        $inputPhaseDays = config('app.token_input_phase_days', 3);
        $trackingPhaseDays = config('app.token_tracking_phase_days', 30);

        $pengajuan->token_expires_at = now()->addDays($inputPhaseDays);
        $pengajuan->tracking_expires_at = now()->addDays($trackingPhaseDays);
        $pengajuan->save();
    }

    /**
     * Validate token and phase
     */
    public function validateToken(string $token): ?Pengajuan
    {
        $pengajuan = Pengajuan::byToken($token)->first();

        if (!$pengajuan) {
            return null;
        }

        if (!$pengajuan->isTokenValid()) {
            return null;
        }

        return $pengajuan;
    }

    /**
     * Get tokens expiring soon (for warnings)
     */
    public function getExpiringTokens(int $hoursBeforeExpiry = 24): \Illuminate\Support\Collection
    {
        return Pengajuan::whereBetween('tracking_expires_at', [
            now(),
            now()->addHours($hoursBeforeExpiry)
        ])->get();
    }
}
