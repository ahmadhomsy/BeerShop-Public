"""
Requirement 5 Proof 6: Shared File Uploads Visibility Across Replicas
Slide 4 & 9:
  "ملف يرفعه مستخدم على النسخة 1، مستخدم آخر على النسخة 3 لا يراه"
  "ابحثوا عن كل ما يُحفظ محلياً داخل النسخة: في ذاكرتها، أو في ملفاتها، أو على قرصها."
Proof:
  1. Writes a real 1x1 PNG test image inside beershop_app1 (/var/www/public/uploads/).
  2. Verifies beershop_app2 and beershop_app3 immediately see the exact file inside their filesystem.
  3. Fetches the uploaded file over HTTP via Nginx Load Balancer (http://127.0.0.1:8000/uploads/...).
  4. Cleans up the test file so the workspace remains tidy.
"""

import sys
import base64
import subprocess
import urllib.request

TEST_FILENAME = "proof5_shared_upload_test.png"
CONTAINER_PATH = f"/var/www/public/uploads/{TEST_FILENAME}"
HTTP_URL = f"http://127.0.0.1:8000/uploads/{TEST_FILENAME}"

# Valid 1x1 transparent PNG (70 bytes)
PNG_B64 = "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=="
PNG_BYTES = base64.b64decode(PNG_B64)


def run_proof():
    print("=" * 72)
    print(" [PROOF 6] SHARED FILE UPLOADS VISIBILITY ACROSS REPLICAS")
    print("=" * 72)

    try:
        print(f"\n[Step 1] Writing test image inside beershop_app1: {CONTAINER_PATH}")
        subprocess.run(
            [
                "docker", "exec", "beershop_app1",
                "php", "-r",
                f"file_put_contents('{CONTAINER_PATH}', base64_decode('{PNG_B64}'));"
            ],
            check=True,
        )

        print("[Step 2] Checking immediate file visibility inside beershop_app2 and beershop_app3...")
        for node in ("beershop_app2", "beershop_app3"):
            res = subprocess.run(
                [
                    "docker", "exec", node,
                    "php", "-r",
                    f"echo file_exists('{CONTAINER_PATH}') ? strlen(file_get_contents('{CONTAINER_PATH}')) : 'MISSING';"
                ],
                capture_output=True,
                text=True,
                check=True,
            )
            out = res.stdout.strip()
            if out != str(len(PNG_BYTES)):
                print(f"  [ERROR] {node} failed to read shared upload ({out})")
                return False
            print(f"  [OK] {node} sees {CONTAINER_PATH} ({out} bytes)")

        print(f"[Step 3] Fetching {HTTP_URL} over HTTP via Nginx Load Balancer...")
        with urllib.request.urlopen(HTTP_URL, timeout=10) as resp:
            body = resp.read()
            if resp.status != 200 or body != PNG_BYTES:
                print(f"  [ERROR] Unexpected HTTP response ({resp.status}, {len(body)} bytes)")
                return False
            print(f"  [OK] HTTP 200, {len(body)} bytes verified identical!")

        print("\n" + "=" * 72)
        print(" [PASSED] File uploaded on node-1 is immediately accessible on ALL nodes!")
        print("=" * 72)
        return True

    finally:
        subprocess.run(
            ["docker", "exec", "beershop_app1", "rm", "-f", CONTAINER_PATH],
            capture_output=True,
        )


if __name__ == "__main__":
    ok = run_proof()
    sys.exit(0 if ok else 1)
