<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'student_id',
        'session_id',
        'school_location_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_out_at',
        'latitude',
        'longitude',
        'distance_meters',
        'face_similarity',
        'liveness_score',
        'verified_by',
        'notes',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'distance_meters' => 'integer',
        'face_similarity' => 'decimal:4',
        'liveness_score' => 'decimal:4',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'session_id');
    }

    public function schoolLocation(): BelongsTo
    {
        return $this->belongsTo(SchoolLocation::class, 'school_location_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePresent($query)
    {
        return $query->whereIn('status', ['present', 'late']);
    }

    public function scopeAbsent($query)
    {
        return $query->whereIn('status', ['absent', 'sick', 'permission']);
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('attendance_date', $date);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('attendance_date', [$startDate, $endDate]);
    }

    public function scopeByClass($query, $classId)
    {
        return $query->whereHas('student', function ($q) use ($classId) {
            $q->where('class_id', $classId);
        });
    }

    /**
     * Filter by an admin-facing status value.
     *
     * 'present' (Hadir) intentionally matches both 'present' and 'late',
     * consistent with scopePresent().
     */
    public function scopeByAdminStatus($query, string $status)
    {
        return match ($status) {
            'present' => $query->whereIn('status', ['present', 'late']),
            'absent' => $query->where('status', 'absent'),
            'permission' => $query->where('status', 'permission'),
            'sick' => $query->where('status', 'sick'),
            'late' => $query->where('status', 'late'),
            'provisional' => $query->where('status', 'provisional'),
            default => $query,
        };
    }

    public function isPresent(): bool
    {
        return in_array($this->status, ['present', 'late']);
    }

    public function isLate(): bool
    {
        return $this->status === 'late';
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'present' => 'Hadir',
            'late' => 'Telat',
            'absent' => 'Alpa',
            'sick' => 'Sakit',
            'permission' => 'Izin',
            default => $this->status,
        };
    }
}
