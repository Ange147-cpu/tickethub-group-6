<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Rend toutes les erreurs de l'API au format du contrat (inspiré de la RFC 9457).
 */
class ApiExceptionRenderer
{
    private const TYPE_BASE = 'https://api.tickethub.test/errors/';

    public function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return $this->problem(422, 'validation', 'Données invalides', 'Un ou plusieurs champs sont invalides.', $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return $this->problem(401, 'unauthenticated', 'Non authentifié', 'Vous devez être authentifié pour accéder à cette ressource.');
        }

        if ($e instanceof ModelNotFoundException || $e->getPrevious() instanceof ModelNotFoundException) {
            return $this->problem(404, 'not-found', 'Ressource introuvable', 'Aucune ressource ne correspond à cet identifiant.');
        }

        if ($e instanceof HttpExceptionInterface) {
            return $this->fromHttpException($e);
        }

        $detail = config('app.debug') ? $e->getMessage() : 'Une erreur inattendue est survenue.';

        return $this->problem(500, 'internal', 'Erreur interne', $detail);
    }

    private function fromHttpException(HttpExceptionInterface $e): JsonResponse
    {
        $response = match ($e->getStatusCode()) {
            401 => $this->problem(401, 'unauthenticated', 'Non authentifié', $e->getMessage() !== '' ? $e->getMessage() : 'Vous devez être authentifié pour accéder à cette ressource.'),
            403 => $this->problem(403, 'forbidden', 'Accès refusé', 'Vous n\'avez pas le droit d\'effectuer cette action.'),
            404 => $this->problem(404, 'not-found', 'Ressource introuvable', 'Aucune route ne correspond à cette URL.'),
            405 => $this->problem(405, 'method-not-allowed', 'Méthode non autorisée', 'Cette méthode HTTP n\'est pas autorisée pour cette URL.'),
            429 => $this->problem(429, 'too-many-requests', 'Trop de requêtes', 'Vous avez dépassé la limite de requêtes. Réessayez après le délai indiqué par Retry-After.'),
            default => $this->problem($e->getStatusCode(), 'http-error', 'Erreur HTTP', 'La requête n\'a pas pu être traitée.'),
        };

        return $response->withHeaders($e->getHeaders());
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    private function problem(int $status, string $type, string $title, string $detail, array $errors = []): JsonResponse
    {
        $body = [
            'type' => self::TYPE_BASE.$type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, ['Content-Type' => 'application/problem+json']);
    }
}
