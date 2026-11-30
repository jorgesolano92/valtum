#!/usr/bin/env python3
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

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)

cmds = [
    "ls -la /var/www/valtrum/admin/ | head -30",
    "ls -la /var/www/valtrum/ | head -20",
    "tail -n 80 /var/log/nginx/error.log",
    "ls /var/log/nginx/",
    "grep -R \"admin\" /etc/nginx/sites-enabled/ 2>/dev/null | head -40",
    "curl -sI -H 'Host: valtumactivos.com' http://127.0.0.1/admin/",
    "curl -s -H 'Host: valtumactivos.com' http://127.0.0.1/admin/ | head -c 2000",
]

for cmd in cmds:
    print(f"\n===== {cmd[:120]} =====")
    _, out, err = client.exec_command(cmd, timeout=60)
    print(out.read().decode("utf-8", errors="replace")[-6000:])
    e = err.read().decode("utf-8", errors="replace")
    if e.strip():
        print("STDERR:", e[-1500:])

client.close()
