<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\Grade;
use App\Models\User;
use App\Policies\CoursePolicy;
use App\Policies\GradePolicy;
use App\Policies\ProfilePolicy;
use App\Services\FieldEncryptionService;
use App\Services\SecurityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FieldEncryptionService::class);
        $this->app->singleton(SecurityLogger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Course::class, CoursePolicy::class);
        Gate::policy(Grade::class, GradePolicy::class);
        Gate::policy(User::class, ProfilePolicy::class);
    }
}
