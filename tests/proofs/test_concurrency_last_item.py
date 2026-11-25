"""
Requirement 5 Proof 5: Concurrent Last-Item Checkout Race Condition Test
Slide 4:
  "اثنان يشتريان آخر قطعة في نفس اللحظة على نسختين مختلفتين"
Proof:
  1. Logs in two different customers ('cc@gmail.com' and 'nn@gmail.com') via /api/v1/auth/login.
  2. Records original PostgreSQL stock for Product #1 and temporarily sets available stock = 1.
  3. Uses threading.Barrier(2) to fire two simultaneous POST /api/v1/orders through Nginx least_conn
     so requests hit backend replicas concurrently.
  4. Verifies ONLY ONE order succeeds (201) and the second is cleanly rejected (422 insufficient stock),
     and PostgreSQL reserved_stock does not exceed 1 (zero overselling).
  5. Restores Product #1's exact original stock in PostgreSQL cleanly.
"""

import sys
import json
import uuid
import subprocess
import threading
import urllib.request
import urllib.error

BASE_URL = "http://127.0.0.1:8000/api/v1"
PRODUCT_ID = 1


def psql_query(sql, fetch=False):
    cmd = [
        "docker", "exec", "beershop_db_inventory",
        "psql", "-U", "inventory_user", "-d", "inventory_db",
        "-t", "-A", "-F", ",", "-c", sql
    ]
    res = subprocess.run(cmd, capture_output=True, text=True, check=True)
    return res.stdout.strip() if fetch else None


def jwt_login(email, password):
    payload = json.dumps({"email": email, "password": password}).encode("utf-8")
    req = urllib.request.Request(
        f"{BASE_URL}/auth/login",
        data=payload,
        headers={"Content-Type": "application/json", "Accept": "application/json"},
    )
    with urllib.request.urlopen(req, timeout=10) as resp:
        body = json.loads(resp.read().decode("utf-8"))
        return body["data"]["token"]


def run_proof():
    print("=" * 72)
    print(" [PROOF 5] CONCURRENT LAST-ITEM CHECKOUT RACE CONDITION TEST")
    print("=" * 72)

    orig_raw = psql_query(
        f"SELECT total_stock, reserved_stock FROM inventory WHERE product_id = {PRODUCT_ID};",
        fetch=True,
    )
    orig_total, orig_reserved = [int(x.strip()) for x in orig_raw.split(",")]
    print(f"  Original Inventory for Product #{PRODUCT_ID}: total={orig_total}, reserved={orig_reserved}")

    try:
        psql_query(f"UPDATE inventory SET total_stock = 1, reserved_stock = 0 WHERE product_id = {PRODUCT_ID};")
        print(f"  Test Condition Set: total_stock=1, reserved_stock=0 (Available = 1 unit)")

        token_u1 = jwt_login("cc@gmail.com", "0000")
        token_u2 = jwt_login("nn@gmail.com", "0000")
        print("  Authenticated 2 separate customers via JWT API.")

        barrier = threading.Barrier(2)
        results = []
        lock = threading.Lock()

        def place_order(label, token, email):
            payload = json.dumps({
                "name": f"Race Tester {label}",
                "email": email,
                "address": "Damascus Concurrent St",
                "phone": "0911223344",
                "items": [{"product_id": PRODUCT_ID, "quantity": 1}],
            }).encode("utf-8")
            req = urllib.request.Request(
                f"{BASE_URL}/orders",
                data=payload,
                headers={
                    "Authorization": f"Bearer {token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "Idempotency-Key": f"proof5-race-{uuid.uuid4()}",
                },
            )
            barrier.wait()
            try:
                with urllib.request.urlopen(req, timeout=15) as resp:
                    node = resp.headers.get("X-Backend-Node", "unknown")
                    with lock:
                        results.append((label, resp.status, node, "Order Created"))
            except urllib.error.HTTPError as e:
                node = e.headers.get("X-Backend-Node", "unknown")
                err_body = e.read().decode("utf-8", errors="ignore")
                try:
                    msg = json.loads(err_body).get("message", err_body)
                except Exception:
                    msg = err_body
                with lock:
                    results.append((label, e.code, node, msg))

        t1 = threading.Thread(target=place_order, args=("Customer-A (cc)", token_u1, "cc@gmail.com"))
        t2 = threading.Thread(target=place_order, args=("Customer-B (nn)", token_u2, "nn@gmail.com"))
        t1.start()
        t2.start()
        t1.join()
        t2.join()

        print("\n[Concurrent Responses]:")
        for label, status, node, msg in sorted(results):
            print(f"  * {label:<18} -> HTTP {status} | Node: {node} | {msg}")

        after_raw = psql_query(
            f"SELECT total_stock, reserved_stock FROM inventory WHERE product_id = {PRODUCT_ID};",
            fetch=True,
        )
        after_total, after_reserved = [int(x.strip()) for x in after_raw.split(",")]
        print(f"\n  PostgreSQL Inventory After Race: total_stock={after_total}, reserved_stock={after_reserved}")

        created_count = sum(1 for r in results if r[1] in (200, 201))
        rejected_count = sum(1 for r in results if r[1] == 422)

        passed = created_count == 1 and rejected_count == 1 and after_reserved == 1
        print("\n" + "=" * 72)
        if passed:
            print(" [PASSED] Exactly 1 customer won the last unit; 1 was safely rejected. ZERO overselling!")
        else:
            print(" [FAILED] Unexpected race outcome.")
        print("=" * 72)
        return passed

    finally:
        psql_query(
            f"UPDATE inventory SET total_stock = {orig_total}, reserved_stock = {orig_reserved} "
            f"WHERE product_id = {PRODUCT_ID};"
        )
        print(f"  Restored Product #{PRODUCT_ID} original stock (total={orig_total}, reserved={orig_reserved}).")


if __name__ == "__main__":
    ok = run_proof()
    sys.exit(0 if ok else 1)
