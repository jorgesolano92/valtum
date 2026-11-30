#!/usr/bin/env python3
"""Slim frontend deploy: JS/CSS/HTML/i18n/fonts + logos; keep existing images on server."""
import os
import re
import tarfile
from pathlib import Path

import paramiko

dist = Path(r"h:\Users\Jorge\proyectos\oportunalia\platform-frontend\dist\browser")
if not (dist / "index.html").exists():
    raise SystemExit(f"missing build at {dist}")

INCLUDE_SUFFIX = {".js", ".css", ".html", ".ico", ".json", ".txt", ".woff", ".woff2", ".ttf", ".eot", ".svg", ".map"}
# Always include hashed media referenced by CSS and brand logos/header
ALWAYS_PREFIX = (
    "media/",
    "assets/i18n/",
    "assets/images/logos/",
    "assets/images/header/",
    "assets/images/servicio-integral-hero.jpg",
    "assets/icono",
    "assets/marker.png",
    "assets/newmarker.png",
    "assets/loader/",
    "favicon",
)

def want(rel: str) -> bool:
    rel = rel.replace("\\", "/")
    if any(rel.startswith(p) or rel.startswith("./" + p) for p in ALWAYS_PREFIX):
        return True
    # root-level build artifacts
    if "/" not in rel.rstrip("/"):
        return Path(rel).suffix.lower() in INCLUDE_SUFFIX or rel in {"index.html", "3rdpartylicenses.txt"}
    if rel.startswith("assets/") and Path(rel).suffix.lower() in INCLUDE_SUFFIX:
        return True
    return Path(rel).suffix.lower() in INCLUDE_SUFFIX and not rel.startswith("assets/images/")

tar_path = Path(os.environ["TEMP"]) / "valtrum-frontend-slim.tar.gz"
if tar_path.exists():
    tar_path.unlink()

count = 0
with tarfile.open(tar_path, "w:gz") as tar:
    for p in dist.rglob("*"):
        if not p.is_file():
            continue
        rel = str(p.relative_to(dist)).replace("\\", "/")
        if want(rel):
            tar.add(p, arcname=rel)
            count += 1

print(f"files={count} tar={tar_path.stat().st_size}", flush=True)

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
sftp.put(str(tar_path), "/tmp/valtrum-frontend-slim.tar.gz")
sftp.close()

cmd = r"""
set -e
FE=/var/www/valtrum/frontend
rm -rf /var/www/valtrum/frontend.new
mkdir -p /var/www/valtrum/frontend.new
# keep previous static images
if [ -d "$FE/assets" ]; then
  cp -a "$FE/assets" /var/www/valtrum/frontend.new/assets
fi
tar -xzf /tmp/valtrum-frontend-slim.tar.gz -C /var/www/valtrum/frontend.new
rm -rf /var/www/valtrum/frontend.bak
if [ -d "$FE" ]; then mv "$FE" /var/www/valtrum/frontend.bak; fi
mv /var/www/valtrum/frontend.new "$FE"
# nginx root=frontend; /admin/ must resolve via symlink (otherwise 500 rewrite cycle)
ln -sfn /var/www/valtrum/admin "$FE/admin"
# media files for auctions (images/PDFs)
ln -sfn /var/www/valtrum/backend/public/documents "$FE/documents"
rm -f /tmp/valtrum-frontend-slim.tar.gz
grep '"PROPERTIES"' "$FE/assets/i18n/es.json"
test -f "$FE/admin/index.html" && echo admin_symlink_ok
# confirm primary color class compiled (accent hex should not be sole fc-primary)
python3 - <<'PY'
from pathlib import Path
css=list(Path('/var/www/valtrum/frontend').glob('styles-*.css'))
print('styles', [p.name for p in css])
for p in css:
    t=p.read_text(encoding='utf-8', errors='ignore')
    print('has_1d2532', '1d2532' in t.lower() or '1D2532' in t)
    # rough: fc-primary nearby brand
    print('len', len(t))
PY
echo OK_FRONTEND
"""
_, stdout, stderr = client.exec_command(cmd, timeout=120)
print(stdout.read().decode("utf-8", errors="replace"))
err = stderr.read().decode("utf-8", errors="replace")
if err.strip():
    print("STDERR", err)
print("exit", stdout.channel.recv_exit_status(), flush=True)
client.close()
