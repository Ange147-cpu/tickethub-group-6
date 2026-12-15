<?php

namespace App\Providers;

use App\OpenApi\NotFoundProblemResponse;
use App\OpenApi\ValidationProblemResponse;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // BIL-205 : la documentation OpenAPI décrit les erreurs 404 et 422 au format du contrat.
        Scramble::registerExtensions([
            ValidationProblemResponse::class,
            NotFoundProblemResponse::class,
        ]);

        // BIL-303 : limite générale de l'API, réglable par API_RATE_LIMIT (voir config/api.php).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config()->integer('api.rate_limit'))
            ->by($request->user()?->id ?: $request->ip()));

        // BIL-301 : 5 tentatives de connexion par minute, par e-mail et par adresse IP.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by($request->string('email')->lower()->value().'|'.$request->ip()));
    }
}
