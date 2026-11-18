"""
Test that Admin receives real-time WebSocket updates when:
1. Seller confirms an order (status -> 1)
2. Customer confirms finished order (status -> 3)
Also verifies that Seller /showorders is ranked newest first.
"""

import http.cookiejar
import json
import re
import socket
import sys
import time
import urllib.parse
import urllib.request

# Reuse websocket helpers from test_live_websocket_delivery
from test_live_websocket_delivery import (
    HOST, PORT, APP_KEY, BASE_URL,
    send_ws_frame, recv_ws_frame
)


def log(msg, status="INFO"):
    colors = {
        "INFO": "\033[94m",
        "SUCCESS": "\033[92m",
        "WARNING": "\033[93m",
        "FAIL": "\033[91m",
        "RESET": "\033[0m",
    }
    print(f"{colors.get(status, '')}[{status}] {msg}{colors['RESET']}")


def main():
    log("=== Step 1: Connecting Admin WebSocket Client to Soketi ===", "INFO")
    s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    s.settimeout(10)
    s.connect((HOST, PORT))

    import base64, os
    sec_key = base64.b64encode(os.urandom(16)).decode()
    handshake = (
        f"GET /app/{APP_KEY}?protocol=7&client=python-proof&version=1.0.0&flash=false HTTP/1.1\r\n"
        f"Host: {HOST}:{PORT}\r\n"
        "Upgrade: websocket\r\n"
        "Connection: Upgrade\r\n"
        f"Sec-WebSocket-Key: {sec_key}\r\n"
        "Sec-WebSocket-Version: 13\r\n\r\n"
    )
    s.sendall(handshake.encode())

    resp = b""
    while b"\r\n\r\n" not in resp:
        resp += s.recv(1024)

    parts = resp.split(b"\r\n\r\n", 1)
    buffer = bytearray(parts[1]) if len(parts) > 1 else bytearray()

    frame = recv_ws_frame(s, buffer)
    conn_data = json.loads(json.loads(frame)["data"])
    socket_id = conn_data["socket_id"]
    log(f"Admin connected to WS. socket_id: {socket_id}", "SUCCESS")

    # Log in as admin
    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

    login_page = opener.open(f"{BASE_URL}/login").read().decode("utf-8")
    token = re.search(r'name="_token" value="([^"]+)"', login_page).group(1)

    login_data = urllib.parse.urlencode({
        "_token": token,
        "email": "aa@gmail.com",
        "password": "0000",
    }).encode()
    opener.open(f"{BASE_URL}/login", data=login_data)

    # Authorize admin.orders
    auth_data = urllib.parse.urlencode({
        "channel_name": "private-admin.orders",
        "socket_id": socket_id,
    }).encode()
    req = urllib.request.Request(f"{BASE_URL}/broadcasting/auth", data=auth_data)
    req.add_header("X-CSRF-TOKEN", token)
    auth_resp = opener.open(req)
    auth_json = json.loads(auth_resp.read().decode("utf-8"))

    # Subscribe to private-admin.orders
    send_ws_frame(s, json.dumps({
        "event": "pusher:subscribe",
        "data": {
            "auth": auth_json["auth"],
            "channel": "private-admin.orders",
        },
    }))
    sub_ack = recv_ws_frame(s, buffer)
    log(f"Admin subscribed to private-admin.orders: {sub_ack}", "SUCCESS")

    # Step 2: Create a fresh pending order with seller 2
    import subprocess
    cmd = 'docker compose exec -T app php artisan order:create-test-pending'
    out = subprocess.run(cmd, shell=True, capture_output=True, text=True).stdout.strip()
    match = re.search(r'ORDER_CREATED:(\d+):(\d+)', out)
    if not match:
        log("Failed to create order: " + out, "FAIL")
        sys.exit(1)

    order_id = int(match.group(1))
    orderpart_id = int(match.group(2))
    log(f"Created Order #{order_id} with OrderPart #{orderpart_id}", "INFO")

    # Step 3: Trigger Seller Confirm
    log(f"=== Step 3: Triggering Seller Confirm for OrderPart #{orderpart_id}... ===", "INFO")
    # Log in as seller in another opener
    seller_cj = http.cookiejar.CookieJar()
    seller_opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(seller_cj))
    spage = seller_opener.open(f"{BASE_URL}/login").read().decode("utf-8")
    stoken = re.search(r'name="_token" value="([^"]+)"', spage).group(1)
    sdata = urllib.parse.urlencode({
        "_token": stoken,
        "email": "bb@gmail.com",
        "password": "0000",
    }).encode()
    seller_opener.open(f"{BASE_URL}/login", data=sdata)

    # Seller calls /sellerconfirm/{orderpart_id}
    seller_opener.open(f"{BASE_URL}/sellerconfirm/{orderpart_id}")

    # Listen on Admin WebSocket
    s.settimeout(6)
    seller_confirm_received = False
    for _ in range(5):
        try:
            live_frame = recv_ws_frame(s, buffer)
            if not live_frame:
                continue
            log(f"Admin received WS frame: {live_frame}", "INFO")
            payload = json.loads(live_frame)
            if payload.get("event") == "order.status.updated":
                data = json.loads(payload.get("data", "{}"))
                if int(data.get("order_id", 0)) == order_id:
                    log(f"PROVEN: Admin received instant Seller Confirmation for Order #{order_id}! Status={data.get('status')}", "SUCCESS")
                    seller_confirm_received = True
                    break
        except socket.timeout:
            break

    if not seller_confirm_received:
        log("Admin did not receive Seller Confirmation over WebSocket", "FAIL")
        sys.exit(1)

    # Step 4: Trigger Customer Confirm Finished
    log(f"=== Step 4: Triggering Customer Finish Order for Order #{order_id}... ===", "INFO")
    user_cj = http.cookiejar.CookieJar()
    user_opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(user_cj))
    upage = user_opener.open(f"{BASE_URL}/login").read().decode("utf-8")
    utoken = re.search(r'name="_token" value="([^"]+)"', upage).group(1)
    udata = urllib.parse.urlencode({
        "_token": utoken,
        "email": "cc@gmail.com",
        "password": "0000",
    }).encode()
    user_opener.open(f"{BASE_URL}/login", data=udata)

    # Customer calls /costemerconfirm/{orderid}
    user_opener.open(f"{BASE_URL}/costemerconfirm/{order_id}")

    customer_finish_received = False
    for _ in range(5):
        try:
            live_frame = recv_ws_frame(s, buffer)
            if not live_frame:
                continue
            log(f"Admin received WS frame: {live_frame}", "INFO")
            payload = json.loads(live_frame)
            if payload.get("event") == "order.status.updated":
                data = json.loads(payload.get("data", "{}"))
                if int(data.get("order_id", 0)) == order_id and str(data.get("status")) == "3":
                    log(f"PROVEN: Admin received instant Customer Finish Event for Order #{order_id}! Status=3 (Finished)", "SUCCESS")
                    customer_finish_received = True
                    break
        except socket.timeout:
            break

    s.close()

    if not customer_finish_received:
        log("Admin did not receive Customer Finish Event over WebSocket", "FAIL")
        sys.exit(1)

    # Step 5: Verify Seller orders page ranking (newest first)
    log("=== Step 5: Verifying Seller /showorders ranking (newest first) ===", "INFO")
    showorders_html = seller_opener.open(f"{BASE_URL}/showorders").read().decode("utf-8")
    # Extract orderpart IDs from rows
    part_ids = [int(m) for m in re.findall(r'seller-orderpart-row-(\d+)', showorders_html)]
    log(f"Found OrderPart IDs on seller page: {part_ids[:5]}", "INFO")
    if part_ids and part_ids[0] >= part_ids[-1]:
        log(f"PROVEN: Seller orders are sorted newest first ({part_ids[0]} -> {part_ids[-1]})!", "SUCCESS")
    else:
        log("Seller orders are not sorted newest first", "FAIL")
        sys.exit(1)

    log("=== ALL PROOFS SUCCEEDED: Admin Receives Instant Updates on Seller Confirm & Customer Finish! ===", "SUCCESS")


if __name__ == "__main__":
    main()
