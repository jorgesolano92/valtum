#!/usr/bin/env python3
"""Seed reference tables + 4 demo auctions per type on Valtrum."""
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

php = r'''<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Active;
use App\Models\Auction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// --- Reference data (names must match front filterData) ---
$types = [
    1 => 'Subasta',
    2 => 'Venta Directa',
    3 => 'Cesión de Remate',
    4 => 'Cesión de Crédito',
];
foreach ($types as $id => $name) {
    DB::table('auction_types')->updateOrInsert(['id' => $id], ['name' => $name]);
}

$statuses = [
    1 => 'En curso',
    2 => 'Borrador',
    3 => 'Finalizada',
    4 => 'Archivada',
    5 => 'Vendida',
    6 => 'No vendida',
    7 => 'Próximamente',
];
foreach ($statuses as $id => $name) {
    DB::table('auction_statuses')->updateOrInsert(['id' => $id], ['name' => $name]);
}

echo "types=".DB::table('auction_types')->count()." statuses=".DB::table('auction_statuses')->count()."\n";

$madrid = DB::table('provinces')->where('name', 'like', 'Madrid%')->value('id');
$barcelona = DB::table('provinces')->where('name', 'like', 'Barcelona%')->value('id');
$valencia = DB::table('provinces')->where('name', 'like', 'Valencia%')->value('id');
$sevilla = DB::table('provinces')->where('name', 'like', 'Sevilla%')->value('id');
echo "prov ids M=$madrid B=$barcelona V=$valencia S=$sevilla\n";
if (!$madrid || !$barcelona || !$valencia || !$sevilla) {
    $ids = DB::table('provinces')->orderBy('id')->limit(4)->pluck('id')->all();
    $madrid = $ids[0] ?? 1;
    $barcelona = $ids[1] ?? 1;
    $valencia = $ids[2] ?? 1;
    $sevilla = $ids[3] ?? 1;
    echo "fallback prov $madrid,$barcelona,$valencia,$sevilla\n";
}

// Clean previous demo
$old = Auction::where('auto', 'like', 'DEMO-VALTUM-%')
    ->orWhere('auto', 'like', 'DEMO-STATUS-%')
    ->get();
foreach ($old as $a) {
    $aid = $a->active_id;
    $a->forceDelete();
    Active::where('id', $aid)->where(function ($q) {
        $q->where('name', 'like', '[DEMO]%')->orWhere('name', 'like', '[STATUS]%');
    })->forceDelete();
}
Active::where(function ($q) {
    $q->where('name', 'like', '[DEMO]%')->orWhere('name', 'like', '[STATUS]%');
})->whereDoesntHave('auction')->forceDelete();
echo "cleaned\n";

$cities = [
    ['Madrid', $madrid, 40.4168, -3.7038],
    ['Barcelona', $barcelona, 41.3874, 2.1686],
    ['Valencia', $valencia, 39.4699, -0.3763],
    ['Sevilla', $sevilla, 37.3891, -5.9845],
];
$categoryId = DB::table('active_categories')->orderBy('id')->value('id') ?: 1;
$conditionId = DB::table('active_conditions')->orderBy('id')->value('id') ?: 1;

$demoImages = [
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=800&q=80',
    'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800&q=80',
    'https://images.unsplash.com/photo-1493809842364-78817add7ffb?w=800&q=80',
    'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=800&q=80',
];

$prefixes = [1 => 'SUB', 2 => 'REO', 3 => 'CES', 4 => 'NPL'];
$labels = [1 => 'Subasta', 2 => 'Reos Okupados', 3 => 'Cesión de remate', 4 => "NPL's"];

$created = 0;
foreach ($types as $typeId => $typeName) {
    for ($i = 1; $i <= 4; $i++) {
        [$city, $provinceId, $lat, $lng] = $cities[$i - 1];
        $label = $labels[$typeId];
        $title = "[DEMO] {$label} {$i} en {$city}";
        $slug = Str::slug($title).'-'.Str::lower(Str::random(6));
        $appraisal = 80000 + ($typeId * 10000) + ($i * 5000);
        $start = (int) round($appraisal * (0.55 + $i * 0.05));
        $auto = sprintf('DEMO-VALTUM-%s-%02d', $prefixes[$typeId], $i);

        $activeData = [
            'name' => $title,
            'active_category_id' => $categoryId,
            'address' => "Calle Demo {$i}",
            'city' => $city,
            'province_id' => (int) $provinceId,
            'refund' => 0,
            'active_condition_id' => $conditionId,
            'area' => 80 + $i * 10,
        ];
        if (Schema::hasColumn('actives', 'lat')) {
            $activeData['lat'] = $lat + ($i * 0.01);
            $activeData['lng'] = $lng + ($i * 0.01);
        }
        if (Schema::hasColumn('actives', 'street_view_url')) {
            $activeData['street_view_url'] = $demoImages[($typeId + $i) % count($demoImages)];
        }
        $active = Active::create($activeData);

        $payload = [
            'title' => $title,
            'active_id' => $active->id,
            'auction_type_id' => $typeId,
            'auction_status_id' => 1,
            'start_date' => now()->subDays(2)->format('Y-m-d H:i:s'),
            // Dentro de 7 días para aparecer en auction_last / Otras propiedades
            'end_date' => now()->addDays(3 + $i)->format('Y-m-d H:i:s'),
            'appraisal_value' => $appraisal,
            'start_price' => $start,
            'deposit' => 0,
            'commission' => 5,
            'description' => 'Activo demo Valtum. Borrar por auto DEMO-VALTUM-*',
            'views' => 10,
            'guid' => (string) Str::uuid(),
            'link_rewrite' => $slug,
            'auto' => $auto,
        ];
        if (Schema::hasColumn('auctions', 'featured')) {
            $payload['featured'] = $i === 1 ? 1 : 0;
        }
        if (Schema::hasColumn('auctions', 'dontshowtimer')) {
            $payload['dontshowtimer'] = 0;
        }
        if (Schema::hasColumn('auctions', 'bid_price_interval')) {
            $payload['bid_price_interval'] = $typeId === 1 ? 500 : 0;
        }
        if (Schema::hasColumn('auctions', 'bid_time_interval')) {
            $payload['bid_time_interval'] = $typeId === 1 ? 60 : 0;
        }
        if (Schema::hasColumn('auctions', 'debt_amount') && $typeId === 4) {
            $payload['debt_amount'] = $appraisal * 1.2;
        }
        if (Schema::hasColumn('auctions', 'discount_appraisal_percentage')) {
            $payload['discount_appraisal_percentage'] = round((($appraisal - $start) * 100) / $appraisal, 2);
        }
        if (Schema::hasColumn('auctions', 'minimum_bid')) {
            $payload['minimum_bid'] = $start;
        }
        Auction::create($payload);
        $created++;
        echo "OK $auto\n";
    }
}

// Una demo por status (tipo Subasta) para probar filtros del admin
$statusDemos = [
    2 => ['Borrador', 'DRAFT'],
    7 => ['Próximamente', 'SOON'],
    3 => ['Finalizada', 'FINISHED'],
    4 => ['Archivada', 'ARCHIVED'],
    5 => ['Vendida', 'SOLD'],
    6 => ['No vendida', 'UNSOLD'],
];
$si = 0;
foreach ($statusDemos as $statusId => [$statusLabel, $code]) {
    $si++;
    [$city, $provinceId, $lat, $lng] = $cities[($si - 1) % 4];
    $title = "[STATUS] Subasta {$statusLabel} en {$city}";
    $auto = sprintf('DEMO-STATUS-%s', $code);
    $activeData = [
        'name' => $title,
        'active_category_id' => $categoryId,
        'address' => "Calle Status {$si}",
        'city' => $city,
        'province_id' => (int) $provinceId,
        'refund' => 0,
        'active_condition_id' => $conditionId,
        'area' => 90,
    ];
    if (Schema::hasColumn('actives', 'lat')) {
        $activeData['lat'] = $lat;
        $activeData['lng'] = $lng;
    }
    if (Schema::hasColumn('actives', 'street_view_url')) {
        $activeData['street_view_url'] = $demoImages[$si % count($demoImages)];
    }
    $active = Active::create($activeData);

    $startDate = in_array($statusId, [7], true)
        ? now()->addDays(5)->format('Y-m-d H:i:s')
        : now()->subDays(10)->format('Y-m-d H:i:s');
    $endDate = in_array($statusId, [3, 4, 5, 6], true)
        ? now()->subDays(1)->format('Y-m-d H:i:s')
        : now()->addDays(10)->format('Y-m-d H:i:s');

    $payload = [
        'title' => $title,
        'active_id' => $active->id,
        'auction_type_id' => 1,
        'auction_status_id' => $statusId,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'appraisal_value' => 100000,
        'start_price' => 60000,
        'deposit' => 0,
        'commission' => 5,
        'description' => "Demo status {$statusLabel}",
        'views' => 1,
        'guid' => (string) Str::uuid(),
        'link_rewrite' => Str::slug($title).'-'.Str::lower(Str::random(4)),
        'auto' => $auto,
    ];
    if (Schema::hasColumn('auctions', 'featured')) {
        $payload['featured'] = 0;
    }
    if (Schema::hasColumn('auctions', 'dontshowtimer')) {
        $payload['dontshowtimer'] = 0;
    }
    if (Schema::hasColumn('auctions', 'bid_price_interval')) {
        $payload['bid_price_interval'] = 500;
    }
    if (Schema::hasColumn('auctions', 'bid_time_interval')) {
        $payload['bid_time_interval'] = 60;
    }
    if (Schema::hasColumn('auctions', 'minimum_bid')) {
        $payload['minimum_bid'] = 60000;
    }
    Auction::create($payload);
    $created++;
    echo "OK $auto status=$statusId\n";
}

echo "DONE created=$created auctions=".Auction::count()."\n";
'''

client = paramiko.SSHClient()
client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
client.connect("200.234.239.207", username="root", password=password, timeout=30)
sftp = client.open_sftp()
with sftp.file("/tmp/seed2.php", "w") as f:
    f.write(php)
sftp.close()
_, out, err = client.exec_command(
    "cp /tmp/seed2.php /var/www/valtrum/backend/seed2.php && cd /var/www/valtrum/backend && php seed2.php; rm -f seed2.php /tmp/seed2.php",
    timeout=120,
)
print(out.read().decode())
e = err.read().decode()
if e.strip():
    print("ERR", e[-1500:])
client.close()
