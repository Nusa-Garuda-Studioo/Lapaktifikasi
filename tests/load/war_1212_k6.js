/**
 * Load Test k6 — Simulasi War Event 12.12 (Ribuan Virtual Users Serentak)
 *
 * Cara menjalankan (di staging / sebelum Hari-H dengan item dummy):
 *   k6 run \
 *     -e BASE_URL=https://staging.lapaktifikasi.com \
 *     -e EVENT_SLUG=event-12-12 \
 *     -e EVENT_ITEM_ID=1 \
 *     -e SESSION_COOKIE="laravel_session=..." \
 *     -e CSRF_TOKEN="..." \
 *     tests/load/war_1212_k6.js
 *
 * Catatan:
 * - Untuk uji beban pure endpoint War Gate, set TURNSTILE_ENABLED=false di staging.
 * - Skenario 1 (status_viewers): mensimulasikan ribuan viewer menonton halaman/status war.
 * - Skenario 2 (war_claim_burst): mensimulasikan burst klaim serentak di detik 12:12:00.
 */
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const EVENT_SLUG = __ENV.EVENT_SLUG || 'event-12-12';
const EVENT_ITEM_ID = __ENV.EVENT_ITEM_ID || '1';
const SESSION_COOKIE = __ENV.SESSION_COOKIE || '';
const CSRF_TOKEN = __ENV.CSRF_TOKEN || '';

const wonCounter = new Counter('war_won_total');
const soldOutCounter = new Counter('war_sold_out_total');
const rateLimitedCounter = new Counter('war_rate_limited_total');
const serverErrorCounter = new Counter('war_http_5xx_total');

export const options = {
    scenarios: {
        status_viewers: {
            executor: 'ramping-vus',
            exec: 'pollStatus',
            startVUs: 50,
            stages: [
                { duration: '15s', target: 500 },
                { duration: '20s', target: 1500 },
                { duration: '10s', target: 0 },
            ],
        },
        war_claim_burst: {
            executor: 'shared-iterations',
            exec: 'attemptClaim',
            vus: 200,
            iterations: 600,
            startTime: '10s',
            maxDuration: '30s',
        },
    },
    thresholds: {
        http_req_duration: ['p(95)<500'],
        war_http_5xx_total: ['count==0'],
    },
};

export function pollStatus() {
    const res = http.get(`${BASE_URL}/api/war/status/${EVENT_SLUG}`, {
        headers: { Accept: 'application/json' },
    });

    if (res.status >= 500) {
        serverErrorCounter.add(1);
    }

    check(res, {
        'status 200 or 429': (r) => r.status === 200 || r.status === 429,
    });

    sleep(2 + Math.random() * 2);
}

export function attemptClaim() {
    if (!SESSION_COOKIE) {
        // Tanpa cookie auth, cukup uji proteksi endpoint
        const r = http.post(`${BASE_URL}/api/war/claim/${EVENT_ITEM_ID}`, '{}', {
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        });
        if (r.status >= 500) serverErrorCounter.add(1);
        return;
    }

    const headers = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Cookie: SESSION_COOKIE,
        'X-CSRF-TOKEN': CSRF_TOKEN,
        'X-Requested-With': 'XMLHttpRequest',
    };

    const tokRes = http.post(`${BASE_URL}/api/war/token/${EVENT_ITEM_ID}`, '{}', { headers });
    if (tokRes.status >= 500) {
        serverErrorCounter.add(1);
        return;
    }
    if (tokRes.status === 429) {
        rateLimitedCounter.add(1);
        return;
    }

    let tokBody = {};
    try {
        tokBody = tokRes.json();
    } catch (e) {
        return;
    }

    if (tokBody.status === 'sold_out') {
        soldOutCounter.add(1);
        return;
    }
    if (!tokBody.drop_token) {
        return;
    }

    const claimRes = http.post(
        `${BASE_URL}/api/war/claim/${EVENT_ITEM_ID}`,
        JSON.stringify({ drop_token: tokBody.drop_token, turnstile_token: '' }),
        { headers }
    );

    if (claimRes.status >= 500) {
        serverErrorCounter.add(1);
        return;
    }
    if (claimRes.status === 429) {
        rateLimitedCounter.add(1);
        return;
    }

    let claimBody = {};
    try {
        claimBody = claimRes.json();
    } catch (e) {
        return;
    }

    if (claimBody.status === 'won' || claimBody.status === 'reserved') {
        wonCounter.add(1);
    } else if (claimBody.status === 'sold_out') {
        soldOutCounter.add(1);
    }
}
