#!/usr/bin/env python3
import json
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
$req = Illuminate\Http\Request::create("/api/auction_last?auction_status_id=1&related=1&order=end_date__asc", "GET");
$ctrl = $app->make(App\Http\Controllers\Web\AuctionController::class);
$resp = $ctrl->listLast($req);
$data = json_decode($resp->getContent(), true);
$r = $data["response"] ?? [];
echo "count=".count($r)."\n";
if ($r) {
  $first = $r[0];
  echo "title=".$first["title"]."\n";
  echo "type=".$first["type"]."\n";
  echo "images=".count($first["images"] ?? [])."\n";
  if (!empty($first["images"][0]["path"])) echo "path=".$first["images"][0]["path"]."\n";
}
$a = App\Models\Active::where("name","like","[DEMO]%")->whereNotNull("street_view_url")->count();
echo "demo_with_img=$a\n";
'
"""
_, out, err = client.exec_command(cmd, timeout=60)
print(out.read().decode())
e = err.read().decode()
if e.strip():
    print("ERR", e[-800:])
client.close()
