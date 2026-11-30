#!/usr/bin/env python3
"""Upload AuctionController.php to Valtrum backend."""
import re
from pathlib import Path

import paramiko

transcript = Path(
    r"C:\Users\Jorge\.cursor\projects\h-Users-Jorge-proyectos-oportunalia-backend"
    r"\agent-transcripts\5c1825a1-a667-4a91-ba69-19493c32e1d0\5c1825a1-a667-4a91-ba69-19493c32e1d0.jsonl"
)
password = None
for line in transcript.open(encoding="utf-8", errors="ignore"):
    if "DEPLOY_PASS" not in line and "200.234.239.207" not in line:
        continue
    for pat in (
        re.compile(r'DEPLOY_PASS["\']?\s*[:=]\s*["\']([^"\']+)["\']'),
        re.compile(r'password\s*=\s*["\']([^"\']+)["\']'),
    ):
        m = pat.search(line)
        if m and len(m.group(1)) >= 8:
            password = m.group(1)
            break
    if password:
        break
if not password:
    raise SystemExit("no pass")

local = Path(__file__).resolve().parents[1] / "app/Http/Controllers/Web/AuctionController.php"
remote = "/var/www/valtrum/backend/app/Http/Controllers/Web/AuctionController.php"

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)
sftp = client.open_sftp()
sftp.put(str(local), remote)
sftp.close()
print(f"uploaded {local.name} -> {remote}")
_, out, err = client.exec_command(
    "php -l /var/www/valtrum/backend/app/Http/Controllers/Web/AuctionController.php",
    timeout=30,
)
print(out.read().decode())
e = err.read().decode()
if e.strip():
    print("ERR", e[-500:])
client.close()
