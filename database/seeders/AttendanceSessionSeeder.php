<?php

namespace Database\Seeders;

use App\Models\AttendanceSession;
use App\Models\ClassModel;
use Illuminate\Database\Seeder;

class AttendanceSessionSeeder extends Seeder
{
    public function run(): void
    {
        $classes = ClassModel::where('is_active', true)->get();

        // Global sessions (apply to all classes)
        $globalSessions = [
            [
                'name' => 'Presensi Pagi',
                'start_time' => '06:30:00',
                'end_time' => '07:30:00',
                'late_threshold_minutes' => 15,
                'class_id' => null,
                'type' => 'check_in',
                'is_active' => true,
            ],
            [
                'name' => 'Presensi Pulang',
                'start_time' => '14:30:00',
                'end_time' => '15:30:00',
                'late_threshold_minutes' => 10,
                'class_id' => null,
                'type' => 'check_out',
                'is_active' => true,
            ],
        ];

        foreach ($globalSessions as $session) {
            AttendanceSession::create($session);
        }

        // Class-specific sessions (optional, for different schedules)
        if ($classes->count() > 0) {
            $classSpecificSessions = [
                [
                    'name' => 'Presensi Pagi - XII IPA 1',
                    'start_time' => '06:45:00',
                    'end_time' => '07:45:00',
                    'late_threshold_minutes' => 15,
                    'class_id' => $classes->where('name', 'XII IPA 1')->first()?->id,
                    'type' => 'check_in',
                    'is_active' => true,
                ],
                [
                    'name' => 'Presensi Pulang - XII IPA 1',
                    'start_time' => '15:00:00',
                    'end_time' => '16:00:00',
                    'late_threshold_minutes' => 10,
                    'class_id' => $classes->where('name', 'XII IPA 1')->first()?->id,
                    'type' => 'check_out',
                    'is_active' => true,
                ],
            ];

            foreach ($classSpecificSessions as $session) {
                if ($session['class_id']) {
                    AttendanceSession::create($session);
                }
            }
        }
    }
}
