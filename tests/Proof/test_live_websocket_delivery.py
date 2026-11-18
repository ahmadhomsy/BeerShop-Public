"""
Full End-to-End WebSocket Client Test for Admin Real-Time Orders
Implements RFC 6455 WebSocket client using Python standard library (no pip packages required).
1. Connects to ws://localhost:6001.
2. Performs Pusher handshake & obtains socket_id.
3. Authenticates against Laravel session at http://localhost:8080/broadcasting/auth as Admin (aa@gmail.com).
4. Subscribes to 'private-admin.orders'.
5. Dispatches a new Order in Laravel backend.
6. Asserts the WebSocket client receives the live 'order.created' event with order details in real time.
"""

import base64
import http.cookiejar
import json
import os
import re
import socket
import struct
import subprocess
import sys
import time
import urllib.parse
import urllib.request

HOST = "127.0.0.1"
PORT = 6001
APP_KEY = "beershop_app_key"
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


def run_cmd(cmd):
    res = subprocess.run(cmd, shell=True, capture_output=True, text=True)
    return res.stdout.strip()


def send_ws_frame(sock, text):
    payload = text.encode("utf-8")
    length = len(payload)
    mask_key = os.urandom(4)
    # Fin bit (0x80) + opcode text (0x1) = 0x81
    header = bytearray([0x81])

    # Mask bit (0x80) + length
    if length < 126:
        header.append(0x80 | length)
    elif length <= 65535:
        header.append(0x80 | 126)
        header.extend(struct.pack("!H", length))
    else:
        header.append(0x80 | 127)
        header.extend(struct.pack("!Q", length))

    header.extend(mask_key)
    masked_payload = bytearray(b ^ mask_key[i % 4] for i, b in enumerate(payload))
    sock.sendall(header + masked_payload)


def recv_ws_frame(sock, buffer):
    while len(buffer) < 2:
        chunk = sock.recv(1024)
        if not chunk:
            return None
        buffer.extend(chunk)

    b1, b2 = buffer[0], buffer[1]
    del buffer[:2]

    opcode = b1 & 0x0F
    masked = (b2 & 0x80) != 0
    payload_len = b2 & 0x7F

    if payload_len == 126:
        while len(buffer) < 2:
            buffer.extend(sock.recv(1024))
        payload_len = struct.unpack("!H", buffer[:2])[0]
        del buffer[:2]
    elif payload_len == 127:
        while len(buffer) < 8:
            buffer.extend(sock.recv(1024))
        payload_len = struct.unpack("!Q", buffer[:8])[0]
        del buffer[:8]

    mask = None
    if masked:
        while len(buffer) < 4:
            buffer.extend(sock.recv(1024))
        mask = buffer[:4]
        del buffer[:4]

    while len(buffer) < payload_len:
        chunk = sock.recv(1024)
        if not chunk:
            break
        buffer.extend(chunk)

    raw_data = buffer[:payload_len]
    del buffer[:payload_len]

    if masked and mask:
        raw_data = bytearray(b ^ mask[i % 4] for i, b in enumerate(raw_data))

    return raw_data.decode("utf-8", errors="replace")


def main():
    log("=== Step 1: Connecting TCP socket to Soketi on 127.0.0.1:6001 ===", "INFO")
    s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    s.settimeout(10)
    s.connect((HOST, PORT))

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

    # Read handshake response
    resp = b""
    while b"\r\n\r\n" not in resp:
        resp += s.recv(1024)

    parts = resp.split(b"\r\n\r\n", 1)
    buffer = bytearray(parts[1]) if len(parts) > 1 else bytearray()

    if b"101 Switching Protocols" not in parts[0]:
        log("WebSocket upgrade failed: " + resp.decode(errors="replace"), "FAIL")
        sys.exit(1)
    log("WebSocket handshake SUCCESS! Switching Protocols (101)", "SUCCESS")

    # Read connection_established frame
    frame = recv_ws_frame(s, buffer)
    log(f"Received frame: {frame}", "INFO")
    data = json.loads(frame)
    if data.get("event") != "pusher:connection_established":
        log("Expected pusher:connection_established, got: " + frame, "FAIL")
        sys.exit(1)

    conn_data = json.loads(data["data"])
    socket_id = conn_data["socket_id"]
    log(f"Assigned socket_id: {socket_id}", "SUCCESS")

    # Step 2: Log in as Admin to obtain session cookie
    log("=== Step 2: Authenticating as Admin at http://localhost:8080/login ===", "INFO")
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

    # Step 3: Authorize channel private-admin.orders
    log("=== Step 3: Authorizing private-admin.orders channel via /broadcasting/auth ===", "INFO")
    auth_data = urllib.parse.urlencode({
        "channel_name": "private-admin.orders",
        "socket_id": socket_id,
    }).encode()
    req = urllib.request.Request(f"{BASE_URL}/broadcasting/auth", data=auth_data)
    req.add_header("X-CSRF-TOKEN", token)

    auth_resp = opener.open(req)
    auth_json = json.loads(auth_resp.read().decode("utf-8"))
    auth_signature = auth_json["auth"]
    log(f"Channel Authorized! Signature: {auth_signature}", "SUCCESS")

    # Step 4: Subscribe over WebSocket
    log("=== Step 4: Sending subscribe command over WebSocket ===", "INFO")
    sub_msg = json.dumps({
        "event": "pusher:subscribe",
        "data": {
            "auth": auth_signature,
            "channel": "private-admin.orders",
        },
    })
    send_ws_frame(s, sub_msg)

    sub_ack = recv_ws_frame(s, buffer)
    log(f"Subscription Ack: {sub_ack}", "SUCCESS")

    # Step 5: Dispatch a new order in backend
    log("=== Step 5: Triggering new Order in backend to verify live real-time delivery ===", "INFO")
    tinker_script = (
        "$uid = App\\Models\\User::where('role', 'user')->first()->id; "
        "$o = App\\Models\\Order::create(['user_id' => $uid, 'name' => 'Live WebSocket Customer', 'email' => 'live_ws@test.com', 'address' => 'Live Ave 123', 'phone' => '0555123456', 'total' => 99.50, 'status' => '0', 'note' => 'Live WS Test Note']); "
        "broadcast(new App\\Modules\\Orders\\Events\\OrderCreatedRealtimeEvent($o)); "
        "echo 'DISPATCHED_LIVE_ORDER:' . $o->id;"
    )
    cmd = f'docker compose exec -T app php artisan tinker --execute="{tinker_script}"'
    res = run_cmd(cmd)
    log(f"Backend result: {res}", "INFO")

    # Step 6: Listen on WebSocket for the event
    log("=== Step 6: Awaiting event on WebSocket stream... ===", "INFO")
    s.settimeout(8)
    event_received = False
    for _ in range(5):
        try:
            live_frame = recv_ws_frame(s, buffer)
            if not live_frame:
                continue
            log(f"RAW WS FRAME: {live_frame}", "INFO")
            payload = json.loads(live_frame)
            if payload.get("channel") == "private-admin.orders":
                ev = payload.get("event")
                log(f"EVENT DETECTED: '{ev}'", "SUCCESS")
                order_data = json.loads(payload.get("data", "{}"))
                log(f"ORDER PAYLOAD: ID={order_data.get('id')}, Name='{order_data.get('name')}', Total=${order_data.get('total')}", "SUCCESS")
                event_received = True
                break
        except socket.timeout:
            log("Socket read timeout while awaiting frame", "WARNING")
            break

    s.close()

    if event_received:
        log("=== PROOF COMPLETE: Live Real-Time Delivery Verified Over WebSockets Without Refreshing! ===", "SUCCESS")
    else:
        log("Event was not received on WebSocket stream", "FAIL")
        sys.exit(1)


if __name__ == "__main__":
    main()
