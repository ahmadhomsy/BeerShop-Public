import base64
import http.cookiejar
import json
import os
import re
import socket
import subprocess
import sys
import time
import urllib.parse
import urllib.request

BASE_URL = "http://localhost:8080"
SOKETI_HOST = "127.0.0.1"
SOKETI_PORT = 6001


def log(msg, status="INFO"):
    colors = {
        "INFO": "\033[94m",
        "SUCCESS": "\033[92m",
        "WARNING": "\033[93m",
        "FAIL": "\033[91m",
        "RESET": "\033[0m",
    }
    print(f"{colors.get(status, '')}[{status}] {msg}{colors['RESET']}")


def recv_ws_frame(s, buffer):
    while True:
        if len(buffer) >= 2:
            first_byte = buffer[0]
            opcode = first_byte & 0x0F
            if opcode == 0x8:
                return None
            second_byte = buffer[1]
            payload_len = second_byte & 0x7F
            offset = 2
            if payload_len == 126:
                if len(buffer) < 4:
                    chunk = s.recv(4096)
                    if not chunk:
                        return None
                    buffer.extend(chunk)
                    continue
                payload_len = int.from_bytes(buffer[2:4], "big")
                offset = 4
            elif payload_len == 127:
                if len(buffer) < 10:
                    chunk = s.recv(4096)
                    if not chunk:
                        return None
                    buffer.extend(chunk)
                    continue
                payload_len = int.from_bytes(buffer[2:10], "big")
                offset = 10

            if len(buffer) >= offset + payload_len:
                payload = buffer[offset:offset + payload_len]
                del buffer[:offset + payload_len]
                return payload.decode("utf-8", errors="ignore")

        chunk = s.recv(4096)
        if not chunk:
            return None
        buffer.extend(chunk)


def send_ws_frame(s, text):
    payload = text.encode("utf-8")
    length = len(payload)
    mask_key = os.urandom(4)
    header = bytearray([0x81])
    if length <= 125:
        header.append(0x80 | length)
    elif length <= 65535:
        header.append(0x80 | 126)
        header.extend(length.to_bytes(2, "big"))
    else:
        header.append(0x80 | 127)
        header.extend(length.to_bytes(8, "big"))

    header.extend(mask_key)
    masked = bytearray(b ^ mask_key[i % 4] for i, b in enumerate(payload))
    s.sendall(header + masked)


def main():
    log("=== Testing /mainorders Real-Time Update on Seller Confirm ===", "INFO")

    # Step 1: Admin Login and verify HTML tags
    admin_cj = http.cookiejar.CookieJar()
    admin_opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(admin_cj))
    apage = admin_opener.open(f"{BASE_URL}/login").read().decode("utf-8")
    atoken = re.search(r'name="_token" value="([^"]+)"', apage).group(1)
    adata = urllib.parse.urlencode({
        "_token": atoken,
        "email": "aa@gmail.com",
        "password": "0000",
    }).encode()
    admin_opener.open(f"{BASE_URL}/login", data=adata)

    mainorders_html = admin_opener.open(f"{BASE_URL}/mainorders").read().decode("utf-8")
    if "admin-order-status-" not in mainorders_html or "admin-order-action-" not in mainorders_html:
        log("FAIL: admin-order-status- or admin-order-action- missing in /mainorders HTML", "FAIL")
        sys.exit(1)
    if "admin-orderpart-status-text" not in mainorders_html:
        log("FAIL: admin-orderpart-status-text missing in /mainorders HTML", "FAIL")
        sys.exit(1)
    log("SUCCESS: /mainorders HTML includes all required IDs and classes for real-time DOM manipulation!", "SUCCESS")

    # Step 2: Connect Admin to Soketi
    s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    s.connect((SOKETI_HOST, SOKETI_PORT))
    sec_key = base64.b64encode(os.urandom(16)).decode()
    handshake = (
        f"GET /app/beershop_app_key?protocol=7&client=js&version=8.4.0-pusher-library HTTP/1.1\r\n"
        f"Host: {SOKETI_HOST}:{SOKETI_PORT}\r\n"
        f"Upgrade: websocket\r\n"
        f"Connection: Upgrade\r\n"
        f"Sec-WebSocket-Key: {sec_key}\r\n"
        f"Sec-WebSocket-Version: 13\r\n\r\n"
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

    # Authorize private-admin.orders
    auth_data = urllib.parse.urlencode({
        "channel_name": "private-admin.orders",
        "socket_id": socket_id,
    }).encode()
    req = urllib.request.Request(f"{BASE_URL}/broadcasting/auth", data=auth_data)
    req.add_header("X-CSRF-TOKEN", atoken)
    auth_resp = admin_opener.open(req)
    auth_json = json.loads(auth_resp.read().decode("utf-8"))

    send_ws_frame(s, json.dumps({
        "event": "pusher:subscribe",
        "data": {
            "auth": auth_json["auth"],
            "channel": "private-admin.orders",
        },
    }))
    sub_ack = recv_ws_frame(s, buffer)
    log(f"Admin subscribed to private-admin.orders: {sub_ack}", "SUCCESS")

    # Step 3: Create a test order
    cmd = "docker compose exec -T app php artisan order:create-test-pending"
    out = subprocess.run(cmd, shell=True, capture_output=True, text=True).stdout.strip()
    match = re.search(r'ORDER_CREATED:(\d+):(\d+)', out)
    if not match:
        log("Failed to create order: " + out, "FAIL")
        sys.exit(1)
    order_id = int(match.group(1))
    orderpart_id = int(match.group(2))
    log(f"Created Order #{order_id} with OrderPart #{orderpart_id}", "INFO")

    # Step 4: Seller confirms order via /sellerconfirm/{orderpart_id}
    log(f"Seller logging in and calling /sellerconfirm/{orderpart_id}...", "INFO")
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
    seller_opener.open(f"{BASE_URL}/sellerconfirm/{orderpart_id}")

    # Step 5: Await live event on Admin WebSocket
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
                    status_received = str(data.get("status"))
                    status_label = str(data.get("status_label"))
                    order_part_ids = data.get("order_part_ids", [])
                    log(f"PROVEN: Admin captured seller confirmation for Order #{order_id}!", "SUCCESS")
                    log(f"Status: '{status_received}', Label: '{status_label}', Part IDs: {order_part_ids}", "SUCCESS")
                    assert status_received == "1"
                    assert "Delivery" in status_label or "driver" in status_label.lower()
                    assert orderpart_id in order_part_ids
                    seller_confirm_received = True
                    break
        except socket.timeout:
            break

    s.close()

    if not seller_confirm_received:
        log("FAIL: Admin did not receive Seller Confirmation over WebSocket", "FAIL")
        sys.exit(1)

    log("=== ALL PROOFS SUCCEEDED: /mainorders Real-Time Update on Seller Confirm is Fully Verified! ===", "SUCCESS")


if __name__ == "__main__":
    main()

