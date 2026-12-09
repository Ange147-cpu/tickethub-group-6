# 001 — Stratégie de pagination

## Contexte
Le catalogue public et un futur export de billets doivent être paginés.
Mesures réalisées avec Tinker sur la base `full` (513 883 billets, table `tickets`),
15 éléments par page, 3 essais par mesure, valeur retenue : la médiane.

## Mesures (en millisecondes)
| Stratégie | Page | Essai 1 | Essai 2 | Essai 3 | Médiane |
| --------- | ---- | ------- | ------- | ------- | ------- |
| `paginate()` (offset) | 1 | 549,6 | 33,7 | 32,8 | **33,7** |
| `paginate()` (offset) | 20 000 | 106,1 | 92,4 | 89,6 | **92,4** |
| `cursorPaginate()` (cursor) | 1 | 22,8 | 2,6 | 2,0 | **2,6** |
| `cursorPaginate()` (cursor) | 20 000 | 1,1 | 1,8 | 2,2 | **1,8** |

Le premier essai est plus lent (cache MySQL froid juste après le seed) ; la médiane l'écarte.

## Constat
- `paginate()` exécute deux requêtes : un `COUNT(*)` sur toute la table (pour `total` et `last_page`),
  puis un `LIMIT 15 OFFSET n`. Avec l'offset, MySQL lit puis ignore toutes les lignes précédentes :
  le temps passe de 33,7 ms (page 1) à 92,4 ms (page 20 000), soit 2,7 fois plus lent,
  et continue d'augmenter avec le numéro de page.
- `cursorPaginate()` ne compte rien et reprend après le dernier `id` vu grâce à l'index de la clé primaire :
  le temps reste constant (environ 2 ms), au début comme à la page 20 000,
  soit environ 50 fois plus rapide que l'offset en fin de table.

## Décision
- **Catalogue public (`GET /api/v1/events`) : offset (`paginate()`).**
  Le nombre d'événements publiés et à venir reste modeste, les utilisateurs consultent les premières pages,
  et les applications mobile et web ont besoin du total et des numéros de page (`meta`).
- **Export de billets : cursor (`cursorPaginate()`).**
  L'export parcourt des centaines de milliers de lignes jusqu'à la fin : le temps par page doit rester constant,
  et il n'est jamais nécessaire de sauter directement à une page précise.

## Conséquences
- Le cursor ne fournit ni total ni numéro de page : impossible d'afficher « page 12 sur 40 »
  ou d'aller directement à une page. Il est réservé aux parcours séquentiels (export, synchronisation, défilement infini).
- Si le catalogue grossit fortement, le coût de l'offset et du `COUNT(*)` devra être réduit (cache, séance 4).