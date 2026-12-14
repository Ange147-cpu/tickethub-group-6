<?php

namespace App\OpenApi;

use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Database\RecordsNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Documente les 404 au format du contrat au lieu du format par défaut de Laravel. */
class NotFoundProblemResponse extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType
            && ($type->isInstanceOf(RecordsNotFoundException::class) || $type->isInstanceOf(NotFoundHttpException::class));
    }

    public function toResponse(Type $type)
    {
        return ProblemDetails::response(404, 'not-found', 'Ressource introuvable', 'Événement inexistant ou non publié');
    }
}
