<?php

namespace App\OpenApi;

use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApiTypes;

/**
 * Construit la documentation OpenAPI d'une erreur au format du contrat (inspiré de la RFC 9457).
 */
final class ProblemDetails
{
    public static function response(int $status, string $type, string $title, string $description, bool $withErrors = false): Response
    {
        $body = (new OpenApiTypes\ObjectType)
            ->addProperty('type', (new OpenApiTypes\StringType)->example('https://api.tickethub.test/errors/'.$type))
            ->addProperty('title', (new OpenApiTypes\StringType)->example($title))
            ->addProperty('status', (new OpenApiTypes\IntegerType)->example($status))
            ->addProperty('detail', (new OpenApiTypes\StringType)->setDescription('Explication lisible de cette erreur précise.'));

        $required = ['type', 'title', 'status', 'detail'];

        if ($withErrors) {
            $body->addProperty(
                'errors',
                (new OpenApiTypes\ObjectType)
                    ->setDescription('Messages d\'erreur pour chaque champ refusé.')
                    ->additionalProperties((new OpenApiTypes\ArrayType)->setItems(new OpenApiTypes\StringType))
            );
            $required[] = 'errors';
        }

        $body->setRequired($required);

        return Response::make($status)
            ->setDescription($description)
            ->setContent('application/problem+json', Schema::fromType($body));
    }
}
