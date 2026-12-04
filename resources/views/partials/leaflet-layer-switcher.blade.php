<style>
    /* Redam saturasi citra satelit agar menyatu dengan tema earthy Trackivo */
    .map-mode-satellite .leaflet-tile-pane {
        filter: saturate(0.75) brightness(0.88) contrast(1.04);
    }

    /* Ring tepi krem gading & bayangan halus khusus mode Satelit (mempertahankan warna asli marker) */
    .map-mode-satellite .trackivo-map-marker .trackivo-marker-badge,
    .map-mode-satellite .custom-map-icon .trackivo-hub-badge {
        border-color: #F4F1EA !important;
        box-shadow: 0 0 0 2px rgba(244, 241, 234, 0.92), 0 4px 10px rgba(0, 0, 0, 0.55) !important;
    }
    .map-mode-satellite .trackivo-map-marker .trackivo-delay-high {
        border-color: #E05252 !important;
        box-shadow: 0 0 0 2px rgba(244, 241, 234, 0.92), 0 0 0 4.5px rgba(224, 82, 82, 0.75), 0 4px 10px rgba(0, 0, 0, 0.55) !important;
    }
    .map-mode-satellite .trackivo-map-marker .trackivo-delay-medium {
        border-color: #C9974C !important;
        box-shadow: 0 0 0 2px rgba(244, 241, 234, 0.92), 0 0 0 4.5px rgba(201, 151, 76, 0.72), 0 4px 10px rgba(0, 0, 0, 0.55) !important;
    }
    .map-mode-satellite .trackivo-map-marker .trackivo-delay-high .trackivo-delay-dot {
        background-color: #E05252 !important;
    }
    .map-mode-satellite .custom-map-icon .trackivo-hub-exception {
        background-color: #E05252 !important;
        border-color: #F4F1EA !important;
        box-shadow: 0 0 0 2px rgba(244, 241, 234, 0.92), 0 4px 10px rgba(0, 0, 0, 0.55) !important;
    }
</style>
<script>
window.TrackivoLeaflet = window.TrackivoLeaflet || {};

/**
 * Terapkan tema kontras tinggi khusus mode Satelit pada polyline dan circleMarker,
 * serta kembalikan style asli saat mode OpenStreetMap aktif.
 */
window.TrackivoLeaflet.applyMapTheme = function (map, mode) {
    if (!map || typeof L === 'undefined') {
        return;
    }

    const activeMode = mode || map._trackivoMapMode || 'osm';
    const isSatellite = activeMode === 'satellite';

    map.getContainer().classList.toggle('map-mode-satellite', isSatellite);

    const circleFillByRole = {
        origin: '#1E352B',
        checkpoint: '#C9974C',
        destination: '#5E7A69'
    };

    function styleVectorLayer(layer) {
        if (!layer) {
            return;
        }

        if (layer instanceof L.CircleMarker) {
            if (!layer._osmStyle) {
                layer._osmStyle = {
                    color: layer.options.color,
                    weight: layer.options.weight,
                    fillColor: layer.options.fillColor,
                    fillOpacity: layer.options.fillOpacity,
                    opacity: layer.options.opacity
                };
            }

            if (isSatellite) {
                const role = layer._trackivoPointRole || 'destination';
                layer.setStyle({
                    color: '#F4F1EA',
                    weight: 2,
                    fillColor: circleFillByRole[role] || '#5E7A69',
                    fillOpacity: 1
                });
            } else {
                layer.setStyle(layer._osmStyle);
            }
            return;
        }

        if (layer instanceof L.Polyline && !(layer instanceof L.Polygon)) {
            if (!layer._osmStyle) {
                layer._osmStyle = {
                    color: layer.options.color,
                    weight: layer.options.weight,
                    opacity: layer.options.opacity,
                    dashArray: layer.options.dashArray || null
                };
            }

            if (isSatellite) {
                if (layer._osmStyle.dashArray) {
                    layer.setStyle({
                        color: '#F4F1EA',
                        opacity: 0.82,
                        weight: 2,
                        dashArray: layer._osmStyle.dashArray
                    });
                } else {
                    layer.setStyle({
                        color: '#C5D8CB',
                        opacity: 0.95,
                        weight: 2.5
                    });
                }
            } else {
                layer.setStyle(layer._osmStyle);
            }
        }
    }

    function walkLayer(layer) {
        if (layer._trackivoIsBaseLayer) {
            return;
        }
        if (typeof layer.eachLayer === 'function') {
            layer.eachLayer(walkLayer);
            return;
        }
        styleVectorLayer(layer);
    }

    map.eachLayer(walkLayer);
};

/**
 * Inisialisasi 2 pilihan tile layer (OpenStreetMap sebagai default, Satelit)
 * beserta custom pill layer switcher di pojok kanan atas peta Leaflet.
 */
window.TrackivoLeaflet.initBaseLayers = function (map) {
    if (!map || typeof L === 'undefined') {
        return null;
    }

    const baseLayers = {
        osm: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }),
        satelit: L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 18,
                attribution: 'Tiles &copy; Esri'
            }),
            L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 18,
                pane: 'overlayPane'
            })
        ])
    };

    baseLayers.osm._trackivoIsBaseLayer = true;
    baseLayers.satelit._trackivoIsBaseLayer = true;

    const options = [
        { key: 'osm', label: 'OpenStreetMap' },
        { key: 'satelit', label: 'Satelit' }
    ];

    let currentKey = 'osm';
    let currentLayer = baseLayers[currentKey];
    currentLayer.addTo(map);
    map._trackivoMapMode = 'osm';
    window.TrackivoLeaflet.applyMapTheme(map, 'osm');

    const LayerSwitcherControl = L.Control.extend({
        options: {
            position: 'topright'
        },
        onAdd: function () {
            const container = L.DomUtil.create('div', 'trackivo-layer-switcher');
            container.className = 'bg-white/95 backdrop-blur-sm border border-stone-200/80 rounded-full p-1 shadow-sm flex items-center gap-1';
            container.setAttribute('role', 'group');
            container.setAttribute('aria-label', 'Pilihan Layer Peta');

            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.disableScrollPropagation(container);

            const buttons = {};
            const activeClasses = ['bg-[#16261E]', 'text-white', 'shadow-xs'];
            const inactiveClasses = ['text-stone-600', 'hover:text-stone-900', 'hover:bg-stone-100/80'];

            function updateButtons(selectedKey) {
                Object.keys(buttons).forEach(function (k) {
                    const btn = buttons[k];
                    const isActive = k === selectedKey;
                    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    if (isActive) {
                        btn.classList.remove.apply(btn.classList, inactiveClasses);
                        btn.classList.add.apply(btn.classList, activeClasses);
                    } else {
                        btn.classList.remove.apply(btn.classList, activeClasses);
                        btn.classList.add.apply(btn.classList, inactiveClasses);
                    }
                });
            }

            options.forEach(function (opt) {
                const btn = L.DomUtil.create('button', '', container);
                btn.type = 'button';
                btn.textContent = opt.label;
                btn.className = 'text-[11px] sm:text-xs font-medium px-2 sm:px-2.5 py-1 rounded-full transition-all cursor-pointer whitespace-nowrap';
                buttons[opt.key] = btn;

                L.DomEvent.on(btn, 'click', function (e) {
                    L.DomEvent.stopPropagation(e);
                    L.DomEvent.preventDefault(e);

                    if (opt.key === currentKey) {
                        return;
                    }

                    if (currentLayer && map.hasLayer(currentLayer)) {
                        map.removeLayer(currentLayer);
                    }

                    currentKey = opt.key;
                    currentLayer = baseLayers[currentKey];
                    map.addLayer(currentLayer);
                    updateButtons(currentKey);

                    const mode = currentKey === 'satelit' ? 'satellite' : 'osm';
                    map._trackivoMapMode = mode;
                    window.TrackivoLeaflet.applyMapTheme(map, mode);
                });
            });

            updateButtons(currentKey);
            return container;
        }
    });

    new LayerSwitcherControl().addTo(map);
    return baseLayers;
};
</script>
