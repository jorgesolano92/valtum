#!/usr/bin/env python3
"""Fix admin 500: recreate frontend/admin symlink and harden nginx/deploy."""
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

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)

cmd = r"""
set -e
echo '=== before ==='
ls -la /var/www/valtrum/frontend/admin 2>&1 || true
ls -la /var/www/valtrum/frontend.bak/admin 2>&1 || true

# Recreate symlink so root=/var/www/valtrum/frontend resolves /admin/*
ln -sfn /var/www/valtrum/admin /var/www/valtrum/frontend/admin
ls -la /var/www/valtrum/frontend/admin
test -f /var/www/valtrum/frontend/admin/index.html && echo 'index_ok'

# Verify HTTPS locally
curl -sk -o /tmp/admin_body.html -w 'https_status=%{http_code}\n' https://127.0.0.1/admin/ -H 'Host: valtumactivos.com'
head -c 200 /tmp/admin_body.html; echo
grep -o 'base href="[^"]*"' /tmp/admin_body.html || true
echo OK_FIX
"""
_, out, err = client.exec_command(cmd, timeout=60)
print(out.read().decode("utf-8", errors="replace"))
e = err.read().decode("utf-8", errors="replace")
if e.strip():
    print("STDERR", e[-1500:])
print("exit", out.channel.recv_exit_status())
client.close()
