<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\FeedbackPost;
use App\Models\HealthAppointment;
use App\Models\Project;
use App\Models\ServiceRequest;
use App\Policies\ContentPolicy;
use App\Policies\FeedbackPolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Short, stable names stored in the polymorphic history/log tables.
        Relation::morphMap([
            'service_request' => ServiceRequest::class,
            'blotter_report' => BlotterReport::class,
            'health_appointment' => HealthAppointment::class,
            'community_report' => CommunityReport::class,
        ]);

        foreach ([ServiceRequest::class, BlotterReport::class, HealthAppointment::class, CommunityReport::class] as $model) {
            Gate::policy($model, TransactionPolicy::class);
        }

        foreach ([Announcement::class, Activity::class, Project::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }
        Gate::policy(FeedbackPost::class, FeedbackPolicy::class);

        // Login: 5 attempts/minute per email+IP (stops password guessing on one
        // account) and 20/minute per IP (stops one host spraying many accounts).
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Password reset requests / submissions.
        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Registration: limit account-creation spam per IP.
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
