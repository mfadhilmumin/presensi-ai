<?php

namespace App\Providers;

use App\Events\AttendanceFailed;
use App\Events\AttendanceRecorded;
use App\Events\AttendanceSessionStarted;
use App\Listeners\LogAttendanceFailed;
use App\Listeners\LogAttendanceRecorded;
use App\Listeners\NotifyParentOnAttendance;
use App\Models\AttendanceSession;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\SchoolLocation;
use App\Models\SchoolProfile;
use App\Models\EmailLog;
use App\Models\Student;
use App\Models\StudentParent;
use App\Policies\AttendanceSessionPolicy;
use App\Policies\AttendanceQueuePolicy;
use App\Policies\AttendanceRecordPolicy;
use App\Policies\AttendanceSettingPolicy;
use App\Policies\ClassPolicy;
use App\Policies\EmailLogPolicy;
use App\Policies\FaceEmbeddingPolicy;
use App\Policies\ParentPolicy;
use App\Policies\SchoolLocationPolicy;
use App\Policies\SchoolProfilePolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerEventListeners();
    }

    /**
     * Register domain policies.
     */
    protected function registerPolicies(): void
    {
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(StudentParent::class, ParentPolicy::class);
        Gate::policy(ClassModel::class, ClassPolicy::class);
        Gate::policy(AttendanceSession::class, AttendanceSessionPolicy::class);
        Gate::policy(SchoolLocation::class, SchoolLocationPolicy::class);
        Gate::policy(SchoolProfile::class, SchoolProfilePolicy::class);
        Gate::policy(AttendanceSetting::class, AttendanceSettingPolicy::class);
        Gate::policy(FaceEmbedding::class, FaceEmbeddingPolicy::class);
        Gate::policy(AttendanceQueue::class, AttendanceQueuePolicy::class);
        Gate::policy(AttendanceRecord::class, AttendanceRecordPolicy::class);
        Gate::policy(EmailLog::class, EmailLogPolicy::class);
    }

    /**
     * Register event listeners.
     */
    protected function registerEventListeners(): void
    {
        // Attendance recorded events
        $this->app['events']->listen(AttendanceRecorded::class, LogAttendanceRecorded::class);
        $this->app['events']->listen(AttendanceRecorded::class, NotifyParentOnAttendance::class . '@onAttendanceRecorded');

        // Attendance failed events
        $this->app['events']->listen(AttendanceFailed::class, LogAttendanceFailed::class);
        $this->app['events']->listen(AttendanceFailed::class, NotifyParentOnAttendance::class . '@onAttendanceFailed');
    }
}