<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * BIL-305 — Annonce la fin de vie de la v1 sur toutes ses réponses, erreurs comprises.
 *
 * Deprecation (RFC 9745) : date de dépréciation, en timestamp Unix précédé de « @ ».
 * Sunset (RFC 8594)      : date de suppression, au format HTTP.
 * Link                   : la version qui la remplace.
 *
 * Il est déclaré en middleware global (bootstrap/app.php) pour couvrir aussi
 * les 404 de routes inconnues, qui ne passent par aucun middleware de route.
 */
class DeprecateApiV1
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if ($request->is('api/v1', 'api/v1/*')) {
            $deprecatedAt = Carbon::parse(config()->string('api.v1_deprecated_at'));
            $sunsetAt = Carbon::parse(config()->string('api.v1_sunset_at'));

            $response->headers->set('Deprecation', '@'.$deprecatedAt->getTimestamp());
            $response->headers->set('Sunset', $sunsetAt->utc()->toRfc7231String());
            $response->headers->set('Link', '</api/v2/events>; rel="successor-version"');
        }

        return $response;
    }
}
