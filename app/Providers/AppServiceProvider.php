<?php

namespace App\Providers;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Policies\AcademicSessionPolicy;
use App\Policies\AdmissionApplicationPolicy;
use App\Policies\GuardianPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\ReceiptPolicy;
use App\Policies\RolePolicy;
use App\Policies\SchoolClassPolicy;
use App\Policies\StudentPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('Super Admin') ? true : null;
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(AcademicSession::class, AcademicSessionPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(AdmissionApplication::class, AdmissionApplicationPolicy::class);
        Gate::policy(Guardian::class, GuardianPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Receipt::class, ReceiptPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = strtolower((string) $request->input('identifier', 'guest'));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('public-forms', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
