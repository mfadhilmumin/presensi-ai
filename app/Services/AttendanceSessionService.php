<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use Illuminate\Support\Carbon;

class AttendanceSessionService
{
    /**
     * Create a new attendance session.
     */
    public function create(array $data): AttendanceSession
    {
        $classIds = $data['class_ids'] ?? null;
        unset($data['class_ids']);

        $session = AttendanceSession::create($data);

        if ($classIds !== null) {
            $session->classes()->sync($classIds);
        }

        return $session->load(['class', 'classes']);
    }

    /**
     * Update an existing attendance session.
     */
    public function update(AttendanceSession $session, array $data): AttendanceSession
    {
        $classIds = $data['class_ids'] ?? null;
        unset($data['class_ids']);

        $session->update($data);

        if ($classIds !== null) {
            $session->classes()->sync($classIds);
        }

        return $session->load(['class', 'classes']);
    }

    /**
     * Get active sessions for a class (including global sessions).
     */
    public function getActiveForClass(?int $classId = null)
    {
        return AttendanceSession::active()
            ->when($classId, function ($q) use ($classId) {
                $q->forClass($classId);
            })
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get currently active session for a class at this moment.
     */
    public function getActiveNow(?int $classId = null): ?AttendanceSession
    {
        $now = Carbon::now()->format('H:i:s');

        return AttendanceSession::active()
            ->when($classId, function ($q) use ($classId) {
                $q->forClass($classId);
            })
            ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$now, $now])
            ->first();
    }

    /**
     * Get the active check-in session for a class.
     */
    public function getActiveCheckIn(?int $classId = null): ?AttendanceSession
    {
        $now = Carbon::now()->format('H:i:s');

        return AttendanceSession::active()
            ->where('type', 'check_in')
            ->when($classId, function ($q) use ($classId) {
                $q->forClass($classId);
            })
            ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$now, $now])
            ->first();
    }

    /**
     * Get the active check-out session for a class.
     */
    public function getActiveCheckOut(?int $classId = null): ?AttendanceSession
    {
        $now = Carbon::now()->format('H:i:s');

        return AttendanceSession::active()
            ->where('type', 'check_out')
            ->when($classId, function ($q) use ($classId) {
                $q->forClass($classId);
            })
            ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$now, $now])
            ->first();
    }

    /**
     * Get the active attendance session for a student's class at the current moment.
     * Returns the first matching session (by start_time) if multiple overlap.
     */
    public function getActiveSessionForStudent(Student $student): ?AttendanceSession
    {
        $sessions = AttendanceSession::active()
            ->forClass($student->class_id)
            ->orderBy('start_time')
            ->get();

        foreach ($sessions as $session) {
            if ($session->isWithinSession()) {
                return $session;
            }
        }

        return null;
    }

    /**
     * Get all active attendance sessions for a student's class at the current moment.
     * Useful for displaying all applicable sessions.
     */
    public function getAllActiveSessionsForStudent(Student $student): \Illuminate\Support\Collection
    {
        $sessions = AttendanceSession::active()
            ->forClass($student->class_id)
            ->orderBy('start_time')
            ->get();

        return $sessions->filter(fn ($session) => $session->isWithinSession())->values();
    }

    /**
     * Check if session name already exists.
     */
    public function isNameDuplicate(string $name, ?int $excludeId = null): bool
    {
        $query = AttendanceSession::where('name', $name);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get session count by type.
     */
    public function countByType(string $type): int
    {
        return AttendanceSession::where('type', $type)->count();
    }

    /**
     * Toggle session active status.
     */
    public function toggleActive(AttendanceSession $session): AttendanceSession
    {
        $session->update(['is_active' => ! $session->is_active]);
        return $session->fresh();
    }
}