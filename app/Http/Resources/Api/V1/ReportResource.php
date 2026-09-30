<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;

/**
 * ReportResource wraps computed report data (not a model).
 *
 * Ensures that only allowed report fields are exposed in the response.
 * Biometric raw data (face_image_base64, embedding, payload) is never
 * included, and verification metrics (face_similarity, liveness_score)
 * are stripped from every nesting level so they can never leak into
 * general report output.
 */
class ReportResource extends ApiResource
{
    /**
     * Keys that must never appear in any report response.
     */
    protected const SENSITIVE_KEYS = [
        'face_similarity',
        'liveness_score',
        'face_image_base64',
        'embedding',
        'payload',
    ];

    protected function resourceArray(): array
    {
        $report = is_array($this->resource) ? $this->resource : [];

        return $this->sanitize($report);
    }

    /**
     * Recursively walk the report data tree and strip every sensitive key.
     *
     * Unlike a blind passthrough, this guarantees that biometric verification
     * metrics and raw payload data are removed at every nesting level.
     */
    protected function sanitize(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (in_array($key, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $result[$key] = is_array($value)
                ? $this->sanitize($value)
                : $value;
        }

        return $result;
    }
}
