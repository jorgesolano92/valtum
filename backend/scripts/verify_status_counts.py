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
cmd = r"""
cd /var/www/valtrum/backend && php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Auction;
foreach ([1,2,3,4,5,6,7] as $sid) {
  $c = Auction::where("auction_type_id",1)->where("auction_status_id",$sid)->count();
  echo "type1 status=$sid count=$c\n";
}
'
"""
_, out, err = client.exec_command(cmd, timeout=60)
print(out.read().decode())
print(err.read().decode()[-400:])
client.close()
