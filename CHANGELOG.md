# Changelog — API TicketHub

Toutes les évolutions notables du contrat de l'API sont notées ici.
Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/).

## [2.0.0] — 2026-12-15

### Ajouté
- **API v2** : `GET /api/v2/events` et `GET /api/v2/events/{event}` (BIL-304).
- Mêmes filtres, tri, recherche, pagination et format d'erreur que la v1.

### Modifié — changement cassant
- Les prix deviennent des objets `{ "amount", "currency" }` :
  - `price_from` : `"15000.00"` (v1) → `{ "amount": 15000, "currency": "XOF" }` (v2) ;
  - `ticket_categories[].price` et `ticket_categories[].currency` (v1) → `ticket_categories[].price` = `{ "amount", "currency" }` (v2).
- `amount` est un **entier** exprimé dans la plus petite unité de la devise (ISO 4217) :
  le centime pour l'euro (`12.50 EUR` → `1250`), le franc pour le XOF, qui n'a pas de sous-unité (`15000 XOF` → `15000`).
- Pourquoi : l'application mobile peut afficher et additionner les prix sans conversion ni erreur d'arrondi.

### Déprécié
- **API v1** (BIL-305). Toutes ses réponses, erreurs comprises, portent désormais :
  - `Deprecation: @1801440000` — dépréciée depuis le **1er février 2027** (RFC 9745) ;
  - `Sunset: Fri, 30 Apr 2027 23:59:59 GMT` — **supprimée après le 30 avril 2027** (RFC 8594) ;
  - `Link: </api/v2/events>; rel="successor-version"`.
- Les clients (site web) doivent migrer vers la v2 avant le 30 avril 2027.

## [1.1.0] — 2026-12-15

### Ajouté
- Jetons d'API Sanctum : `POST /api/v1/auth/tokens`, `DELETE /api/v1/auth/tokens/current` (BIL-301).
- Gestion des événements par l'organisateur : `POST /api/v1/events`, `PATCH /api/v1/events/{event}`,
  `POST /api/v1/events/{event}/publish` (BIL-302).
- Limitation de débit : 60 requêtes/minute (`API_RATE_LIMIT`), réponse 429 avec `Retry-After` (BIL-303).

## [1.0.0] — 2026-12-09

### Ajouté
- `GET /api/v1/events` : recherche, filtres, tri et pagination (BIL-103, BIL-201 à BIL-204).
- `GET /api/v1/events/{event}` : détail d'un événement publié (BIL-104).
- Format d'erreur uniforme inspiré de la RFC 9457 (BIL-105).
- Documentation OpenAPI sur `/docs/api` (BIL-205).
