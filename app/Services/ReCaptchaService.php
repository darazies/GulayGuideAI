<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReCaptchaService
{
    protected string $secretKey;
    protected string $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';

    public function __construct()
    {
        $this->secretKey = config('services.recaptcha.secret_key');
    }

    /**
     * Verify reCAPTCHA token with Google
     * 
     * @param string $token The reCAPTCHA token from the frontend
     * @param string $remoteIP Optional user IP address
     * @return bool True if verification successful, false otherwise
     */
    public function verify(string $token, ?string $remoteIP = null): bool
    {
        if (! config('services.recaptcha.enabled')) {
            return true;
        }

        if (empty($token) || empty($this->secretKey)) {
            Log::warning('reCAPTCHA verification failed', [
                'reason' => 'Missing token or secret key',
                'token_empty' => empty($token),
                'secret_empty' => empty($this->secretKey),
            ]);
            return false;
        }

        try {
            $response = Http::post($this->verifyUrl, [
                'secret' => $this->secretKey,
                'response' => $token,
                'remoteip' => $remoteIP,
            ]);

            if (!$response->successful()) {
                Log::error('reCAPTCHA API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            $data = $response->json();

            if (!isset($data['success'])) {
                Log::warning('reCAPTCHA response missing success field', [
                    'response' => $data,
                ]);
                return false;
            }

            if (!$data['success']) {
                Log::info('reCAPTCHA verification failed', [
                    'error-codes' => $data['error-codes'] ?? [],
                    'score' => $data['score'] ?? null,
                    'action' => $data['action'] ?? null,
                ]);
                return false;
            }

            // Optional: Check score for reCAPTCHA v3 (if used)
            // Score ranges from 0.0 to 1.0
            $score = $data['score'] ?? 1.0;
            $minScore = config('services.recaptcha.min_score', 0.5);

            if ($score < $minScore) {
                Log::warning('reCAPTCHA score too low', [
                    'score' => $score,
                    'min_score' => $minScore,
                ]);
                return false;
            }

            Log::info('reCAPTCHA verification successful', [
                'score' => $score,
                'action' => $data['action'] ?? null,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('reCAPTCHA verification exception', [
                'message' => $e->getMessage(),
                'exception' => class_basename($e),
            ]);
            return false;
        }
    }
}
