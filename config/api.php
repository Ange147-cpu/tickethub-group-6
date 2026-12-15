<?php

return [
    // BIL-303 : requêtes par minute autorisées sur /api/v1, par utilisateur ou par adresse IP.
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),

    // BIL-305 : calendrier de fin de vie de la v1 (en-têtes Deprecation et Sunset).
    'v1_deprecated_at' => '2027-02-01T00:00:00Z',
    'v1_sunset_at' => '2027-04-30T23:59:59Z',
];
