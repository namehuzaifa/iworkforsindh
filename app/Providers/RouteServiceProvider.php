<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/user/dashboard';

    public const ADMIN = '/admin/dashboard';
    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware(['web', 'set_lang', 'check_mode', 'auto_set_country_language_currency'])
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });

        // POST /api/contact emails every admin: 10 messages per 10 minutes per IP
        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinutes(10, 10)->by($request->ip())->response(function (Request $request, array $headers) {
                return response()->json([
                    'status' => false,
                    'message' => __('Too many messages. Please try again in a few minutes.'),
                ], 429, $headers);
            });
        });

        // app sign-up (/api/register/start, /verify, /resend): each start or resend
        // emails a code, so one address gets at most 5 in 10 minutes; per IP the
        // limit is loose, as many phones share one mobile-network IP
        RateLimiter::for('app-signup', function (Request $request) {
            $tooMany = fn (Request $request, array $headers) => response()->json([
                'status' => false,
                'message' => __('Too many tries. Please wait a few minutes and try again.'),
                'data' => ['retry_after' => (int) ($headers['Retry-After'] ?? 60)],
            ], 429, $headers);

            $limits = [Limit::perMinute(30)->by('app-signup-ip:'.$request->ip())->response($tooMany)];
            if ($request->is('api/register/start') && filled($request->input('email'))) {
                $limits[] = Limit::perMinutes(10, 5)->by('app-signup-email:'.mb_strtolower(trim((string) $request->input('email'))))->response($tooMany);
            }

            return $limits;
        });
    }
}
