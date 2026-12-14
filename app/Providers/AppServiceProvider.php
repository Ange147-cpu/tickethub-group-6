<?php

namespace App\Providers;

use App\OpenApi\NotFoundProblemResponse;
use App\OpenApi\ValidationProblemResponse;
use Dedoc\Scramble\Scramble;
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
    }
}
