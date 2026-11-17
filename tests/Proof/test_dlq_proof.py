"""
Proof Script 2: Dead Letter Queue (DLQ) & Permanent Failure Rerouting
Requirement: ومكان منفصل يُسمى DLQ للرسائل التي تفشل دائماً (A separate place called DLQ for permanently failing messages).

Procedure:
1. Check initial DLQ count on RabbitMQ queue 'order_emails_dlq'.
2. Dispatch a failing job configured with tries=1 that throws an Exception.
3. The worker fails the job after reaching max tries.
4. The failed() lifecycle hook and RabbitMQ DLX routes the payload into 'order_emails_dlq'.
5. Verify via RabbitMQ Management API that 'order_emails_dlq' received the message.
"""

import base64
import json
import subprocess
import sys
import time
import urllib.request
import urllib.error

RABBITMQ_QUEUES_API = "http://localhost:15672/api/queues"
RABBITMQ_AUTH = ("beershop_rabbit", "rabbit_password")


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
    result = subprocess.run(cmd, shell=True, capture_output=True, text=True)
    if result.returncode != 0:
        log(f"Command failed: {cmd}\n{result.stderr}", "FAIL")
    return result.stdout.strip()


def get_rabbitmq_queue_status(queue_name="order_emails_dlq"):
    try:
        req = urllib.request.Request(RABBITMQ_QUEUES_API)
        creds = base64.b64encode(f"{RABBITMQ_AUTH[0]}:{RABBITMQ_AUTH[1]}".encode()).decode()
        req.add_header("Authorization", f"Basic {creds}")
        with urllib.request.urlopen(req, timeout=5) as resp:
            data = json.loads(resp.read().decode())
            for q in data:
                if q.get("name") == queue_name:
                    return q.get("messages", 0), q.get("messages_ready", 0)
            return 0, 0
    except Exception as e:
        log(f"RabbitMQ API error: {e}", "WARNING")
        return None, None


def main():
    log("=== Starting Proof: Dead Letter Queue (DLQ) Rerouting ===", "INFO")

    # Step 1: Initial check of DLQ
    initial_dlq, _ = get_rabbitmq_queue_status("order_emails_dlq")
    initial_dlq = initial_dlq or 0
    log(f"Step 1: Current messages in DLQ ('order_emails_dlq'): {initial_dlq}", "INFO")

    # Step 2: Dispatch a failing job
    log("Step 2: Dispatching a failing order job designed to simulate permanent mail transport failure...", "INFO")
    tinker_script = (
        "$uid = App\\Models\\User::first()->id; "
        "$o = App\\Models\\Order::create(['user_id' => $uid, 'name' => 'DLQ Test Order', 'email' => 'dlq@example.com', 'address' => 'DLQ St', 'phone' => '999', 'total' => 19.99, 'status' => '0', 'note' => '']); "
        "App\\Jobs\\FailingTestOrderJob::dispatch($o); "
        "echo 'DISPATCHED_FAILING_JOB:' . $o->id;"
    )
    cmd = f'docker compose exec -T app php artisan tinker --execute="{tinker_script}"'
    res = run_cmd(cmd)
    log(f"Result: {res}", "INFO")

    # Step 3: Monitor DLQ count
    log("Step 3: Waiting for worker to process, exhaust retries, and route to DLQ...", "INFO")
    arrived = False
    for i in range(12):
        time.sleep(2)
        current_dlq, _ = get_rabbitmq_queue_status("order_emails_dlq")
        if current_dlq is not None and current_dlq > initial_dlq:
            arrived = True
            log(f"Detected message arrived in DLQ! Total count went from {initial_dlq} to {current_dlq}", "SUCCESS")
            break

    if not arrived:
        log("Message did not arrive in DLQ within expected timeout.", "FAIL")
        sys.exit(1)

    log("=== PROOF COMPLETE: Permanently failed messages are safely routed to DLQ! ===", "SUCCESS")


if __name__ == "__main__":
    main()
