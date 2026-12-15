<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * BIL-301 — Émettre et révoquer des jetons d'API (Sanctum).
 */
class TokenController extends Controller
{
    /**
     * Obtenir un jeton.
     *
     * Un organisateur (ou un admin) reçoit l'ability events:write ; un client, aucune.
     */
    public function store(CreateTokenRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->value())->first();

        // Même réponse que l'e-mail ou le mot de passe soit faux : on ne renseigne pas un attaquant.
        if (! $user || ! Hash::check($request->string('password')->value(), $user->password)) {
            abort(401, 'Identifiants invalides.');
        }

        // L'organisateur (et l'admin, qui peut tout gérer) reçoit events:write ; le client, aucune ability.
        $abilities = $user->hasRole(UserRole::Organizer) || $user->hasRole(UserRole::Admin) ? ['events:write'] : [];
        $token = $user->createToken($request->string('device_name')->value(), $abilities);

        return response()->json([
            'token' => $token->plainTextToken,
            'abilities' => $abilities,
        ], 201);
    }

    /**
     * Révoquer le jeton utilisé pour cette requête.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
