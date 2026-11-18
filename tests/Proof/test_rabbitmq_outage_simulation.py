import subprocess
import time

def run_cmd(cmd):
    p = subprocess.run(cmd, shell=True, capture_output=True, text=True)
    return p.returncode, p.stdout, p.stderr

print("=================================================================")
print(" SIMULATING RABBITMQ OUTAGE & OUTBOX RECOVERY")
print("=================================================================")

# 1. Stop RabbitMQ
print("\n[Step 1] Stopping RabbitMQ container to simulate broker crash...")
rc, out, err = run_cmd("docker-compose stop rabbitmq")
print("RabbitMQ stopped.")

# 2. Place an order or trigger OrderService while RabbitMQ is DOWN
print("\n[Step 2] Executing checkout / outbox creation while RabbitMQ is completely DOWN...")
rc, out, err = run_cmd("docker-compose exec -T app php tests/Proof/simulate_outbox_publish.php")
print("Execution result:\n" + out)

assert "CAUGHT_EXPECTED_BROKER_EXCEPTION" in out, f"Expected broker exception was not caught! Output: {out}"
assert "OUTBOX_STATUS: pending" in out or "OUTBOX_STATUS:pending" in out, f"Outbox message status should be pending! Output: {out}"

# 3. Start RabbitMQ back up
print("\n[Step 3] Restarting RabbitMQ container (simulating recovery)...")
run_cmd("docker-compose start rabbitmq")
print("Waiting 10 seconds for RabbitMQ to become healthy...")
time.sleep(10)

# 4. Run Outbox Relay to publish preserved messages
print("\n[Step 4] Running `php artisan outbox:relay` to push preserved messages...")
rc, out, err = run_cmd("docker-compose exec -T app php artisan outbox:relay")
print(out)

# 5. Verify the Outbox message status in database
print("\n[Step 5] Checking OutboxMessage status in DB...")
rc, out, err = run_cmd("docker-compose exec -T app php -r \"require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make('Illuminate\\Contracts\\Console\\Kernel')->bootstrap(); $m = App\\Models\\OutboxMessage::latest()->first(); echo 'FINAL_STATUS: ' . $m->status . ' PUBLISHED_AT: ' . $m->published_at . PHP_EOL;\"")
print(out)

assert "FINAL_STATUS: published" in out, "Outbox message was not successfully published after RabbitMQ recovery!"

print("=================================================================")
print(" SUCCESS: ZERO MESSAGES LOST DURING RABBITMQ DOWNTIME!")
print("=================================================================")
