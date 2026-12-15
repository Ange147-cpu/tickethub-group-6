# Mesure de référence (BIL-306)

Mesure prise **avant toute optimisation**. Les séances 4 à 7 seront comparées à ces valeurs.

## Conditions du test

| Élément | Valeur |
|---|---|
| Date | 15/12/2026 |
| Machine | HP ProBook, Intel Core i5-1135G7, 8 Go RAM — Windows 11, Docker Desktop (WSL2) |
| Jeu de données | `SEED_SCALE=full` (~500 000 billets) |
| `API_RATE_LIMIT` pendant le test | **100000** (remis à 60 après la mesure) |
| Script | `k6/baseline.js` — 20 utilisateurs virtuels pendant 1 minute |
| Requêtes | liste filtrée `GET /api/v1/events?filter[city]=Abidjan&sort=price` + détail `GET /api/v1/events/{id}` |
| Résultat brut | `perf/baseline.json` |

> ⚠ Tous les utilisateurs virtuels de k6 partent de la même adresse IP. Avec la limite normale
> (60 requêtes/minute), le test ne mesurerait que des 429 : la limite est donc relevée à 100000 pendant la mesure.

## Résultats

| Mesure | Valeur |
|---|---|
| p50 (médiane) `http_req_duration` | **5 640 ms** (5,64 s) |
| p95 `http_req_duration` | **12 550 ms** (12,55 s) |
| Débit (`http_reqs`) | **2,6 requêtes/s** (197 requêtes en 1 min 15 s) |
| Requêtes en échec (`http_req_failed`) | **0,00 %** (0 sur 197) |
| Réponses 429 | **0** (checks « pas de 429 » à 100 %, 392 checks réussis sur 392) |
| Autres valeurs | moyenne 6,3 s · min 2,52 s · p90 8,01 s · max 18,2 s |

## Lecture

Le seuil `p(95) < 500 ms` **n'est pas respecté** : p95 = 12,55 s, soit environ 25 fois trop lent. Aucune requête n'échoue
et aucune 429 n'apparaît : le serveur répond, mais lentement. Avec 20 utilisateurs simultanés, l'API ne traite
que 2,6 requêtes par seconde sur le jeu complet. C'est le point de départ que les séances 4 à 7 doivent améliorer
(index, cache Redis, requêtes optimisées) ; chaque optimisation sera comparée à ces valeurs.

## Facteurs qui peuvent fausser la mesure

- Docker Desktop sous Windows lit le code depuis un dossier Windows : les accès disque sont lents.
- k6 tourne sur la même machine que l'API : ils se partagent le processeur.
- Autres programmes ouverts pendant le test (navigateur, VS Code).

## Reproduire la mesure

1. Dans `.env` : `SEED_SCALE=full` et `API_RATE_LIMIT=100000`, puis `docker compose restart app`.
2. `docker compose exec app php artisan migrate:fresh --seed` (plusieurs minutes).
3. Lancer k6 (voir l'en-tête de `k6/baseline.js`).
4. Remettre `API_RATE_LIMIT=60` dans `.env`, puis `docker compose restart app`.