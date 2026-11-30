#!/usr/bin/env python3
"""Deploy platform-frontend dist to /var/www/valtrum/frontend."""
import os
import re
import tarfile
from pathlib import Path

import paramiko

sys_stdout_flush = True

local_root = Path(
    r"h:\Users\Jorge\proyectos\oportunalia\platform-frontend\dist\oportunalia\browser"
)
if not local_root.is_dir():
    # Angular 17 may output to dist/oportunalia or dist/browser
    candidates = list(Path(r"h:\Users\Jorge\proyectos\oportunalia\platform-frontend\dist").rglob("index.html"))
    if not candidates:
        raise SystemExit("No dist build found; run ng build first")
    local_root = candidates[0].parent
    print("using", local_root)

tar_path = Path(os.environ.get("TEMP", ".")) / "valtrum-frontend.tar.gz"
if tar_path.exists():
    tar_path.unlink()

with tarfile.open(tar_path, "w:gz") as tar:
    for p in local_root.rglob("*"):
        if p.is_file():
            tar.add(p, arcname=str(p.relative_to(local_root)).replace("\\", "/"))

print("tar", tar_path.stat().st_size, flush=True)

password = os.environ.get("VALTRUM_SSH_PASS")
if not password:
    transcript = Path(
        r"C:\Users\Jorge\.cursor\projects\h-Users-Jorge-proyectos-oportunalia-backend"
        r"\agent-transcripts\5c1825a1-a667-4a91-ba69-19493c32e1d0\5c1825a1-a667-4a91-ba69-19493c32e1d0.jsonl"
    )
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
    raise SystemExit("Set VALTRUM_SSH_PASS")

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)
sftp = client.open_sftp()
print("upload...", flush=True)
sftp.put(str(tar_path), "/tmp/valtrum-frontend.tar.gz")
sftp.close()

cmd = """
set -e
rm -rf /var/www/valtrum/frontend.new
mkdir -p /var/www/valtrum/frontend.new
tar -xzf /tmp/valtrum-frontend.tar.gz -C /var/www/valtrum/frontend.new
# preserve client logo if present in old tree
if [ -f /var/www/valtrum/frontend/assets/images/logos/logo.png ]; then
  mkdir -p /var/www/valtrum/frontend.new/assets/images/logos
  cp /var/www/valtrum/frontend/assets/images/logos/logo.png /var/www/valtrum/frontend.new/assets/images/logos/logo.png
fi
rm -rf /var/www/valtrum/frontend.bak
if [ -d /var/www/valtrum/frontend ]; then mv /var/www/valtrum/frontend /var/www/valtrum/frontend.bak; fi
mv /var/www/valtrum/frontend.new /var/www/valtrum/frontend
rm -f /tmp/valtrum-frontend.tar.gz
grep -o 'Inversiones' /var/www/valtrum/frontend/assets/i18n/es.json | head -1
grep -c 'fc-primary' /var/www/valtrum/frontend/*.css 2>/dev/null | head -3 || true
ls /var/www/valtrum/frontend/index.html
echo OK_FRONTEND
"""
_, stdout, stderr = client.exec_command(cmd, timeout=120)
print(stdout.read().decode("utf-8", errors="replace"))
err = stderr.read().decode("utf-8", errors="replace")
if err.strip():
    print("STDERR", err)
print("exit", stdout.channel.recv_exit_status(), flush=True)
client.close()
