/**
 * Interactive election maps (Leaflet + OpenStreetMap)
 */
const ElectionMap = (function () {
    const instances = {};

    function getAppUrl() {
        return document.body.dataset.appUrl || '';
    }

    async function fetchMapData() {
        const res = await fetch(`${getAppUrl()}/api/map-data.php`);
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Failed to load map data');
        return data;
    }

    function createIcon(color, label) {
        return L.divIcon({
            className: 'election-marker',
            html: `<div class="election-marker-pin" style="background:${color}"><span>${label}</span></div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 36],
            popupAnchor: [0, -36],
        });
    }

    function regionPopup(region, mode) {
        const lead = region.leading;
        let leadHtml = '<p class="text-slate-500 text-sm">No votes yet in this region</p>';
        if (lead && lead.votes > 0) {
            leadHtml = `<p class="font-semibold" style="color:${lead.color}">${lead.candidate}</p>
                <p class="text-xs text-slate-500">${lead.party} · ${lead.votes.toLocaleString()} votes</p>`;
        }
        return `
            <div class="election-popup min-w-[200px]">
                <h3 class="font-bold text-base mb-1">${region.name}</h3>
                <p class="text-xs text-slate-500 mb-2">${region.state || ''} ${region.city ? '· ' + region.city : ''}</p>
                <div class="grid grid-cols-2 gap-2 text-sm mb-2">
                    <div><span class="text-slate-500">Registered</span><br><strong>${region.total_registered.toLocaleString()}</strong></div>
                    <div><span class="text-slate-500">Votes Cast</span><br><strong>${region.votes_cast.toLocaleString()}</strong></div>
                </div>
                <p class="text-sm">Turnout: <strong>${region.turnout_percent}%</strong></p>
                ${mode === 'results' ? `<hr class="my-2"><p class="text-xs font-medium uppercase text-slate-400">Leading</p>${leadHtml}` : ''}
            </div>`;
    }

    function stationPopup(station) {
        return `
            <div class="election-popup">
                <h3 class="font-bold">${station.name}</h3>
                <p class="text-sm text-slate-600">${station.region_name}</p>
                <p class="text-xs mt-1">${station.address || ''}</p>
                <p class="text-xs mt-2">Capacity: ${station.capacity.toLocaleString()} voters</p>
            </div>`;
    }

    function init(containerId, options = {}) {
        const el = document.getElementById(containerId);
        if (!el || typeof L === 'undefined') return null;

        const mode = options.mode || 'overview'; // overview | results | locator
        const showPolling = options.showPolling !== false;
        const showRegions = options.showRegions !== false;

        const map = L.map(containerId, {
            scrollWheelZoom: true,
            zoomControl: true,
        });

        // Dark-mode friendly tiles
        const isDark = document.documentElement.classList.contains('dark');
        const tileUrl = isDark
            ? 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'
            : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        const attribution = isDark
            ? '&copy; OpenStreetMap &copy; CARTO'
            : '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

        L.tileLayer(tileUrl, { attribution, maxZoom: 18 }).addTo(map);

        const regionLayer = L.layerGroup().addTo(map);
        const pollingLayer = L.layerGroup();
        if (showPolling) pollingLayer.addTo(map);

        instances[containerId] = { map, regionLayer, pollingLayer, markers: [] };

        fetchMapData().then((data) => {
            const bounds = [];

            if (showRegions) {
                data.regions.forEach((region) => {
                    const color = (mode === 'results' && region.leading)
                        ? region.leading.color
                        : '#2563eb';
                    const radius = Math.max(25000, Math.min(120000, 30000 + region.votes_cast * 8000));

                    const circle = L.circle([region.lat, region.lng], {
                        color,
                        fillColor: color,
                        fillOpacity: mode === 'results' ? 0.45 : 0.25,
                        weight: 2,
                        radius,
                    }).addTo(regionLayer);

                    const marker = L.marker([region.lat, region.lng], {
                        icon: createIcon(color, region.name.charAt(0)),
                    }).addTo(regionLayer);

                    const popup = regionPopup(region, mode);
                    circle.bindPopup(popup);
                    marker.bindPopup(popup);
                    bounds.push([region.lat, region.lng]);
                });
            }

            if (showPolling && data.polling_stations.length) {
                data.polling_stations.forEach((station) => {
                    const icon = L.divIcon({
                        className: 'polling-marker',
                        html: '<div class="polling-marker-pin">🗳️</div>',
                        iconSize: [28, 28],
                        iconAnchor: [14, 28],
                    });
                    const m = L.marker([station.lat, station.lng], { icon })
                        .addTo(pollingLayer)
                        .bindPopup(stationPopup(station));
                    m.stationData = station;
                    instances[containerId].markers.push(m);
                    bounds.push([station.lat, station.lng]);
                });
            }

            if (bounds.length) {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: options.maxZoom || 6 });
            } else if (data.center) {
                map.setView([data.center.lat, data.center.lng], options.zoom || 5);
            }

            // Legend
            if (options.legendId) {
                const legendEl = document.getElementById(options.legendId);
                if (legendEl) {
                    legendEl.innerHTML = buildLegend(data, mode);
                }
            }

            // Region list click handlers (scoped to same page as map)
            el.closest('section, body')?.querySelectorAll('[data-map-region-id]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = parseInt(btn.dataset.mapRegionId, 10);
                    const region = data.regions.find((r) => r.id === id);
                    if (region) {
                        map.flyTo([region.lat, region.lng], 8, { duration: 1 });
                        regionLayer.eachLayer((layer) => {
                            const latlng = layer.getLatLng?.();
                            if (latlng && Math.abs(latlng.lat - region.lat) < 0.01) {
                                setTimeout(() => layer.openPopup?.(), 600);
                            }
                        });
                    }
                });
            });

            el.dispatchEvent(new CustomEvent('electionmap:ready', { detail: data }));
        }).catch((err) => {
            el.innerHTML = `<div class="flex items-center justify-center h-full text-red-600 p-4 text-sm">Map could not load: ${err.message}</div>`;
        });

        return instances[containerId];
    }

    function buildLegend(data, mode) {
        let html = '<p class="font-semibold text-sm mb-2">Map Legend</p><ul class="text-xs space-y-1">';
        html += '<li><span class="inline-block w-3 h-3 rounded-full bg-blue-600 mr-1"></span> Election regions</li>';
        html += '<li><span class="mr-1">🗳️</span> Polling stations</li>';
        if (mode === 'results') {
            html += '<li class="mt-2 font-medium">Regional leaders:</li>';
            data.regions.forEach((r) => {
                if (r.leading && r.leading.votes > 0) {
                    html += `<li><span class="inline-block w-3 h-3 rounded mr-1" style="background:${r.leading.color}"></span>${r.name}: ${r.leading.candidate}</li>`;
                }
            });
        }
        html += '</ul>';
        return html;
    }

    function flyToStation(containerId, station) {
        const inst = instances[containerId];
        if (!inst || !station) return;
        inst.map.flyTo([station.lat, station.lng], 10, { duration: 1.2 });
        const marker = inst.markers.find((m) => m.stationData && m.stationData.id === station.id);
        if (marker) setTimeout(() => marker.openPopup(), 800);
    }

    function flyToRegion(containerId, regionId) {
        fetchMapData().then((data) => {
            const region = data.regions.find((r) => r.id === regionId);
            const inst = instances[containerId];
            if (region && inst) {
                inst.map.flyTo([region.lat, region.lng], 8, { duration: 1 });
            }
        });
    }

    function refresh(containerId) {
        const inst = instances[containerId];
        if (!inst) return;
        inst.regionLayer.clearLayers();
        inst.pollingLayer.clearLayers();
        init(containerId);
    }

    document.addEventListener('focus-station', (e) => {
        const active = document.querySelector('[data-election-map]:focus-within, [data-election-map]');
        const mapId = document.getElementById('election-map-locator')?.id || 'election-map-home';
        flyToStation(mapId, e.detail);
    });

    return { init, refresh, fetchMapData, flyToStation, flyToRegion };
})();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-election-map]').forEach((el) => {
        ElectionMap.init(el.id, {
            mode: el.dataset.mapMode || 'overview',
            showPolling: el.dataset.showPolling !== 'false',
            legendId: el.dataset.legendId || null,
            maxZoom: parseInt(el.dataset.maxZoom || '6', 10),
        });
    });
});

window.ElectionMap = ElectionMap;
