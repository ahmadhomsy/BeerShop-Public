"""
Requirement 5 Proof 1: 500 Requests Distributed Across 3 Application Replicas
Algorithms: Nginx least_conn load balancer
Checks:
  - 500 total requests with concurrent connections
  - Verifies 100% 200 OK success rate
  - Tracks exact distribution across node-1, node-2, node-3
  - Generates clear summary table for presentation
"""

import sys
import time
import json
import urllib.request
import urllib.error
from concurrent.futures import ThreadPoolExecutor, as_completed
from collections import Counter

BASE_URL = "http://127.0.0.1:8000/cluster/info"
TOTAL_REQUESTS = 500
CONCURRENCY = 10

def send_request(request_id):
    start = time.time()
    try:
        req = urllib.request.Request(
            BASE_URL,
            headers={"User-Agent": f"BeerShop-LoadTester-500/1.0 (Req #{request_id})"}
        )
        with urllib.request.urlopen(req, timeout=10) as resp:
            elapsed = (time.time() - start) * 1000
            data = json.loads(resp.read().decode("utf-8"))
            node = data.get("node", "unknown")
            hostname = data.get("hostname", "unknown")
            served_by = resp.headers.get("X-Served-By", "unknown")
            session_driver = data.get("session_driver", "unknown")
            return {
                "id": request_id,
                "status": resp.status,
                "node": node,
                "hostname": hostname,
                "served_by": served_by,
                "session_driver": session_driver,
                "latency_ms": elapsed,
                "error": None
            }
    except Exception as e:
        elapsed = (time.time() - start) * 1000
        return {
            "id": request_id,
            "status": 0,
            "node": "error",
            "hostname": "error",
            "served_by": "none",
            "session_driver": "none",
            "latency_ms": elapsed,
            "error": str(e)
        }

def run_proof():
    print("=" * 70)
    print(" [PROOF 1] 500 REQUESTS LOAD DISTRIBUTION TEST (REQUIREMENT 5)")
    print(f" Target URL:   {BASE_URL}")
    print(f" Total Reqs:   {TOTAL_REQUESTS}")
    print(f" Concurrency:  {CONCURRENCY} parallel workers")
    print(f" Algorithm:    Nginx least_conn upstream cluster")
    print("=" * 70)

    start_time = time.time()
    results = []

    with ThreadPoolExecutor(max_workers=CONCURRENCY) as executor:
        futures = [executor.submit(send_request, i + 1) for i in range(TOTAL_REQUESTS)]
        for f in as_completed(futures):
            res = f.result()
            results.append(res)
            if len(results) % 50 == 0:
                print(f"  Processed {len(results)}/{TOTAL_REQUESTS} requests...")

    total_duration = time.time() - start_time
    success_count = sum(1 for r in results if r["status"] == 200)
    failed_count = TOTAL_REQUESTS - success_count
    node_counts = Counter(r["node"] for r in results if r["status"] == 200)
    latencies = [r["latency_ms"] for r in results if r["status"] == 200]

    min_lat = min(latencies) if latencies else 0
    max_lat = max(latencies) if latencies else 0
    avg_lat = sum(latencies) / len(latencies) if latencies else 0
    latencies.sort()
    p95_lat = latencies[int(len(latencies) * 0.95)] if latencies else 0

    print("\n" + "=" * 70)
    print("                    FINAL BENCHMARK RESULTS")
    print("=" * 70)
    print(f" Total Time:          {total_duration:.2f} seconds")
    print(f" Throughput:          {TOTAL_REQUESTS / total_duration:.1f} reqs/sec")
    print(f" Successful Requests: {success_count}/{TOTAL_REQUESTS} ({(success_count/TOTAL_REQUESTS)*100:.1f}%)")
    print(f" Failed Requests:     {failed_count}")
    print(f" Latency (ms):        Min: {min_lat:.1f}ms | Avg: {avg_lat:.1f}ms | P95: {p95_lat:.1f}ms | Max: {max_lat:.1f}ms")
    print("-" * 70)
    print(" LOAD DISTRIBUTION ACROSS APPLICATION NODES:")
    print("-" * 70)
    for node in sorted(node_counts.keys()):
        count = node_counts[node]
        pct = (count / success_count) * 100 if success_count else 0
        bar = "#" * int(pct / 2)
        print(f"   * {node:<10}: {count:>4} requests ({pct:>5.1f}%) | {bar}")
    print("-" * 70)

    # Assert distribution across all 3 nodes
    expected_nodes = {"node-1", "node-2", "node-3"}
    active_nodes = set(node_counts.keys())
    missing_nodes = expected_nodes - active_nodes

    if not missing_nodes and success_count == TOTAL_REQUESTS:
        print(" [PASSED] 500 requests successfully distributed across ALL 3 nodes!")
    else:
        print(f" [WARNING] Missing nodes from distribution: {missing_nodes}")

    output_path = "tests/proofs/load_distribution_500_results.json"
    with open(output_path, "w", encoding="utf-8") as f:
        json.dump({
            "timestamp": time.time(),
            "total_requests": TOTAL_REQUESTS,
            "concurrency": CONCURRENCY,
            "total_duration_sec": total_duration,
            "successful_requests": success_count,
            "failed_requests": failed_count,
            "distribution": dict(node_counts),
            "latency": {
                "min_ms": min_lat,
                "avg_ms": avg_lat,
                "p95_ms": p95_lat,
                "max_ms": max_lat
            }
        }, f, indent=2)
    print(f" Detailed results saved to: {output_path}")
    print("=" * 70)

    return success_count == TOTAL_REQUESTS and len(active_nodes) == 3

if __name__ == "__main__":
    ok = run_proof()
    sys.exit(0 if ok else 1)
