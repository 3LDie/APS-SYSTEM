<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SemaphoreSmsService
{
    public function send(string $phoneNumber, string $message): bool
    {
        $apiKey = config('services.semaphore.key');
        $senderName = config('services.semaphore.sender', 'APSDist');

        // Clean Philippine mobile number format
        $cleanedNumber = preg_replace('/[^0-9+]/', '', $phoneNumber);

        if (empty($cleanedNumber)) {
            return false;
        }

        // Safe local fallback when SEMAPHORE_API_KEY is not configured yet
        if (empty($apiKey)) {
            Log::info('[APS SMS Preview] To: ' . $cleanedNumber . ' | Message: ' . $message);
            return true;
        }

        try {
            $response = Http::asForm()->post('https://api.semaphore.co/api/v4/messages', [
                'apikey' => $apiKey,
                'number' => $cleanedNumber,
                'message' => $message,
                'sendername' => $senderName,
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('[APS SMS Error] Semaphore API failed: ' . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error('[APS SMS Exception] ' . $e->getMessage());
            return false;
        }
    }
}