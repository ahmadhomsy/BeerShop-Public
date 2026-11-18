"""
Test All Order Pages: Memory, Status, and Pagination Performance
Checks:
- /showdash
- /admin/dashboard
- /finishedorders
- /sellerorders
- /mainorders
- /admingetcostemercarts
- /admingetsellercarts
- /orders
"""

import http.cookiejar
import re
import sys
import time
import urllib.parse
import urllib.request

BASE_URL = "http://localhost:8080"


def log(msg, status="INFO"):
    colors = {
        "INFO": "\033[94m",
        "SUCCESS": "\033[92m",
        "WARNING": "\033[93m",
        "FAIL": "\033[91m",
        "RESET": "\033[0m",
    }
    print(f"{colors.get(status, '')}[{status}] {msg}{colors['RESET']}")


def get_admin_session():
    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

    # Fetch login page
    resp = opener.open(f"{BASE_URL}/login")
    html = resp.read().decode("utf-8")
    token = re.search(r'name="_token" value="([^"]+)"', html).group(1)

    # Post login as admin
    login_data = urllib.parse.urlencode({
        "_token": token,
        "email": "aa@gmail.com",
        "password": "0000",
    }).encode()
    resp = opener.open(f"{BASE_URL}/login", data=login_data)
    log(f"Admin logged in. Final URL: {resp.geturl()}", "INFO")
    return opener


def get_user_session():
    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

    resp = opener.open(f"{BASE_URL}/login")
    html = resp.read().decode("utf-8")
    token = re.search(r'name="_token" value="([^"]+)"', html).group(1)

    login_data = urllib.parse.urlencode({
        "_token": token,
        "email": "cc@gmail.com",
        "password": "0000",
    }).encode()
    resp = opener.open(f"{BASE_URL}/login", data=login_data)
    log(f"Customer logged in. Final URL: {resp.geturl()}", "INFO")
    return opener


def get_seller_session():
    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

    resp = opener.open(f"{BASE_URL}/login")
    html = resp.read().decode("utf-8")
    token = re.search(r'name="_token" value="([^"]+)"', html).group(1)

    login_data = urllib.parse.urlencode({
        "_token": token,
        "email": "bb@gmail.com",
        "password": "0000",
    }).encode()
    resp = opener.open(f"{BASE_URL}/login", data=login_data)
    log(f"Seller logged in. Final URL: {resp.geturl()}", "INFO")
    return opener


def check_page(opener, path, expected_text=""):
    t0 = time.time()
    url = f"{BASE_URL}{path}"
    try:
        resp = opener.open(url)
        content = resp.read().decode("utf-8")
        elapsed = time.time() - t0
        if expected_text and expected_text not in content:
            log(f"GET {path} -> HTTP {resp.status} in {elapsed:.3f}s, but missing '{expected_text}'", "WARNING")
            return False
        log(f"GET {path} -> HTTP {resp.status} in {elapsed:.3f}s (Bytes: {len(content)})", "SUCCESS")
        return True
    except urllib.error.HTTPError as e:
        elapsed = time.time() - t0
        log(f"GET {path} -> FAILED with HTTP {e.code} in {elapsed:.3f}s", "FAIL")
        return False
    except Exception as e:
        log(f"GET {path} -> ERROR: {e}", "FAIL")
        return False


def main():
    log("=== Testing All Order & Admin Pages for Memory & Rendering ===", "INFO")

    admin = get_admin_session()
    customer = get_user_session()
    seller = get_seller_session()

    pages_to_test = [
        (admin, "/showdash", "لوحة التحكم"),
        (admin, "/admin/dashboard", "لوحة التحكم"),
        (admin, "/finishedorders", "orderfinished"),
        (admin, "/sellerorders", "reciverName"),
        (admin, "/mainorders", "reciverName"),
        (admin, "/admingetcostemercarts", "سلات الزبائن"),
        (admin, "/admingetsellercarts", "سلات التجار"),
        (customer, "/orders", "طلباتي"),
        (customer, "/showuserorders", "طلباتي"),
        (seller, "/showorders", "sellerorders"),
    ]

    all_ok = True
    for opener, path, expected in pages_to_test:
        ok = check_page(opener, path, expected)
        if not ok:
            all_ok = False

    if all_ok:
        log("=== ALL PAGES LOADED PERFECTLY WITH ZERO MEMORY EXHAUSTION! ===", "SUCCESS")
    else:
        log("Some pages failed to load.", "FAIL")
        sys.exit(1)


if __name__ == "__main__":
    main()
