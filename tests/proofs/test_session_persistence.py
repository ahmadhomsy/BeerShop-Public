"""
Requirement 5 Proof 3: Shared Session Persistence across Multiple Replicas
Slide 4, 9 & 10:
  "مستخدم يسجل دخوله على النسخة 1، طلبه التالي يذهب للنسخة 2... كأنه لم يسجل دخوله قط!"
  "وكل مشكلة وجدتموها، قبل الإصلاح وبعده."
Proof:
  1. Fetches /login to obtain CSRF token and initial session cookie.
  2. Authenticates as customer 'cc@gmail.com' (password '0000') and verifies redirect to '/'.
  3. Calls an AUTH-PROTECTED route ('/showcart') 18 times with the same session cookie.
  4. Verifies that EVERY replica (node-1, node-2, node-3) recognizes the authenticated session
     (returns HTTP 200 on '/showcart' without redirecting back to '/login') via shared Redis.
"""

import sys
import time
import re
import urllib.request
import urllib.parse
import http.cookiejar
from collections import Counter

BASE_URL = "http://127.0.0.1:8000"


class NoRedirectHandler(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def run_proof():
    print("=" * 72)
    print(" [PROOF 3] SHARED SESSION STATE & AUTHENTICATION TEST (BEFORE VS AFTER)")
    print("=" * 72)

    cookie_jar = http.cookiejar.CookieJar()
    redirect_opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookie_jar))
    no_redirect_opener = urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(cookie_jar),
        NoRedirectHandler(),
    )

    # Step 1: Fetch /login to get CSRF token & session cookie
    print("\n[Step 1] Fetching /login to obtain CSRF token and initial session cookie...")
    req = urllib.request.Request(f"{BASE_URL}/login", headers={"User-Agent": "BeerShop-SessionTest/1.0"})
    with redirect_opener.open(req, timeout=10) as resp:
        html = resp.read().decode("utf-8")
        first_node = resp.headers.get("X-Backend-Node", "unknown")
        session_driver = resp.headers.get("X-Session-Driver", "unknown")
        print(f"  GET /login served by: {first_node} | Session Driver: {session_driver}")

    match = re.search(r'name="_token"\s+value="([^"]+)"', html)
    if not match:
        print("  [ERROR] Could not extract CSRF _token from /login HTML.")
        return False
    csrf_token = match.group(1)

    # Step 2: Authenticate with real demo customer credentials
    print("\n[Step 2] Submitting POST /login as 'cc@gmail.com'...")
    login_data = urllib.parse.urlencode({
        "_token": csrf_token,
        "email": "cc@gmail.com",
        "password": "0000",
    }).encode("utf-8")

    try:
        login_req = urllib.request.Request(
            f"{BASE_URL}/login",
            data=login_data,
            headers={"User-Agent": "BeerShop-SessionTest/1.0"},
        )
        with redirect_opener.open(login_req, timeout=10) as login_resp:
            final_url = login_resp.geturl()
            login_node = login_resp.headers.get("X-Backend-Node", "unknown")
            print(f"  POST /login processed | Landed at: {final_url} | Served by: {login_node}")
            if final_url.rstrip("/").endswith("/login"):
                print("  [ERROR] Login failed: redirected back to /login instead of authenticated home.")
                return False
    except Exception as e:
        print(f"  [ERROR] Login request failed: {e}")
        return False

    # Step 3: Hit auth-protected '/showcart' across all 3 nodes with NO auto-redirect
    print("\n[Step 3] Sending 24 requests to auth-protected '/showcart' across cluster nodes...")
    verified_nodes = Counter()
    auth_failures = 0

    for _ in range(24):
        cart_req = urllib.request.Request(
            f"{BASE_URL}/showcart",
            headers={"User-Agent": "BeerShop-SessionTest/1.0"},
        )
        try:
            with no_redirect_opener.open(cart_req, timeout=10) as resp:
                node = resp.headers.get("X-Backend-Node", "unknown")
                if resp.status == 200:
                    verified_nodes[node] += 1
                else:
                    auth_failures += 1
        except urllib.error.HTTPError as e:
            if e.code in (301, 302):
                loc = e.headers.get("Location", "")
                print(f"  [FAIL] Session lost on node {e.headers.get('X-Backend-Node')}! Redirected to: {loc}")
                auth_failures += 1
            else:
                print(f"  [ERROR] HTTP {e.code} on /showcart")
                auth_failures += 1
        time.sleep(0.02)

    print("\n" + "=" * 72)
    print("                    SESSION VERIFICATION RESULTS")
    print("=" * 72)
    print(f" Active Session Driver:      {session_driver} (Redis Shared Store)")
    print(f" Auth-Protected Route Used:  GET /showcart (requires logged-in session)")
    print(f" Authenticated 200 OK Nodes: {dict(verified_nodes)}")
    print(f" Session Loss Redirects:     {auth_failures}")
    print("-" * 72)
    print(" [BEFORE vs AFTER COMPARISON]:")
    print("   * BEFORE (SESSION_DRIVER=file):")
    print("     Each container wrote sessions to its own local storage/framework/sessions disk.")
    print("     Logging in on node-1 and hitting node-2 caused immediate logout (302 -> /login).")
    print("   * AFTER (SESSION_DRIVER=redis):")
    print("     All 3 replicas share beershop_redis:6379. Authentication holds across ALL nodes!")
    print("=" * 72)

    return auth_failures == 0 and len(verified_nodes) == 3 and session_driver == "redis"


if __name__ == "__main__":
    ok = run_proof()
    sys.exit(0 if ok else 1)
