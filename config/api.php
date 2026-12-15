<?php

return [
    // BIL-303 : requêtes par minute autorisées sur /api/v1, par utilisateur ou par adresse IP.
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),
];
