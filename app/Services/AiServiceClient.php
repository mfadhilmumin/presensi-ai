<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use App\Exceptions\AiServiceTimeoutException;
use App\Exceptions\AiServiceUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiServiceClient
{
    protected string $baseUrl;

    protected int $timeout;

    protected string $apiKey;

    protected bool $enabled;

    public function __construct()
    {
        $this->enabled = (bool) config('ai.enabled', true);
        $this->baseUrl = (string) config('ai.base_url', 'http://ai-service:8000');
        $this->timeout = (int) config('ai.timeout', 30);
        $this->apiKey = (string) config('ai.api_key', '');
    }

    /**
     * Extract a face embedding from an image via the AI service.
     *
     * @param  string  $faceImageBase64
     * @return array   Decoded JSON response containing embedding, dimension, quality_score, etc.
     *
     * @throws AiServiceException
     * @throws AiServiceTimeoutException
     * @throws AiServiceUnavailableException
     */
    public function extractEmbedding(string $faceImageBase64): array
    {
        if (! $this->enabled) {
            throw new AiServiceException(
                'AI service is disabled. Cannot extract face embedding.',
                'AI_SERVICE_DISABLED',
                503
            );
        }

        $endpoint = $this->baseUrl . config('ai.endpoints.embed', '/face/embed');

        $payload = [
            'face_image_base64' => $faceImageBase64,
        ];

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($this->timeout)
                ->connectTimeout(10)
                ->retry(
                    config('ai.retry.enabled', true) ? config('ai.retry.max_attempts', 3) : 0,
                    config('ai.retry.delay_ms', 1000)
                )
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            throw new AiServiceUnavailableException(
                'Cannot connect to AI service: ' . $e->getMessage(),
                $e
            );
        } catch (RequestException $e) {
            throw new AiServiceException(
                'AI service request failed: ' . $e->getMessage(),
                'AI_SERVICE_REQUEST_FAILED',
                502,
                null,
                $e
            );
        } catch (\Throwable $e) {
            throw new AiServiceException(
                'AI service error: ' . $e->getMessage(),
                'AI_SERVICE_ERROR',
                500,
                null,
                $e
            );
        }

        if ($response->successful()) {
            return $response->json();
        }

        $statusCode = $response->status();
        $body = $response->json();

        Log::error('AI service face embedding extraction failed', [
            'status' => $statusCode,
            'response' => $body,
        ]);

        throw match (true) {
            $statusCode >= 500 => new AiServiceException(
                'AI service internal error.',
                'AI_SERVICE_INTERNAL_ERROR',
                502,
                $body
            ),
            $statusCode === 408 => new AiServiceTimeoutException(
                'AI service request timed out.'
            ),
            $statusCode === 429 => new AiServiceException(
                'AI service rate limit exceeded.',
                'AI_SERVICE_RATE_LIMITED',
                429,
                $body
            ),
            default => new AiServiceException(
                'AI service returned an unexpected response.',
                'AI_SERVICE_UNEXPECTED_RESPONSE',
                $statusCode,
                $body
            ),
        };
    }

    /**
     * Send face verification request to AI service.
     *
     * @param  array  $payload  Contains face_image_base64, student_id, session_id,
     *                          reference_embedding, embedding_dimension, etc.
     * @return array  Decoded JSON response from AI service
     *
     * @throws AiServiceException
     * @throws AiServiceTimeoutException
     * @throws AiServiceUnavailableException
     */
    public function verifyFace(array $payload): array
    {
        if (! $this->enabled) {
            throw new AiServiceException(
                'AI service is disabled. Cannot process face verification.',
                'AI_SERVICE_DISABLED',
                503
            );
        }

        $endpoint = $this->baseUrl . config('ai.endpoints.face_verify', '/face/verify');

        Log::info('Sending verification request', [
            'endpoint' => $endpoint,
            'payload_keys' => array_keys($payload),
            'student_id' => $payload['student_id'] ?? null,
        ]);

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($this->timeout)
                ->connectTimeout(10)
                ->retry(
                    config('ai.retry.enabled', true) ? config('ai.retry.max_attempts', 3) : 0,
                    config('ai.retry.delay_ms', 1000)
                )
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            throw new AiServiceUnavailableException(
                'Cannot connect to AI service: ' . $e->getMessage(),
                $e
            );
        } catch (RequestException $e) {
            throw new AiServiceException(
                'AI service request failed: ' . $e->getMessage(),
                'AI_SERVICE_REQUEST_FAILED',
                502,
                null,
                $e
            );
        } catch (\Throwable $e) {
            throw new AiServiceException(
                'AI service error: ' . $e->getMessage(),
                'AI_SERVICE_ERROR',
                500,
                null,
                $e
            );
        }

        if ($response->successful()) {
            Log::info('AI verification response received', [
                'status' => $response->status(),
                'matched' => $response->json('matched'),
                'similarity' => $response->json('similarity'),
                'face_detected' => $response->json('face_detected'),
            ]);

            return $response->json();
        }

        // Handle non-successful responses
        $statusCode = $response->status();
        $body = $response->json();

        Log::error('AI service face verification failed', [
            'status' => $statusCode,
            'response' => $body,
            'payload_keys' => array_keys($payload),
        ]);

        throw match (true) {
            $statusCode >= 500 => new AiServiceException(
                'AI service internal error.',
                'AI_SERVICE_INTERNAL_ERROR',
                502,
                $body
            ),
            $statusCode === 408 => new AiServiceTimeoutException(
                'AI service request timed out.'
            ),
            $statusCode === 429 => new AiServiceException(
                'AI service rate limit exceeded.',
                'AI_SERVICE_RATE_LIMITED',
                429,
                $body
            ),
            default => new AiServiceException(
                'AI service returned an unexpected response.',
                'AI_SERVICE_UNEXPECTED_RESPONSE',
                $statusCode,
                $body
            ),
        };
    }

    /**
     * Check AI service health.
     */
    public function healthCheck(): array
    {
        if (! $this->enabled) {
            return ['status' => 'disabled', 'enabled' => false];
        }

        $endpoint = $this->baseUrl . config('ai.endpoints.health', '/health');

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout(5)
                ->connectTimeout(3)
                ->get($endpoint);

            if ($response->successful()) {
                return array_merge(['status' => 'healthy'], $response->json());
            }

            return ['status' => 'unhealthy', 'http_status' => $response->status()];
        } catch (ConnectionException $e) {
            return ['status' => 'unreachable', 'error' => $e->getMessage()];
        }
    }

    /**
     * Build request headers for AI service calls.
     */
    protected function buildHeaders(): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if ($this->apiKey) {
            $headers['X-API-Key'] = $this->apiKey;
        }

        return $headers;
    }
}
