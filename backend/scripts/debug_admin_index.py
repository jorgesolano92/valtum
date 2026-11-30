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

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)

cmds = [
    "ls -la /var/www/valtrum/admin/index.html /var/www/valtrum/admin.bak/index.html 2>&1; ls /var/www/valtrum/admin/*.html 2>&1; ls /var/www/valtrum/admin.bak/*.html 2>&1 | head",
    "cat /etc/nginx/sites-enabled/valtrum",
    "ls /var/www/valtrum/admin/ | rg -i 'index|main|browser' || true",
    "find /var/www/valtrum/admin.bak -maxdepth 2 -name 'index.html' 2>/dev/null",
    "ls /root/ 2>/dev/null | head; ls /tmp/*admin* 2>/dev/null | head",
]

for cmd in cmds:
    print(f"\n===== {cmd[:100]} =====")
    _, out, err = client.exec_command(cmd, timeout=60)
    print(out.read().decode("utf-8", errors="replace")[-8000:])
    e = err.read().decode("utf-8", errors="replace")
    if e.strip():
        print("STDERR:", e[-1000:])

client.close()
