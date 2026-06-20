<?php
/**
 * Election map data API - regions, polling stations, regional vote stats
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!Security::checkRateLimit(Security::getClientIp(), 'api_map', 120)) {
    jsonResponse(['success' => false, 'error' => 'Rate limit exceeded'], 429);
}

$db = db();
$type = $_GET['type'] ?? 'all';

// Fallback coordinates when DB has 0,0 (spread across national territory)
$regionDefaults = [
    1 => ['lat' => 1.2864, 'lng' => 36.8172],  // National Capital
    2 => ['lat' => 4.0500, 'lng' => 38.5000],   // Northern
    3 => ['lat' => -2.5000, 'lng' => 36.5000],  // Southern
    4 => ['lat' => 0.5000, 'lng' => 40.2000],   // Eastern
    5 => ['lat' => 0.2000, 'lng' => 34.1000],   // Western
];

function normalizeCoords(int $id, ?float $lat, ?float $lng, array $defaults): array
{
    if (empty($lat) && empty($lng) && isset($defaults[$id])) {
        return [$defaults[$id]['lat'], $defaults[$id]['lng']];
    }
    if (abs($lat) < 0.01 && abs($lng) < 0.01 && isset($defaults[$id])) {
        return [$defaults[$id]['lat'], $defaults[$id]['lng']];
    }
    return [(float)$lat, (float)$lng];
}

// Regions with voter and vote statistics
$regions = [];
$regionRows = $db->query('
    SELECT r.*,
        (SELECT COUNT(*) FROM voters v WHERE v.region_id = r.id AND v.registration_status = "approved") as approved_voters,
        (SELECT COUNT(*) FROM voters v WHERE v.region_id = r.id AND v.has_voted = 1) as votes_cast,
        (SELECT COUNT(*) FROM voters v WHERE v.region_id = r.id) as total_registered
    FROM regions r
    ORDER BY r.name
')->fetch_all(MYSQLI_ASSOC);

foreach ($regionRows as $r) {
    [$lat, $lng] = normalizeCoords((int)$r['id'], (float)$r['latitude'], (float)$r['longitude'], $regionDefaults);
    $approved = (int)$r['approved_voters'];
    $cast = (int)$r['votes_cast'];
    $regions[] = [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'state' => $r['state_province'],
        'city' => $r['city'],
        'lat' => $lat,
        'lng' => $lng,
        'approved_voters' => $approved,
        'votes_cast' => $cast,
        'turnout_percent' => $approved > 0 ? round(($cast / $approved) * 100, 1) : 0,
        'total_registered' => (int)$r['total_registered'],
    ];
}

// Regional results - leading candidate per region
$regionalResults = [];
$resQuery = $db->query('
    SELECT r.id as region_id, r.name as region_name, c.id as candidate_id, c.full_name,
           p.name as party_name, p.color_hex, COUNT(v.id) as vote_count
    FROM regions r
    CROSS JOIN candidates c
    LEFT JOIN votes v ON v.region_id = r.id AND v.candidate_id = c.id
    LEFT JOIN political_parties p ON c.party_id = p.id
    WHERE c.is_active = 1
    GROUP BY r.id, c.id
    ORDER BY r.id, vote_count DESC
');

$byRegion = [];
while ($row = $resQuery->fetch_assoc()) {
    $rid = (int)$row['region_id'];
    if (!isset($byRegion[$rid])) {
        $byRegion[$rid] = $row;
    }
}
foreach ($byRegion as $rid => $lead) {
    $regionalResults[$rid] = [
        'candidate' => $lead['full_name'],
        'party' => $lead['party_name'],
        'color' => $lead['color_hex'] ?? '#2563eb',
        'votes' => (int)$lead['vote_count'],
    ];
}

foreach ($regions as &$reg) {
    $reg['leading'] = $regionalResults[$reg['id']] ?? null;
}
unset($reg);

// Polling stations
$pollingStations = [];
if ($type === 'all' || $type === 'polling') {
    $stations = $db->query('
        SELECT ps.*, r.name as region_name
        FROM polling_stations ps
        LEFT JOIN regions r ON ps.region_id = r.id
        WHERE ps.is_active = 1
    ')->fetch_all(MYSQLI_ASSOC);

    foreach ($stations as $ps) {
        $rid = (int)($ps['region_id'] ?? 1);
        [$lat, $lng] = normalizeCoords($rid, (float)$ps['latitude'], (float)$ps['longitude'], $regionDefaults);
        // Offset slightly from region center if too close
        if (abs($lat - ($regionDefaults[$rid]['lat'] ?? $lat)) < 0.001) {
            $lat += 0.08;
            $lng += 0.06;
        }
        $pollingStations[] = [
            'id' => (int)$ps['id'],
            'name' => $ps['name'],
            'address' => $ps['address'],
            'region_id' => $rid,
            'region_name' => $ps['region_name'],
            'lat' => $lat,
            'lng' => $lng,
            'capacity' => (int)$ps['capacity'],
        ];
    }
}

// Map center & bounds from regions
$lats = array_column($regions, 'lat');
$lngs = array_column($regions, 'lng');
$center = [
    'lat' => count($lats) ? array_sum($lats) / count($lats) : 1.2864,
    'lng' => count($lngs) ? array_sum($lngs) / count($lngs) : 36.8172,
];
$bounds = count($lats) ? [
    'south' => min($lats) - 1,
    'north' => max($lats) + 1,
    'west' => min($lngs) - 1,
    'east' => max($lngs) + 1,
] : null;

jsonResponse([
    'success' => true,
    'center' => $center,
    'bounds' => $bounds,
    'regions' => $regions,
    'polling_stations' => $pollingStations,
    'election' => [
        'name' => getElectionSettings()['election_name'] ?? 'National Election',
        'active' => isElectionActive(),
    ],
    'timestamp' => date('c'),
]);
