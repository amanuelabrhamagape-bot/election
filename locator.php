<?php
/**
 * Polling Station Locator - Interactive map
 */
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Polling Station Locator';
$loadMap = true;
$db = db();
$regions = $db->query('SELECT * FROM regions ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$stations = $db->query('
    SELECT ps.*, r.name as region_name
    FROM polling_stations ps
    LEFT JOIN regions r ON ps.region_id = r.id
    WHERE ps.is_active = 1
    ORDER BY r.name, ps.name
')->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-2">Polling Station Locator</h1>
    <p class="text-slate-600 dark:text-slate-400 mb-8">Find your nearest polling station on the interactive national election map.</p>

    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1 space-y-4">
            <div class="glass-card rounded-xl p-4">
                <label class="form-label">Filter by Region</label>
                <select id="region-filter" class="form-input">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="glass-card rounded-xl p-4">
                <label class="form-label">Search Station</label>
                <input type="search" id="station-search" class="form-input" placeholder="Station name...">
            </div>
            <div class="glass-card rounded-xl p-4 max-h-96 overflow-y-auto">
                <h2 class="font-semibold text-sm mb-3">Stations (<?= count($stations) ?>)</h2>
                <ul id="station-list" class="space-y-2 text-sm">
                    <?php foreach ($stations as $s): ?>
                    <li class="station-item p-2 rounded hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer"
                        data-region-id="<?= $s['region_id'] ?>"
                        data-station-name="<?= htmlspecialchars(strtolower($s['name'])) ?>"
                        data-lat="<?= $s['latitude'] ?>"
                        data-lng="<?= $s['longitude'] ?>">
                        <strong class="block"><?= htmlspecialchars($s['name']) ?></strong>
                        <span class="text-xs text-slate-500"><?= htmlspecialchars($s['region_name'] ?? '') ?></span>
                        <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($s['address'] ?? '') ?></p>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div id="map-legend-locator" class="map-legend"></div>
        </aside>

        <div class="lg:col-span-3">
            <div id="election-map-locator"
                 class="election-map-container glass-card"
                 style="height: 560px; min-height: 560px;"
                 data-election-map
                 data-map-mode="locator"
                 data-legend-id="map-legend-locator"
                 aria-label="Polling station locator map"></div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const filter = document.getElementById('region-filter');
    const search = document.getElementById('station-search');
    const items = document.querySelectorAll('.station-item');

    function filterList() {
        const region = filter.value;
        const q = search.value.toLowerCase();
        items.forEach(el => {
            const matchRegion = !region || el.dataset.regionId === region;
            const matchSearch = !q || el.dataset.stationName.includes(q);
            el.style.display = matchRegion && matchSearch ? '' : 'none';
        });
    }
    filter.addEventListener('change', filterList);
    search.addEventListener('input', filterList);

    const mapEl = document.getElementById('election-map-locator');
    let mapData = null;
    mapEl?.addEventListener('electionmap:ready', (e) => { mapData = e.detail; });

    items.forEach(el => {
        el.addEventListener('click', () => {
            const name = el.querySelector('strong').textContent.trim();
            const station = mapData?.polling_stations?.find(s => s.name === name);
            if (station && window.ElectionMap) {
                ElectionMap.flyToStation('election-map-locator', station);
            }
            el.classList.add('ring-2', 'ring-gov-accent');
            setTimeout(() => el.classList.remove('ring-2', 'ring-gov-accent'), 2000);
        });
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
