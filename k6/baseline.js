// BIL-306 — Mesure de référence de l'API, prise AVANT toute optimisation (séances 4 à 7).
// Lancement (voir perf/README.md) :
//   docker run --rm -i --network <projet>_default -e BASE_URL=http://app:8080 \
//     -v "$PWD":/work -w /work grafana/k6 run --summary-export=perf/baseline.json k6/baseline.js
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 20,
    duration: '1m',
    thresholds: {
        http_req_duration: ['p(95)<500'],
        http_req_failed: ['rate<0.01'],
    },
    // med = p50 ; on exporte aussi p90 et p95.
    summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
};

const BASE = __ENV.BASE_URL || 'http://localhost:8000';

// Une seule fois avant le test : on récupère des identifiants d'événements publiés pour le détail.
export function setup() {
    const res = http.get(`${BASE}/api/v1/events?per_page=100`);
    const ids = res.json('data.#.id') || [];

    if (ids.length === 0) {
        throw new Error('Aucun événement publié : lancez le seed avant la mesure.');
    }

    return { ids };
}

export default function (data) {
    // 1. Liste filtrée et triée (requête représentative du catalogue).
    const liste = http.get(`${BASE}/api/v1/events?filter%5Bcity%5D=Abidjan&sort=price`, {
        tags: { name: 'liste filtrée' },
    });
    check(liste, {
        'liste : statut 200': (r) => r.status === 200,
        'liste : pas de 429': (r) => r.status !== 429,
    });

    // 2. Détail d'un événement tiré au hasard.
    const id = data.ids[Math.floor(Math.random() * data.ids.length)];
    const detail = http.get(`${BASE}/api/v1/events/${id}`, {
        tags: { name: 'détail' },
    });
    check(detail, {
        'détail : statut 200': (r) => r.status === 200,
        'détail : pas de 429': (r) => r.status !== 429,
    });

    sleep(1);
}