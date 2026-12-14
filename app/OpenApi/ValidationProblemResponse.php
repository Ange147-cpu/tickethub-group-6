<?php

namespace App\OpenApi;

use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Validation\ValidationException;

/** Documente les 422 au format du contrat au lieu du format par défaut de Laravel. */
class ValidationProblemResponse extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && $type->isInstanceOf(ValidationException::class);
    }

    public function toResponse(Type $type)
    {
        return ProblemDetails::response(422, 'validation', 'Données invalides', 'Paramètre invalide ou non autorisé', withErrors: true);
    }
}
