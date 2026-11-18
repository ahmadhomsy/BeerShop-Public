import base64
import hashlib
import http.cookiejar
import json
import os
import re
import socket
import ssl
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
    log("=== Testing Seller /showorders Real-Time Status Updates ===", "INFO")

    # Step 1: Login as Seller (bb@gmail.com)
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

    # Check /showorders HTML for data-order-id
    showorders_html = seller_opener.open(f"{BASE_URL}/showorders").read().decode("utf-8")
    if "data-order-id=" not in showorders_html or "data-orderpart-id=" not in showorders_html:
        log("FAIL: data-order-id or data-orderpart-id not found in /showorders HTML", "FAIL")
        sys.exit(1)
    log("SUCCESS: /showorders table rows include data-order-id and data-orderpart-id attributes!", "SUCCESS")

    # Step 2: Connect Seller WebSocket Client to Soketi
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
    log(f"Seller connected to WS. socket_id: {socket_id}", "SUCCESS")

    # Fetch seller user id (bb@gmail.com is seller 2)
    seller_id_match = re.search(r'const sellerId = (\d+);', showorders_html)
    seller_id = int(seller_id_match.group(1)) if seller_id_match else 2
    channel_name = f"private-seller.orders.{seller_id}"

    # Authorize seller channel
    auth_data = urllib.parse.urlencode({
        "channel_name": channel_name,
        "socket_id": socket_id,
    }).encode()
    req = urllib.request.Request(f"{BASE_URL}/broadcasting/auth", data=auth_data)
    req.add_header("X-CSRF-TOKEN", stoken)
    auth_resp = seller_opener.open(req)
    auth_json = json.loads(auth_resp.read().decode("utf-8"))

    # Subscribe
    send_ws_frame(s, json.dumps({
        "event": "pusher:subscribe",
        "data": {
            "auth": auth_json["auth"],
            "channel": channel_name,
        },
    }))
    sub_ack = recv_ws_frame(s, buffer)
    log(f"Seller subscribed to {channel_name}: {sub_ack}", "SUCCESS")

    # Step 3: Create a test pending order
    cmd = "docker compose exec -T app php artisan order:create-test-pending"
    out = subprocess.run(cmd, shell=True, capture_output=True, text=True).stdout.strip()
    match = re.search(r'ORDER_CREATED:(\d+):(\d+)', out)
    if not match:
        log("Failed to create order: " + out, "FAIL")
        sys.exit(1)
    order_id = int(match.group(1))
    orderpart_id = int(match.group(2))
    log(f"Created Order #{order_id} with OrderPart #{orderpart_id}", "INFO")

    # Step 4: Admin updates order to status '2' (With Customer / DConfirm)
    log(f"Simulating Admin DConfirm (status 2 - With Customer) for Order #{order_id}...", "INFO")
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
    admin_opener.open(f"{BASE_URL}/dconfirm/{order_id}")

    # Listen on Seller WebSocket
    s.settimeout(6)
    received_status_2 = False
    for _ in range(5):
        try:
            live_frame = recv_ws_frame(s, buffer)
            if not live_frame:
                continue
            log(f"Seller received WS frame: {live_frame}", "INFO")
            payload = json.loads(live_frame)
            if payload.get("event") == "order.status.updated":
                data = json.loads(payload.get("data", "{}"))
                if int(data.get("order_id", 0)) == order_id and str(data.get("status")) == "2":
                    log(f"PROVEN: Seller received 'With Customer' (status 2) update for Order #{order_id}!", "SUCCESS")
                    log(f"Payload order_part_ids: {data.get('order_part_ids')}", "SUCCESS")
                    received_status_2 = True
                    break
        except socket.timeout:
            break

    if not received_status_2:
        log("Seller did not receive status 2 update", "FAIL")
        sys.exit(1)

    # Step 5: Simulate Customer Confirm Finished (status 3 / Order Finished)
    log(f"Simulating Customer ConfirmFinishedOrders (status 3 - Order Finished) for Order #{order_id}...", "INFO")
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
    user_opener.open(f"{BASE_URL}/costemerconfirm/{order_id}")

    received_status_3 = False
    for _ in range(5):
        try:
            live_frame = recv_ws_frame(s, buffer)
            if not live_frame:
                continue
            log(f"Seller received WS frame: {live_frame}", "INFO")
            payload = json.loads(live_frame)
            if payload.get("event") == "order.status.updated":
                data = json.loads(payload.get("data", "{}"))
                if int(data.get("order_id", 0)) == order_id and str(data.get("status")) == "3":
                    log(f"PROVEN: Seller received 'Order Finished' (status 3) update for Order #{order_id}!", "SUCCESS")
                    received_status_3 = True
                    break
        except socket.timeout:
            break

    s.close()

    if not received_status_3:
        log("Seller did not receive status 3 update", "FAIL")
        sys.exit(1)

    log("=== ALL PROOFS SUCCEEDED: Seller Receives & Updates All Order Statuses in Real-Time! ===", "SUCCESS")


if __name__ == "__main__":
    main()

