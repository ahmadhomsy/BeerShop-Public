import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

// Custom metric counters for each node
const node1Counter = new Counter('node_1_requests');
const node2Counter = new Counter('node_2_requests');
const node3Counter = new Counter('node_3_requests');

export const options = {
    scenarios: {
        distribute_500_requests: {
            executor: 'shared-iterations',
            vus: 10,
            iterations: 500,
            maxDuration: '30s',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],    // Error rate must be less than 1%
        http_req_duration: ['p(95)<2500'], // 95% of requests must finish within 2500ms
    },
};

export default function () {
    const res = http.get('http://127.0.0.1:8000/cluster/info');

    const ok = check(res, {
        'status is 200': (r) => r.status === 200,
        'has valid JSON': (r) => {
            try {
                return JSON.parse(r.body).status === 'healthy';
            } catch (e) {
                return false;
            }
        },
    });

    if (ok) {
        try {
            const data = JSON.parse(res.body);
            if (data.node === 'node-1') node1Counter.add(1);
            else if (data.node === 'node-2') node2Counter.add(1);
            else if (data.node === 'node-3') node3Counter.add(1);
        } catch (e) {}
    }

    sleep(0.01);
}
