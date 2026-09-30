<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceEmbedding extends Model
{
    protected $fillable = [
        'student_id',
        'embedding',
        'quality_score',
        'enrollment_count',
        'metadata',
        'is_active',
        'enrolled_at',
    ];

    protected $casts = [
        'quality_score' => 'decimal:3',
        'enrollment_count' => 'integer',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'enrolled_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getEmbeddingAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $vector = trim($value, '[]');

            return $vector === '' ? [] : array_map('floatval', explode(',', $vector));
        }

        return [];
    }

    public function setEmbeddingAttribute($value): void
    {
        if (is_array($value)) {
            $this->attributes['embedding'] = '[' . implode(',', array_map('floatval', $value)) . ']';
        } else {
            $this->attributes['embedding'] = $value;
        }
    }

    public function getEmbeddingArray(): array
    {
        return $this->embedding;
    }

    public function setEmbeddingArray(array $embedding): void
    {
        $this->embedding = $embedding;
    }
}
