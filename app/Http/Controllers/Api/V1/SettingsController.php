<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Settings\UpdateSchoolProfileRequest;
use App\Http\Requests\Api\V1\Settings\UpdateAttendanceSettingRequest;
use App\Http\Resources\Api\V1\Settings\SchoolProfileResource;
use App\Http\Resources\Api\V1\Settings\AttendanceSettingResource;
use App\Models\SchoolProfile;
use App\Models\SchoolLocation;
use App\Models\AttendanceSetting;
use App\Models\ClassModel;
use App\Services\SchoolLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function __construct(
        protected SchoolLocationService $schoolLocationService
    ) {
    }

    public function schoolProfile(): JsonResponse
    {
        Gate::authorize('viewAny', SchoolProfile::class);

        $profile = SchoolProfile::firstOrCreate([], [
            'name' => '',
            'logo' => null,
            'address' => null,
        ]);

        // Get default school location for attendance validation
        $schoolLocation = $this->schoolLocationService->getDefaultLocation();

        return response()->json([
            'data' => new SchoolProfileResource($profile, $schoolLocation),
            'meta' => [],
        ]);
    }

    public function schoolProfilePublic(): JsonResponse
    {
        $profile = SchoolProfile::firstOrCreate([], [
            'name' => '',
            'logo' => null,
            'address' => null,
        ]);

        return response()->json([
            'data' => new SchoolProfileResource($profile),
            'meta' => [],
        ]);
    }

    public function activeClassesPublic(): JsonResponse
    {
        $classes = ClassModel::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'data' => $classes->map(fn ($class) => [
                'id' => $class->id,
                'name' => $class->name,
            ])->all(),
            'meta' => [
                'count' => $classes->count(),
            ],
        ]);
    }

    public function updateSchoolProfile(UpdateSchoolProfileRequest $request): JsonResponse
    {
        $profile = SchoolProfile::firstOrCreate([], [
            'name' => '',
            'logo' => null,
            'address' => null,
        ]);

        Gate::authorize('update', $profile);

        $data = $request->validated();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('school-logos', 'public');
            $data['logo'] = $logoPath;
        }

        // Update school profile (name, logo only)
        $profile->update(\Illuminate\Support\Arr::only($data, ['name', 'logo']));

        // Sync location data to SchoolLocation (default)
        if (isset($data['latitude']) || isset($data['longitude']) || isset($data['attendance_radius'])) {
            $locationData = \Illuminate\Support\Arr::only($data, ['latitude', 'longitude', 'attendance_radius']);

            // Map attendance_radius to radius_meters
            if (isset($locationData['attendance_radius'])) {
                $locationData['radius_meters'] = $locationData['attendance_radius'];
                unset($locationData['attendance_radius']);
            }

            $this->schoolLocationService->updateDefault($locationData);
        }

        // Return updated profile with location
        $schoolLocation = $this->schoolLocationService->getDefaultLocation();

        return response()->json([
            'data' => new SchoolProfileResource($profile, $schoolLocation),
            'meta' => [
                'message' => 'School profile updated successfully.',
            ],
        ]);
    }

    public function attendanceSetting(): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceSetting::class);

        $setting = AttendanceSetting::firstOrCreate([], [
            'entry_time' => '07:00:00',
            'late_limit' => '07:30:00',
            'exit_time' => '15:00:00',
        ]);

        return response()->json([
            'data' => new AttendanceSettingResource($setting),
            'meta' => [],
        ]);
    }

    public function updateAttendanceSetting(UpdateAttendanceSettingRequest $request): JsonResponse
    {
        $setting = AttendanceSetting::firstOrCreate([], [
            'entry_time' => '07:00:00',
            'late_limit' => '07:30:00',
            'exit_time' => '15:00:00',
        ]);

        Gate::authorize('update', $setting);

        $setting->update($request->validated());

        return response()->json([
            'data' => new AttendanceSettingResource($setting),
            'meta' => [
                'message' => 'Attendance setting updated successfully.',
            ],
        ]);
    }
}