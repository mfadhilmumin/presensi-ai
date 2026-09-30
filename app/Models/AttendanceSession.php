<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'late_threshold_minutes',
        'class_id',
        'type',
        'is_active',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'late_threshold_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function class(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(ClassModel::class, 'attendance_session_class', 'attendance_session_id', 'class_id')
            ->withTimestamps();
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'session_id');
    }

    public function attendanceQueues(): HasMany
    {
        return $this->hasMany(AttendanceQueue::class, 'session_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForClass($query, $classId)
    {
        return $query->where(function ($q) use ($classId) {
            // Legacy: direct class_id match
            $q->where('class_id', $classId)
              // Legacy global: class_id is null AND no pivot entries (applies to all)
              ->orWhere(function ($sub) {
                  $sub->whereNull('class_id')
                      ->whereDoesntHave('classes');
              })
              // New: multi-class via pivot table
              ->orWhereHas('classes', function ($sub) use ($classId) {
                  $sub->where('classes.id', $classId);
              });
        });
    }

    public function isCheckIn(): bool
    {
        return $this->type === 'check_in';
    }

    public function isCheckOut(): bool
    {
        return $this->type === 'check_out';
    }

    public function isWithinSession(): bool
    {
        $now = now()->format('H:i');
        $start = $this->start_time instanceof \Carbon\CarbonInterface
            ? $this->start_time->format('H:i')
            : (string) $this->start_time;
        $end = $this->end_time instanceof \Carbon\CarbonInterface
            ? $this->end_time->format('H:i')
            : (string) $this->end_time;

        return $now >= $start && $now <= $end;
    }

    public function isLate(string $checkInTime): bool
    {
        $checkIn = Carbon::parse($checkInTime)->format('H:i');
        $lateThreshold = Carbon::parse($this->start_time)
            ->addMinutes($this->late_threshold_minutes)
            ->format('H:i');

        return $checkIn > $lateThreshold;
    }
}
