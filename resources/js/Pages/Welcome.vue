

<script setup>
import { onMounted, ref, shallowRef, computed, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import 'leaflet/dist/leaflet.css';

// ── Props ─────────────────────────────────────────────────
const props = defineProps({
    canLogin:     { type: Boolean },
    canRegister:  { type: Boolean },
    governorates: { type: Array, default: () => [] },
});

// ── Reactive State ────────────────────────────────────────
const mapContainer = ref(null);
const map          = shallowRef(null);
const selectedPlot = ref(null);
const filterGovId  = ref(null);
const filterRegId  = ref(null);
const filterPanel  = ref(false);
// Initial Cinematic Portal View - Check session to only show ONCE per visit!
const showPortal   = ref(typeof window !== 'undefined' ? !sessionStorage.getItem('dunum_portal_shown') : true);
const dismissPortal = () => {
    showPortal.value = false;
    sessionStorage.setItem('dunum_portal_shown', 'true');
};
const isBooking    = ref(false);
const plotsList    = ref([]); 

// Booking Form Overlay
const showBookingModal = ref(false);
const bookForm = ref({ customer_name: '', customer_phone: '', notes: '' });

// User Immersive Reservation Drawer State
const userDrawer = ref(false);
const userReservations = ref([]);
const loadingReservations = ref(false);

const openUserDrawer = async () => {
    userDrawer.value = true;
    loadingReservations.value = true;
    try {
        const res = await window.axios.get('/api/my-reservations');
        userReservations.value = res.data;
    } catch (e) {
        console.error('Failed to load profile reservations', e);
    } finally {
        loadingReservations.value = false;
    }
};

const flyToReservation = (res) => {
    if (!res.plot || !res.plot.geometry || !map.value || !_L) return;
    
    userDrawer.value = false; // Hide drawer so user can enjoy the cinema fly view!
    const L = _L;

    // Generate bound coordinates & initiate dynamic Map Fly-To!
    const tempLayer = L.geoJSON(res.plot.geometry);
    const bounds = tempLayer.getBounds();
    
    map.value.flyToBounds(bounds, { 
        padding: [120, 120], 
        maxZoom: 19, 
        duration: 1.8, 
        easeLinearity: 0.2 
    });

    // Auto-Select plot metadata to trigger bottom HUD details sheet!
    selectedPlot.value = {
        id: res.plot.id,
        plot_number: res.plot.plot_number,
        price: res.plot.price,
        declared_area: res.plot.declared_area,
        status: res.status === 'pending' || res.status === 'active' ? 'reserved' : 'available',
        governorate_name: res.plot.gov_name,
        region_name: res.plot.reg_name
    };

    // Project temporal golden cinematic highlight polygon!
    const flashLayer = L.geoJSON(res.plot.geometry, {
        style: { 
            color: '#f59e0b', 
            weight: 5, 
            opacity: 1, 
            fillColor: '#f59e0b', 
            fillOpacity: 0.35, 
            className: 'animate-pulse' 
        }
    }).addTo(map.value);

    // Gracefully clean up overlay ring
    setTimeout(() => map.value.removeLayer(flashLayer), 4000);
};

// Toast Alerts
const showToast = ref(false);
const toastConfig = ref({ message: '', type: 'success' });
const triggerToast = (msg, type = 'success') => {
    toastConfig.value = { message: msg, type };
    showToast.value = true;
    setTimeout(() => showToast.value = false, 4000);
};

// ── DARK MODE THEME ──
const isDark = ref(localStorage.getItem('theme') !== 'light');
const applyTheme = () => {
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    }
    syncMapStyleWithTheme();
};

const syncMapStyleWithTheme = () => {
    if (!map.value || !baseLayers.satellite || !baseLayers.dark) return;
    
    if (isDark.value) {
        if (map.value.hasLayer(baseLayers.satellite)) {
            map.value.removeLayer(baseLayers.satellite);
        }
        if (!map.value.hasLayer(baseLayers.dark)) {
            baseLayers.dark.addTo(map.value);
        }
        mapStyle.value = 'dark';
    } else {
        if (map.value.hasLayer(baseLayers.dark)) {
            map.value.removeLayer(baseLayers.dark);
        }
        if (!map.value.hasLayer(baseLayers.satellite)) {
            baseLayers.satellite.addTo(map.value);
        }
        mapStyle.value = 'satellite';
    }
};

watch(isDark, applyTheme);
onMounted(applyTheme);
const toggleTheme = () => { isDark.value = !isDark.value; };

// ── Computed ──────────────────────────────────────────────
const availableRegions = computed(() => {
    if (!filterGovId.value) return [];
    const gov = props.governorates.find(g => g.id === Number(filterGovId.value));
    return gov ? gov.regions : [];
});
watch(filterGovId, () => { filterRegId.value = null; });

// Auto-load plots whenever a valid location context is selected
watch([filterGovId, filterRegId], ([g, r]) => {
    if (g) {
        // If at least a governorate is picked, populate listing instantly!
        loadPlots(true); 
    }
});

const selectedGovName = computed(() =>
    props.governorates.find(g => g.id === Number(filterGovId.value))?.name ?? null
);
const selectedRegName = computed(() =>
    availableRegions.value.find(r => r.id === Number(filterRegId.value))?.name ?? null
);

// ── Plots List Filtering & Drawer State ─────────────
const shelfSearchQuery = ref('');
const shelfSortBy      = ref('number'); // number, price_asc, price_desc, area_desc
const isShelfExpanded  = ref(true);

const filteredPlots = computed(() => {
    let list = [...plotsList.value];
    
    // Search by plot number
    if (shelfSearchQuery.value.trim()) {
        const q = shelfSearchQuery.value.trim().toLowerCase();
        list = list.filter(p => p.plot_number?.toString().toLowerCase().includes(q));
    }
    
    // Advanced dynamic sorting
    list.sort((a, b) => {
        if (shelfSortBy.value === 'price_asc')  return (parseFloat(a.price) || 0) - (parseFloat(b.price) || 0);
        if (shelfSortBy.value === 'price_desc') return (parseFloat(b.price) || 0) - (parseFloat(a.price) || 0);
        if (shelfSortBy.value === 'area_desc')  return (parseFloat(b.declared_area) || 0) - (parseFloat(a.declared_area) || 0);
        
        // Default: numeric plot number natural sorting
        return a.plot_number?.toString().localeCompare(b.plot_number?.toString(), undefined, { numeric: true, sensitivity: 'base' });
    });
    
    return list;
});

// ── Floating Real-time HUD Analytics ────────────────
const activeStats = computed(() => {
    if (!plotsList.value || plotsList.value.length === 0) return null;
    
    const total = plotsList.value.length;
    const available = plotsList.value.filter(p => p.status === 'available').length;
    const soldOrRes = plotsList.value.filter(p => p.status === 'sold' || p.status === 'reserved').length;
    
    // Compute Average Price / Sqm
    let pricePerSqSum = 0;
    let validEntries   = 0;
    plotsList.value.forEach(p => {
        const price = parseFloat(p.price);
        if (price > 0) {
            pricePerSqSum += price;
            validEntries++;
        }
    });
    
    const avgPricePerSq = validEntries > 0 ? Math.round(pricePerSqSum / validEntries) : 0;
    const demandRate    = Math.round((soldOrRes / total) * 100);
    
    return {
        available,
        avgPrice: avgPricePerSq,
        demand: demandRate
    };
});

// ── Helpers ───────────────────────────────────────────────
const normalizeArabic = (str) => {
    if (!str) return '';
    return str.toString()
        .replace(/[إأآ]/g, 'ا')
        .replace(/[ة]/g, 'ه')
        .replace(/[ى]/g, 'ي')
        .replace(/\s+/g, '')
        .trim();
};

const statusColors = {
    available: { color: '#22c55e', fill: '#22c55e' },
    reserved:  { color: '#eab308', fill: '#eab308' },
    sold:      { color: '#ef4444', fill: '#ef4444' },
    draft:     { color: '#64748b', fill: '#94a3b8' },
};

import { usePage } from '@inertiajs/vue3';
const page = usePage();

const formatCurrency = (v) => {
    if (v === undefined || v === null || v === '' || isNaN(parseFloat(v))) return 'غير محدد';
    const currency = page.props.settings?.default_currency || 'SYP';
    
    if (currency === 'USD') {
        return new Intl.NumberFormat('en-US', {
            style: 'currency', currency: 'USD', maximumFractionDigits: 0
        }).format(v);
    } else if (currency === 'SYP') {
        return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(v) + ' ل.س';
    }
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(v) + ' ' + currency;
};

// ── Map layer references ──────────────────────────────────
let _L                  = null;
let plotGroup           = null;
let mainLayerRef        = null; // track currently active plot geojson layer
let renderedPlotLayers  = {};   // map { plotId: LeafletLayer }
let govGroup            = null;
let activeGovLayer      = null;
let regionGroup         = null;
let activeRegLayer      = null;
let _adm2Data           = null;
let baseLayers          = {}; // store { satellite, dark }
const mapStyle          = ref('satellite'); // default to satellite as requested

// ── Build API URL ─────────────────────────────────────────
const buildUrl = () => {
    const p = new URLSearchParams();
    if (filterGovId.value) p.set('governorate_id', filterGovId.value);
    if (filterRegId.value)  p.set('region_id',      filterRegId.value);
    return '/plots?' + p.toString();
};

// ── Load & Render Plots ───────────────────────────────────
const loadPlots = async (fitBounds = true) => {
    if (!_L || !map.value) return;
    const L = _L;
    renderedPlotLayers = {}; 

    // Clear old plot layers & empty state list
    if (!plotGroup) {
        plotGroup = L.layerGroup().addTo(map.value);
    } else {
        plotGroup.clearLayers();
    }
    plotsList.value = []; // Clear logic-side list instantly

    // IF NO GOVERNORATE FILTER: Stop here. Force initial clear map!
    if (!filterGovId.value) {
        return;
    }

    let data;
    try {
        const res = await fetch(buildUrl());
        data = await res.json();
    } catch (e) {
        console.error('Failed to fetch plots:', e);
        return;
    }

    if (!data.features?.length) {
        plotsList.value = [];
        console.warn('No plots found for current filter.');
        return;
    }

    plotsList.value = data.features.map(f => ({ ...f.properties }));

    // Shadow
    L.geoJSON(data, {
        style: () => ({ color: 'transparent', fillColor: '#000', fillOpacity: 0.35, weight: 0, className: 'plot-shadow' }),
    }).addTo(plotGroup);

    // Glow ring
    L.geoJSON(data, {
        style: f => {
            const s = statusColors[f.properties.status] || statusColors.draft;
            return { color: s.color, weight: 12, opacity: 0.12, fill: false, className: 'plot-glow-ring' };
        },
    }).addTo(plotGroup);

    // Main face (interactive)
    const mainLayer = L.geoJSON(data, {
        style: f => {
            const s = statusColors[f.properties.status] || statusColors.draft;
            return { color: s.color, weight: 2.5, opacity: 1, fillColor: s.fill, fillOpacity: 0.5, className: 'plot-face' };
        },
        onEachFeature: (feature, layer) => {
            renderedPlotLayers[feature.properties.id] = layer;
            const center = layer.getBounds().getCenter();
            const s = statusColors[feature.properties.status] || statusColors.draft;

            L.marker(center, {
                icon: L.divIcon({
                    className: '',
                    html: `<div class="plot-label" style="color:${s.color};">${feature.properties.plot_number}</div>`,
                    iconAnchor: [18, 10],
                }),
                interactive: false,
            }).addTo(plotGroup);

            layer.on('click', () => {
                selectedPlot.value = feature.properties;
                mainLayer.resetStyle();
                layer.setStyle({ weight: 4, color: '#fff', fillOpacity: 0.8 });
            });
            layer.on('mouseover', () => {
                layer.setStyle({ fillOpacity: 0.75, weight: 3.5 });
                map.value.getContainer().style.cursor = 'pointer';
            });
            layer.on('mouseout', () => {
                if (selectedPlot.value?.plot_number !== feature.properties.plot_number) {
                    mainLayer.resetStyle(layer);
                }
                map.value.getContainer().style.cursor = '';
            });
        },
    }).addTo(plotGroup);
    
    mainLayerRef = mainLayer; // make available globally for programmatic highlight

    // Edge
    L.geoJSON(data, {
        style: f => {
            const s = statusColors[f.properties.status] || statusColors.draft;
            return { color: s.color, weight: 1.5, opacity: 0.9, fill: false, className: 'plot-edge' };
        },
    }).addTo(plotGroup);

    if (fitBounds && mainLayer.getBounds().isValid()) {
        map.value.fitBounds(mainLayer.getBounds(), { padding: [80, 80] });
    }
};

// ── Load Governorate Boundaries ───────────────────────────
let _govGeoJSONLayer = null; // Holds the GeoJSON specific instance for resetStyle

const showRegionsFor = (govName) => {
    if (!_L || !_adm2Data) return;
    const L = _L;

    if (regionGroup) {
        regionGroup.clearLayers();
    } else {
        regionGroup = L.layerGroup().addTo(map.value);
    }
    
    activeRegLayer = null;

    // Filter regions matching the parent governorate
    const regionsGeoJson = {
        type: 'FeatureCollection',
        features: _adm2Data.features.filter(f => f.properties.gov_name === govName)
    };

    L.geoJSON(regionsGeoJson, {
        style: () => ({
            color:       '#10B981',
            weight:      1.5,
            opacity:     0.8,
            fill:        true,
            fillColor:   '#059669',
            fillOpacity: 0.05,
            dashArray:   '4 4',
        }),
        onEachFeature: (feature, layer) => {
            const center = layer.getBounds().getCenter();
            L.marker(center, {
                icon: L.divIcon({
                    className: '',
                    html: `<span style="
                        color:#a7f3d0;font-weight:700;font-size:10px;
                        white-space:nowrap;pointer-events:none;
                        text-shadow:0 0 6px rgba(0,0,0,1),0 0 12px rgba(0,0,0,0.8);">
                        ${feature.properties.shapeName}
                    </span>`,
                    iconAnchor: [32, 8],
                }),
                interactive: false,
            }).addTo(regionGroup);

            layer.on('mouseover', () => {
                if (activeRegLayer !== layer) layer.setStyle({ fillOpacity: 0.2, weight: 2.5 });
                map.value.getContainer().style.cursor = 'pointer';
            });
            
            layer.on('mouseout', () => {
                if (activeRegLayer !== layer) layer.setStyle({ fillOpacity: 0.05, weight: 1.5 });
                map.value.getContainer().style.cursor = '';
            });
            
            layer.on('click', (e) => {
                L.DomEvent.stopPropagation(e); // Prevent triggering map/gov click
                
                if (activeRegLayer) activeRegLayer.setStyle({ fillOpacity: 0.05, weight: 1.5, color: '#10B981' });
                activeRegLayer = layer;
                layer.setStyle({ color: '#34d399', weight: 3, fillOpacity: 0.25 });

                // Bulletproof matching using normalized Arabic canonical comparison
                const targetRegionNameNormalized = normalizeArabic(feature.properties.shapeName);
                const match = availableRegions.value.find(r => normalizeArabic(r.name) === targetRegionNameNormalized);
                
                if (match) {
                    filterRegId.value = match.id;
                } else {
                    // If strict matching fails, check containment as fallback
                    const fallback = availableRegions.value.find(r => 
                        normalizeArabic(r.name).includes(targetRegionNameNormalized) || 
                        targetRegionNameNormalized.includes(normalizeArabic(r.name))
                    );
                    if (fallback) filterRegId.value = fallback.id;
                }

                selectedPlot.value = null;
                map.value.fitBounds(layer.getBounds(), { padding: [30, 30] });
            });
        }
    }).addTo(regionGroup);
};

const loadGovernorates = async (L) => {
    govGroup = L.layerGroup().addTo(map.value);

    let data;
    try {
        const res = await fetch('/data/syria_governorates.geojson');
        data = await res.json();
        
        // Also fetch ADM2 data in background
        fetch('/data/syria_regions_mapped.geojson')
            .then(r => r.json())
            .then(d => { _adm2Data = d; })
            .catch(e => console.error("Could not load ADM2", e));
            
    } catch (e) {
        console.error('Failed to fetch governorates GeoJSON:', e);
        return;
    }

    _govGeoJSONLayer = L.geoJSON(data, {
        style: () => ({
            color:       '#10B981',
            weight:      1.5,
            opacity:     0.6,
            fill:        true,
            fillColor:   '#059669',
            fillOpacity: 0.05,
            dashArray:   '6 4',
        }),
        onEachFeature: (feature, layer) => {
            // Name label at center
            const center = layer.getBounds().getCenter();
            L.marker(center, {
                icon: L.divIcon({
                    className: '',
                    html: `<span style="
                        color:#a7f3d0;font-weight:700;font-size:11px;
                        white-space:nowrap;pointer-events:none;
                        text-shadow:0 0 6px rgba(0,0,0,1),0 0 12px rgba(0,0,0,0.8);">
                        ${feature.properties.name}
                    </span>`,
                    iconAnchor: [32, 8],
                }),
                interactive: false,
            }).addTo(govGroup); // Add to the group which is already defined!

            layer.on('mouseover', () => {
                if (activeGovLayer !== layer)
                    layer.setStyle({ fillOpacity: 0.18, weight: 2.5, opacity: 1 });
                map.value.getContainer().style.cursor = 'pointer';
            });
            layer.on('mouseout', () => {
                if (activeGovLayer !== layer)
                    _govGeoJSONLayer.resetStyle(layer);
                map.value.getContainer().style.cursor = '';
            });
            layer.on('click', () => {
                // Reset previous active
                if (activeGovLayer) _govGeoJSONLayer.resetStyle(activeGovLayer);
                activeGovLayer = layer;

                layer.setStyle({ color: '#22c55e', weight: 3, opacity: 1, fillOpacity: 0.14 });

                // Match to DB governorate by name using robust normalized comparison
                const targetGovName = normalizeArabic(feature.properties.name);
                let match = props.governorates.find(g => normalizeArabic(g.name) === targetGovName);
                if (!match) {
                    // Fallback contains check
                    match = props.governorates.find(g => 
                        normalizeArabic(g.name).includes(targetGovName) || 
                        targetGovName.includes(normalizeArabic(g.name))
                    );
                }
                
                filterGovId.value = match ? match.id : null;
                filterRegId.value = null;
                selectedPlot.value = null;

                // Zoom into governorate
                map.value.fitBounds(layer.getBounds(), { padding: [40, 40] });

                // Load plots for this governorate
                loadPlots(false);
                
                // Show ADM2 boundaries inside this ADM1
                showRegionsFor(feature.properties.name);
            });
        },
    }).addTo(govGroup);
};

// ── Programmatic Map Focus Handler ────────────────────────
const focusOnPlot = (plt) => {
    selectedPlot.value = plt;
    const layer = renderedPlotLayers[plt.id];
    if (layer && map.value) {
        // Optional highlight style
        if (mainLayerRef) {
            mainLayerRef.resetStyle();
            layer.setStyle({ weight: 4, color: '#fff', fillOpacity: 0.8, className: 'plot-face active-highlight' });
        }
        // Direct map navigation
        map.value.fitBounds(layer.getBounds(), { padding: [60, 60], maxZoom: 18, animate: true, duration: 1.2 });
    }
};

// ── Apply filter from panel button ────────────────────────
const applyFilter = () => {
    if (activeGovLayer) {
        _govGeoJSONLayer?.resetStyle(activeGovLayer);
        activeGovLayer = null;
    }
    if (regionGroup) regionGroup.clearLayers();
    
    selectedPlot.value = null;

    // Zoom to selected governorate if available
    if (filterGovId.value && _govGeoJSONLayer) {
        const match = props.governorates.find(g => g.id === Number(filterGovId.value));
        if (match) {
            // Find layer by name
            _govGeoJSONLayer.eachLayer(layer => {
                if (layer.feature && layer.feature.properties.name === match.name) {
                    activeGovLayer = layer;
                    layer.setStyle({ color: '#22c55e', weight: 3, opacity: 1, fillOpacity: 0.14 });
                    map.value.fitBounds(layer.getBounds(), { padding: [40, 40] });
                }
            });
        }
    } else {
        // Reset to Syria center if no filter
        map.value.setView([34.8021, 38.9968], 6);
    }

    // Load plots for the selected filter
    loadPlots(false); // We already fitted bounds to governorate above!
    filterPanel.value = false;
};

// ── Book Plot ─────────────────────────────────────────────
// ── Book Plot Flow ─────────────────────────────────────────
const openBookingModal = () => {
    if (!selectedPlot.value || selectedPlot.value.status !== 'available') return;
    bookForm.value = { customer_name: '', customer_phone: '', notes: '' };
    showBookingModal.value = true;
};

const submitBookingRequest = async () => {
    if (!selectedPlot.value) return;
    
    if (!bookForm.value.customer_name || !bookForm.value.customer_phone) {
        triggerToast('يرجى إدخال الاسم ورقم الهاتف لإتمام الطلب', 'danger');
        return;
    }

    isBooking.value = true;
    try {
        const res = await window.axios.post(`/plots/${selectedPlot.value.id}/book`, bookForm.value);
        if (res.data.success) {
            showBookingModal.value = false;
            triggerToast(res.data.message, 'success');
            // Optimistically reflect change locally
            selectedPlot.value.status = 'reserved';
            // Resync with server map
            loadPlots(false);
        }
    } catch (error) {
        triggerToast(error.response?.data?.message || 'فشل إرسال الطلب، حاول لاحقاً.', 'danger');
    } finally {
        isBooking.value = false;
    }
};

const toggleMapStyle = () => {
    if (!map.value || !baseLayers.satellite || !baseLayers.dark) return;
    
    if (mapStyle.value === 'satellite') {
        map.value.removeLayer(baseLayers.satellite);
        baseLayers.dark.addTo(map.value);
        mapStyle.value = 'dark';
    } else {
        map.value.removeLayer(baseLayers.dark);
        baseLayers.satellite.addTo(map.value);
        mapStyle.value = 'satellite';
    }
};

// ── Mount ─────────────────────────────────────────────────
onMounted(async () => {
    const L = (await import('leaflet')).default;

    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconUrl:       'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
        iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
        shadowUrl:     'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
    });

    // Setup strict Syrian bounds to isolate interaction
    const syriaBounds = [[32.0, 35.0], [37.5, 42.5]];

    map.value = L.map(mapContainer.value, {
        zoomControl: false,
        attributionControl: false,
        maxBounds: syriaBounds,
        maxBoundsViscosity: 1.0,
        minZoom: 6,
    }).setView([34.8021, 38.9968], 6); // Syria center

// Define base layers
baseLayers.satellite = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
    maxZoom: 21,
    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
});

baseLayers.dark = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
    className: 'dark-map-tiles'
});

    // Apply correct base layer according to current theme
    syncMapStyleWithTheme();


    L.control.zoom({ position: 'bottomright' }).addTo(map.value);

    _L = L;

    // Governorate boundaries first, then wait for user interaction
    await loadGovernorates(L);
    // await loadPlots(); <-- DO NOT load on mount as requested
});
</script>

<template>
    <Head title="منصة دُنُم - الرئيسية" />

    <div dir="rtl" class="relative w-full h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">

        <!-- Full-screen map -->
        <div ref="mapContainer" style="position:absolute;inset:0;z-index:0;"></div>

        <!-- ─── Navbar ─────────────────────────────────── -->
        <header class="absolute top-0 left-0 right-0 z-20 bg-white/85 dark:bg-[#0f172a]/85 backdrop-blur-md border-b border-slate-200 dark:border-gray-800 shadow-sm transition-all">
            <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">

                <!-- Logo -->
                <div class="flex items-center gap-3">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                    </svg>
                    <div>
                        <h1 class="text-lg md:text-xl font-black text-slate-900 dark:text-white tracking-wide">دُنُم</h1>
                        <p class="hidden sm:block text-[10px] md:text-xs font-bold text-slate-500 dark:text-gray-400">للتطوير وإدارة الأراضي</p>
                    </div>
                </div>

                <!-- Nav -->
                <nav class="hidden md:flex items-center gap-8 font-bold text-sm">
                    <Link :href="route('home')" class="text-emerald-600 dark:text-emerald-400 border-b-2 border-emerald-500 pb-1">المخططات</Link>
                    <Link :href="route('about')" class="text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition">عن المشروع</Link>
                    <Link :href="route('faq')" class="text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition">الأسئلة الشائعة</Link>
                    <Link :href="route('contact')" class="text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition">تواصل معنا</Link>
                </nav>

                <!-- Auth & Theme -->
                <div class="flex items-center gap-3">
                    
                    <!-- Dynamic Theme Switcher -->
                    <button @click="toggleTheme" 
                            class="w-9 h-9 rounded-xl flex items-center justify-center bg-slate-100 dark:bg-gray-800 hover:scale-105 transition-all shadow-sm text-slate-600 dark:text-yellow-400 border border-slate-200 dark:border-gray-700 mr-2"
                            :title="isDark ? 'الوضع المضيء' : 'الوضع الداكن'">
                        <svg v-if="isDark" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path></svg>
                        <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
                    </button>

                    <template v-if="$page.props.auth.user">
                        <!-- ✨ Luxury Interactive User Profile Pill (Triggers Drawer) -->
                        <button @click="openUserDrawer" 
                                class="px-3 py-2 bg-white/90 dark:bg-gray-800/80 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 text-slate-700 dark:text-gray-200 hover:text-emerald-600 dark:hover:text-emerald-400 hover:border-emerald-300 dark:hover:border-emerald-800 border border-slate-200 dark:border-gray-700 text-xs font-black rounded-xl shadow-sm transition-all duration-300 transform active:scale-[0.96] flex items-center gap-2 cursor-pointer whitespace-nowrap select-none animate-fade-in group">
                            <div class="w-5.5 h-5.5 rounded-lg bg-slate-50 dark:bg-[#0f172a] group-hover:bg-white dark:group-hover:bg-emerald-900/40 text-slate-500 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 flex items-center justify-center border border-slate-100 dark:border-slate-800 group-hover:border-emerald-200 dark:group-hover:border-emerald-800/50 transition duration-300">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                            <span class="hidden sm:inline">أهلاً، {{ $page.props.auth.user.name.split(' ')[0] }}</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        </button>

                        <!-- Conditionally serve dashboard button only to Admins/Offices -->
                        <Link v-if="$page.props.auth.user.role !== 'user'" 
                              :href="route('dashboard')"
                              class="px-4 md:px-5 py-2 md:py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs md:text-sm font-black rounded-xl transition shadow-lg shadow-emerald-500/20 transform active:scale-95 whitespace-nowrap">
                            لوحة التحكم
                        </Link>

                        <!-- Global Elegant Logout Button for Frontpage Users -->
                        <Link :href="route('logout')" 
                              method="post" 
                              as="button" 
                              class="px-3 py-2 md:py-2.5 bg-rose-50 dark:bg-rose-950/20 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white text-xs md:text-sm font-black rounded-xl border border-rose-200 dark:border-rose-900/20 transition transform active:scale-95 flex items-center gap-1.5 whitespace-nowrap shadow-sm cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            <span class="hidden md:inline">خروج</span>
                        </Link>
                    </template>
                    <template v-else>
                        <!-- Secondary low-profile Action -->
                        <Link v-if="canRegister" :href="route('register')"
                              class="px-3 md:px-4 py-2 md:py-2.5 bg-slate-50/50 dark:bg-[#1e293b]/50 hover:bg-slate-100 dark:hover:bg-gray-800 border border-slate-200 dark:border-gray-700 text-slate-600 dark:text-gray-300 text-xs md:text-sm font-bold rounded-xl transition shadow-sm whitespace-nowrap select-none">
                            تسجيل جديد
                        </Link>
                        
                        <!-- Primary Standout CTA Login -->
                        <Link :href="route('login')" 
                              class="px-5 md:px-6 py-2 md:py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs md:text-sm font-black rounded-xl transition-all shadow-lg shadow-emerald-600/20 hover:shadow-emerald-600/35 hover:-translate-y-0.5 active:translate-y-0 flex items-center gap-1.5 whitespace-nowrap select-none cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            تسجيل الدخول
                        </Link>
                    </template>
                </div>
            </div>
        </header>
        <!-- ─── Floating HUD Statistics Pill (Top Center) ─────────────── -->
        <transition
            enter-active-class="transition ease-out duration-500 transform"
            enter-from-class="opacity-0 -translate-y-8 -translate-x-1/2"
            enter-to-class="opacity-100 translate-y-0 -translate-x-1/2"
            leave-active-class="transition ease-in duration-300 transform"
            leave-from-class="opacity-100 translate-y-0 -translate-x-1/2"
            leave-to-class="opacity-0 -translate-y-8 -translate-x-1/2">
            
            <div v-if="activeStats"
                 class="hidden lg:flex fixed top-24 left-1/2 -translate-x-1/2 z-30 items-center gap-6 bg-slate-900/90 dark:bg-[#1e293b]/95 backdrop-blur-md border border-white/10 dark:border-gray-800 px-6 py-3 rounded-2xl shadow-2xl shadow-black/20 text-white transition-all duration-300">
                
                <!-- Stat 1: Available Count -->
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 flex items-center justify-center text-emerald-400 border border-emerald-500/30 shadow-inner">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div class="flex flex-col leading-none">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">المعروض المتاح</span>
                        <span class="text-sm font-black text-emerald-400 mt-1">{{ activeStats.available }} محضر</span>
                    </div>
                </div>

                <!-- Vertical divider -->
                <div class="w-px h-8 bg-white/10 dark:bg-gray-700/50"></div>

                <!-- Stat 2: Average Price / M² -->
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-500/20 flex items-center justify-center text-blue-300 border border-blue-500/30 shadow-inner">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </div>
                    <div class="flex flex-col leading-none">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">متوسط سعر المتر</span>
                        <span class="text-sm font-black text-white font-mono mt-1 tracking-tight">{{ formatCurrency(activeStats.avgPrice) }} / م²</span>
                    </div>
                </div>

                <!-- Vertical divider -->
                <div class="w-px h-8 bg-white/10 dark:bg-gray-700/50"></div>

                <!-- Stat 3: Demand/FOMO Rate -->
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-500/20 flex items-center justify-center text-amber-400 border border-amber-500/30 shadow-inner">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"></path></svg>
                    </div>
                    <div class="flex flex-col leading-none">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">معدل الإشغال/الطلب</span>
                        <span class="text-sm font-black text-amber-400 mt-1">{{ activeStats.demand }}%</span>
                    </div>
                </div>
            </div>
        </transition>

        <!-- ─── Location Filter Panel ──────────────────── -->
        <div class="absolute top-24 right-4 md:right-8 z-30 transition-all">

            <!-- Trigger Button -->
            <button v-if="!filterPanel" @click="filterPanel = true"
                    class="flex items-center gap-2 bg-white/95 dark:bg-[#1e293b]/95 backdrop-blur-md border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white px-5 py-3 rounded-xl shadow-xl shadow-black/10 dark:shadow-2xl hover:border-emerald-500 transition">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="font-black text-sm">
                    <span v-if="selectedGovName">
                        {{ selectedGovName }}<span v-if="selectedRegName" class="opacity-70 text-xs mx-1">←</span><span v-if="selectedRegName">{{ selectedRegName }}</span>
                    </span>
                    <span v-else>تحديد المنطقة</span>
                </span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Expanded Panel -->
            <transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95">

                <div v-if="filterPanel"
                     class="w-[calc(100vw-2rem)] sm:w-80 bg-white/98 dark:bg-[#1e293b]/98 backdrop-blur-xl border border-slate-200 dark:border-gray-700 rounded-2xl shadow-2xl overflow-hidden transition-colors">

                    <!-- Header -->
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-gray-800 flex items-center justify-between bg-slate-50 dark:bg-transparent">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414A1 1 0 0020 14.586V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span class="font-bold text-slate-900 dark:text-white">فلترة حسب الموقع</span>
                        </div>
                        <button @click="filterPanel = false" class="text-slate-400 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4">

                        <!-- Country fixed -->
                        <div>
                            <label class="block text-xs font-medium text-gray-400 mb-1.5">الدولة</label>
                            <div class="flex items-center gap-2 bg-[#0f172a] border border-gray-700 rounded-lg px-4 py-2.5 text-gray-400 text-sm">
                                🇸🇾 سوريا
                            </div>
                        </div>

                        <!-- Governorate -->
                        <div class="space-y-2 p-4 bg-slate-50 dark:bg-[#0f172a]/50 rounded-2xl">
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">المحافظة</label>
                                <select v-model="filterGovId"
                                        class="w-full bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-bold focus:ring-2 ring-emerald-500/20 focus:border-emerald-500 transition outline-none shadow-sm appearance-none cursor-pointer">
                                    <option :value="null" class="bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white">— كل المحافظات —</option>
                                    <option v-for="gov in governorates" :key="gov.id" :value="gov.id" class="bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white">{{ gov.name }}</option>
                                </select>
                            </div>

                            <!-- Region -->
                            <div>
                                <label class="block text-[11px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider mb-1.5">المنطقة / الناحية</label>
                                <select v-model="filterRegId"
                                        :disabled="!filterGovId"
                                        class="w-full bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-bold focus:ring-2 ring-emerald-500/20 focus:border-emerald-500 transition outline-none shadow-sm appearance-none cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                    <option :value="null" class="bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white">— كل المناطق —</option>
                                    <option v-for="r in availableRegions" :key="r.id" :value="r.id" class="bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white">{{ r.name }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- Action buttons -->
                        <div class="flex gap-2 pt-2 px-1">
                            <button @click="applyFilter"
                                    class="flex-1 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-sm font-black rounded-xl transition shadow-lg shadow-emerald-500/20 transform active:scale-95">
                                بحث المخططات
                            </button>
                            <button @click="filterGovId = null; filterRegId = null; applyFilter()"
                                    class="px-4 py-3 bg-white dark:bg-[#0f172a] hover:bg-slate-50 dark:hover:bg-gray-800 text-slate-600 dark:text-gray-300 text-xs font-bold rounded-xl transition border border-slate-200 dark:border-gray-700 shadow-sm">
                                مسح
                            </button>
                        </div>
                    </div>
                </div>
            </transition>
        </div>

        <!-- ─── Floating Plot Details Card ─────────────── -->
        <transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 translate-y-8 md:translate-y-0 md:-translate-x-4"
            enter-to-class="opacity-100 translate-y-0 md:translate-x-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 translate-y-0 md:translate-x-0"
            leave-to-class="opacity-0 translate-y-8 md:translate-y-0 md:-translate-x-4">

            <div v-if="selectedPlot"
                 class="fixed inset-x-0 bottom-0 md:absolute md:top-28 md:bottom-auto md:right-8 z-50 md:z-30 w-full md:w-80 bg-white/95 dark:bg-[#1e293b]/95 backdrop-blur-xl border border-slate-200 dark:border-gray-700 md:rounded-3xl rounded-t-3xl shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.2)] dark:shadow-2xl flex flex-col overflow-hidden transition-all md:mt-[180px]"
                 >

                <div class="p-5 flex justify-between items-center border-b border-slate-100 dark:border-gray-800 bg-slate-50 dark:bg-transparent">
                    <div>
                        <span class="block text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider mb-0.5">رقم المحضر</span>
                        <span class="block text-4xl font-black text-slate-900 dark:text-white leading-tight tracking-tight">{{ selectedPlot.plot_number }}</span>
                    </div>
                    <button @click="selectedPlot = null" class="text-slate-400 hover:text-slate-900 dark:hover:text-white bg-white dark:bg-gray-800 hover:bg-slate-100 dark:hover:bg-gray-700 border border-slate-200 dark:border-gray-700 p-2 rounded-xl transition shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-5 py-3 bg-slate-100/50 dark:bg-[#0f172a]/40 flex justify-center border-b border-slate-100 dark:border-transparent">
                    <span v-if="selectedPlot.status === 'available'"
                          class="px-4 py-1.5 bg-emerald-50 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/40 rounded-full text-xs font-black uppercase tracking-wide flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> متاح
                    </span>
                    <span v-else-if="selectedPlot.status === 'reserved'"
                          class="px-4 py-1.5 bg-amber-50 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-500/40 rounded-full text-xs font-black uppercase tracking-wide flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> محجوز
                    </span>
                    <span v-else-if="selectedPlot.status === 'sold'"
                          class="px-4 py-1.5 bg-rose-50 dark:bg-rose-500/20 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-500/40 rounded-full text-xs font-black uppercase tracking-wide flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span> مباع
                    </span>
                    <span v-else class="px-4 py-1.5 bg-slate-100 dark:bg-gray-700 text-slate-500 dark:text-gray-400 rounded-full text-xs font-black border border-slate-200 dark:border-transparent">غير متاح</span>
                </div>

                <div class="p-5 space-y-3 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 dark:text-gray-400 font-bold text-xs">المساحة</span>
                        <span class="text-slate-900 dark:text-white font-black">{{ selectedPlot.declared_area ?? '—' }} م²</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 dark:text-gray-400 font-bold text-xs">سعر المتر المربع</span>
                        <span class="text-emerald-600 dark:text-emerald-400 font-black">{{ formatCurrency(selectedPlot.price) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-1.5 border-t border-dashed border-slate-100 dark:border-gray-800/50">
                        <span class="text-slate-500 dark:text-gray-400 font-bold text-xs">إجمالي قيمة الأرض</span>
                        <span class="text-slate-900 dark:text-white font-black">{{ formatCurrency(parseFloat(selectedPlot.price) * parseFloat(selectedPlot.declared_area)) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 dark:text-gray-400 font-bold text-xs">اتجاه الواجهة</span>
                        <span class="text-slate-900 dark:text-white font-bold">{{ selectedPlot.direction || '—' }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 dark:text-gray-400 font-bold text-xs">نوع الاستخدام</span>
                        <span class="text-slate-900 dark:text-white font-bold">{{ selectedPlot.usage_type || '—' }}</span>
                    </div>
                </div>

                <div class="px-5 pb-5">
                    <button v-if="selectedPlot.status === 'available'"
                            @click="openBookingModal"
                            :disabled="isBooking"
                            class="w-full py-3.5 bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black rounded-xl transition shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 active:scale-95 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        طلب حجز المحضر
                    </button>
                    <button v-else disabled
                            class="w-full py-3 bg-slate-100 dark:bg-gray-800 text-slate-400 dark:text-gray-500 font-black text-sm rounded-xl border border-slate-200 dark:border-gray-700 cursor-not-allowed shadow-inner">
                        المحضر غير متاح
                    </button>
                </div>
            </div>
        </transition>

        <!-- ─── Advanced Collapsible Plots List Drawer (Left Edge) ─────────── -->
        <transition
            enter-active-class="transition ease-out duration-500 transform"
            enter-from-class="opacity-0 -translate-x-full"
            enter-to-class="opacity-100 translate-x-0"
            leave-active-class="transition ease-in duration-300 transform"
            leave-from-class="opacity-100 translate-x-0"
            leave-to-class="opacity-0 -translate-x-full">
            
            <!-- Active when a Governorate is selected -->
            <div v-if="filterGovId"
                 class="fixed inset-x-0 bottom-0 md:absolute md:inset-y-auto md:top-24 md:bottom-28 md:left-8 md:right-auto md:w-96 z-40 h-[40vh] md:h-[calc(100vh-13rem)] flex flex-col bg-white/95 dark:bg-[#1e293b]/95 backdrop-blur-xl border border-slate-200 dark:border-gray-800 md:rounded-3xl rounded-t-3xl shadow-2xl overflow-visible transition-all duration-500 ease-out"
                 :class="[
                     !isShelfExpanded ? '-translate-y-[calc(100%-3rem)] md:translate-y-0 md:-translate-x-[calc(100%+2rem)]' : 'translate-y-0 md:translate-x-0',
                     selectedPlot ? 'pointer-events-none opacity-0 md:pointer-events-auto md:opacity-100' : ''
                 ]">
                
                <!-- Collapsible handle - Desktop (Sticking to the right edge) -->
                <button @click="isShelfExpanded = !isShelfExpanded" 
                        class="hidden md:flex absolute top-1/2 -translate-y-1/2 left-full translate-x-1.5 bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 w-8 h-20 rounded-r-2xl items-center justify-center text-slate-400 hover:text-emerald-500 hover:bg-slate-50 dark:hover:bg-[#121b28] shadow-xl shadow-black/5 transition-all pointer-events-auto group"
                        title="عرض/إخفاء قائمة المحاضر">
                    <div class="transition-transform duration-300" :class="{ 'rotate-180': isShelfExpanded }">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </div>
                </button>

                <!-- Collapsible handle - Mobile (Sticking to the top edge) -->
                <button @click="isShelfExpanded = !isShelfExpanded"
                        class="md:hidden absolute -top-10 left-1/2 -translate-x-1/2 bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 px-6 py-2 rounded-t-2xl flex items-center gap-2 shadow-lg text-slate-500 dark:text-slate-400 pointer-events-auto">
                    <div class="w-8 h-1 bg-slate-300 dark:bg-gray-600 rounded-full"></div>
                </button>

                <!-- Drawer Content Container -->
                <div class="flex flex-col h-full overflow-hidden md:rounded-3xl rounded-t-3xl pointer-events-auto">
                    <!-- Header w/ Real-time Search & Sort -->
                    <div class="p-5 border-b border-slate-100 dark:border-gray-800/80 bg-slate-50/30 dark:bg-black/10">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center border border-emerald-200 dark:border-emerald-500/20 shadow-sm">
                                    <svg class="w-4.5 h-4.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                </div>
                                <div>
                                    <h3 class="font-black text-sm text-slate-900 dark:text-white tracking-wide leading-none">الرف العقاري الذكي</h3>
                                    <p class="text-[9px] font-bold text-slate-400 mt-1 uppercase">مخططات: {{ selectedGovName }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 bg-white dark:bg-[#0f172a] text-slate-600 dark:text-slate-300 text-[10px] font-black rounded-lg font-mono border border-slate-200 dark:border-gray-800 shadow-sm">
                                {{ filteredPlots.length }} / {{ plotsList.length }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <!-- Search input -->
                            <div class="relative flex-1">
                                <input type="text" v-model="shelfSearchQuery" placeholder="البحث برقم المحضر..."
                                       class="w-full bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl pr-9 pl-3 py-2.5 text-xs font-black placeholder-slate-400 focus:ring-2 ring-emerald-500/20 focus:border-emerald-500 outline-none transition shadow-sm">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                            </div>
                            
                            <!-- Sort selection -->
                            <select v-model="shelfSortBy"
                                    class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-3 py-2.5 text-[10px] font-black text-slate-600 dark:text-slate-300 focus:ring-2 ring-emerald-500/20 outline-none transition shadow-sm cursor-pointer">
                                <option value="number">ترتيب الرقم</option>
                                <option value="price_asc">الأقل سعراً</option>
                                <option value="price_desc">الأعلى سعراً</option>
                                <option value="area_desc">الأكبر مساحة</option>
                            </select>
                        </div>
                    </div>

                    <!-- Lists Wrapper -->
                    <div v-if="plotsList.length === 0" class="flex-1 flex flex-col items-center justify-center p-6 text-center space-y-2 text-slate-400">
                        <svg class="w-12 h-12 text-slate-200 dark:text-gray-700 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <p class="text-xs font-bold">لا توجد محاضر عقارية في هذا القطاع.</p>
                    </div>

                    <div v-else-if="filteredPlots.length === 0" class="flex-1 flex flex-col items-center justify-center p-6 text-center space-y-2 text-slate-400">
                        <svg class="w-10 h-10 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p class="text-xs font-black">لم يتم العثور على نتائج مطابقة.</p>
                    </div>

                    <div v-else class="flex-1 overflow-y-auto p-4 space-y-3 custom-scrollbar">
                        <div v-for="plt in filteredPlots" :key="plt.id"
                             @click="focusOnPlot(plt)"
                             class="group p-4 bg-white dark:bg-[#121b28]/40 border rounded-2xl cursor-pointer transition-all duration-300 flex flex-col gap-3 shadow-sm hover:shadow-lg hover:-translate-y-0.5 active:scale-[0.98] border-slate-100 dark:border-gray-800/50 hover:border-emerald-400 dark:hover:border-emerald-800 hover:bg-slate-50 dark:hover:bg-[#121b28]"
                             :class="selectedPlot?.id === plt.id ? '!border-emerald-500 !bg-emerald-500/[0.03] ring-4 ring-emerald-500/5' : ''">
                            
                            <!-- Top Info Row -->
                            <div class="flex justify-between items-center">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-[#0f172a] flex items-center justify-center text-[10px] font-black text-slate-500 dark:text-slate-400">#</span>
                                    <h4 class="font-black text-slate-900 dark:text-white text-sm">محضر {{ plt.plot_number }}</h4>
                                </div>
                                
                                <span class="text-[9px] font-black px-2.5 py-0.5 rounded-full border uppercase tracking-wide"
                                      :class="{
                                          'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-200/50 dark:border-emerald-500/20': plt.status === 'available',
                                          'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-200/50 dark:border-amber-500/20': plt.status === 'reserved',
                                          'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-200/50 dark:border-rose-500/20': plt.status === 'sold',
                                          'bg-slate-100 dark:bg-gray-700/20 text-slate-500 dark:text-gray-400 border-slate-200 dark:border-gray-700': plt.status === 'draft'
                                      }">
                                    {{ plt.status === 'available' ? 'متاح' : plt.status === 'reserved' ? 'محجوز' : plt.status === 'sold' ? 'مباع' : 'مسودة' }}
                                </span>
                            </div>

                            <!-- Matrix stats layout -->
                            <div class="grid grid-cols-3 gap-2 border-t border-dashed border-slate-100 dark:border-gray-800/60 pt-3 text-[10px] font-black text-slate-500 dark:text-slate-400">
                                <div class="flex flex-col">
                                    <span class="text-[9px] text-slate-400 font-medium">المساحة</span>
                                    <span class="text-slate-800 dark:text-slate-300 font-mono mt-0.5">{{ plt.declared_area }} م²</span>
                                </div>
                                <div class="flex flex-col items-center border-x border-slate-100 dark:border-gray-800/60 px-1">
                                    <span class="text-[9px] text-slate-400 font-medium">الاتجاه</span>
                                    <span class="text-slate-800 dark:text-slate-300 mt-0.5 truncate max-w-full">{{ plt.direction || 'غير محدد' }}</span>
                                </div>
                                <div class="flex flex-col items-end">
                                    <span class="text-[9px] text-slate-400 font-medium">الاستخدام</span>
                                    <span class="text-slate-800 dark:text-slate-300 mt-0.5 truncate max-w-full">{{ plt.usage_type || 'سكني' }}</span>
                                </div>
                            </div>

                            <!-- Monetary Footnote -->
                            <div class="flex flex-col gap-1 border-t border-slate-100 dark:border-gray-800/40 pt-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-[9px] text-slate-400 font-medium">سعر المتر المربع</span>
                                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight">{{ formatCurrency(plt.price) }}</span>
                                </div>
                                <div class="flex justify-between items-center opacity-85">
                                    <span class="text-[8px] text-slate-400 font-medium">إجمالي المحضر</span>
                                    <span class="text-xs font-black text-slate-700 dark:text-slate-300 font-mono tracking-tight">{{ formatCurrency(parseFloat(plt.price) * parseFloat(plt.declared_area)) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </transition>

        <!-- ─── Legend ─────────────────────────────────── -->
        <div class="absolute bottom-4 md:bottom-8 left-1/2 -translate-x-1/2 z-10 flex flex-wrap justify-center gap-3 md:gap-5 bg-white/90 dark:bg-[#1e293b]/90 backdrop-blur-md px-5 md:px-7 py-2 md:py-3 rounded-full border border-slate-200 dark:border-gray-700 shadow-lg transition-all max-w-[90vw]"
             :class="plotsList.length > 0 && !selectedPlot ? 'mb-[35vh] md:mb-0 scale-75 md:scale-100 opacity-80 md:opacity-100' : ''">
            <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500 shadow-sm"></span><span class="text-[10px] md:text-xs font-black text-slate-700 dark:text-white tracking-wide">متاح</span></div>
            <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500 shadow-sm"></span><span class="text-[10px] md:text-xs font-black text-slate-700 dark:text-white tracking-wide">محجوز</span></div>
            <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500 shadow-sm"></span><span class="text-[10px] md:text-xs font-black text-slate-700 dark:text-white tracking-wide">مباع</span></div>
            <div class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-400 shadow-sm"></span><span class="text-[10px] md:text-xs font-black text-slate-700 dark:text-white tracking-wide">غير متوفر</span></div>
        </div>
        <!-- ─── High-End Booking Request Modal ────────── -->
        <transition
            enter-active-class="ease-out duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showBookingModal" class="fixed inset-0 z-[5000] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity" @click="showBookingModal = false"></div>

                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <transition
                        enter-active-class="ease-out duration-300"
                        enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                        leave-active-class="ease-in duration-200"
                        leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                        leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    >
                        <div class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-[#1e293b] text-right shadow-2xl border border-slate-200 dark:border-gray-700 transition-all w-full max-w-lg sm:my-8">
                            <!-- Decor header gradient -->
                            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-green-500 via-emerald-400 to-teal-500"></div>

                            <div class="px-8 pt-8 pb-6">
                                <div class="flex items-center justify-between mb-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center border border-emerald-200 dark:border-emerald-500/20 shadow-sm">
                                            <svg class="w-6 h-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        </div>
                                        <div>
                                            <h3 class="text-xl font-black text-slate-900 dark:text-white">تأكيد طلب الحجز</h3>
                                            <p class="text-sm font-bold text-slate-500 dark:text-gray-400">رقم المخطط: <span class="font-black text-emerald-600 dark:text-emerald-400">#{{ selectedPlot?.plot_number }}</span></p>
                                        </div>
                                    </div>
                                    <button @click="showBookingModal = false" class="text-slate-400 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-gray-800 p-2 rounded-xl transition shadow-sm">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <form @submit.prevent="submitBookingRequest" class="space-y-5">
                                    <div>
                                        <label class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-2">الاسم بالكامل <span class="text-rose-500">*</span></label>
                                        <input v-model="bookForm.customer_name" type="text" required placeholder="أدخل اسم صاحب الحجز..."
                                               class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl px-4 py-3.5 text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                                    </div>
                                    
                                    <div>
                                        <label class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-2">رقم الهاتف المحمول <span class="text-rose-500">*</span></label>
                                        <input v-model="bookForm.customer_phone" type="tel" required placeholder="+963 9XX XXX XXX" dir="ltr"
                                               class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl px-4 py-3.5 text-slate-900 dark:text-white font-bold text-right placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                                    </div>

                                    <div>
                                        <label class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider mb-2">ملاحظات اختيارية</label>
                                        <textarea v-model="bookForm.notes" rows="2" placeholder="أي استفسارات إضافية للمكتب..."
                                               class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl px-4 py-3 text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none resize-none"></textarea>
                                    </div>

                                    <div class="pt-2 flex gap-3">
                                        <button type="submit" :disabled="isBooking"
                                                class="flex-1 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black rounded-2xl shadow-lg shadow-emerald-500/20 transition active:scale-[0.98] disabled:opacity-60 flex items-center justify-center gap-2">
                                            <svg v-if="isBooking" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            <span>{{ isBooking ? 'جاري المعالجة...' : 'تأكيد الحجز الآن' }}</span>
                                        </button>
                                        <button type="button" @click="showBookingModal = false"
                                                class="px-6 py-3.5 bg-white dark:bg-gray-800 hover:bg-slate-50 dark:hover:bg-gray-700 text-slate-600 dark:text-gray-300 font-black text-sm rounded-2xl border border-slate-200 dark:border-gray-700 transition shadow-sm">إلغاء</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </transition>
                </div>
            </div>
        </transition>

        <!-- ─── Aesthetic Floating Toast Notification ──── -->
        <transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showToast" class="fixed bottom-4 left-4 md:bottom-8 md:left-8 z-[9999] flex items-center p-4 w-[calc(100%-2rem)] md:w-full md:max-w-sm rounded-2xl shadow-2xl border backdrop-blur-xl transition-all overflow-hidden"
                 :class="toastConfig.type === 'danger' ? 'bg-red-950/40 border-red-500/30' : 'bg-emerald-950/40 border-green-500/30'">
                
                <div class="absolute inset-0 pointer-events-none opacity-10 bg-gradient-to-r from-transparent via-white to-transparent w-[200%] animate-[shimmer_2s_infinite]"></div>
                
                <div class="flex-shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl shadow-inner"
                     :class="toastConfig.type === 'danger' ? 'bg-red-500/20 text-red-400' : 'bg-green-500/20 text-green-400'">
                    <svg v-if="toastConfig.type !== 'danger'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>

                <div class="mr-3 text-sm font-bold" :class="toastConfig.type === 'danger' ? 'text-red-200' : 'text-green-100'">
                    {{ toastConfig.message }}
                </div>
            </div>
        </transition>

        <!-- ─── Breathtaking Cinematic Portal Entrance Overlay ─────────── -->
        <transition
            enter-active-class="transition duration-1000 ease-out"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition duration-1000 ease-in transform"
            leave-from-class="opacity-100 scale-100 blur-none"
            leave-to-class="opacity-0 scale-110 blur-3xl pointer-events-none">
            
            <div v-if="showPortal" class="fixed inset-0 z-[10000] flex flex-col items-center justify-center overflow-hidden bg-[#030712] text-white">
                <!-- Luxury Animated Background Blobs -->
                <div class="absolute top-[-20%] left-[-10%] w-[60vw] h-[60vw] bg-emerald-500/10 rounded-full blur-[120px] animate-[spin_40s_infinite]"></div>
                <div class="absolute bottom-[-20%] right-[-10%] w-[60vw] h-[60vw] bg-teal-500/10 rounded-full blur-[120px] animate-[spin_30s_infinite_reverse]"></div>
                
                <div class="relative z-10 max-w-2xl w-full px-6 text-center flex flex-col items-center">
                    <!-- Glowing Logo Container -->
                    <div class="mb-8 relative group">
                        <div class="absolute inset-0 bg-emerald-500/40 rounded-3xl blur-3xl opacity-50 group-hover:opacity-80 transition duration-1000 animate-pulse"></div>
                        <div class="relative w-24 h-24 bg-gradient-to-br from-emerald-400 to-teal-600 rounded-3xl flex items-center justify-center shadow-2xl shadow-emerald-500/20 border border-white/20">
                            <svg class="w-12 h-12 text-white drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                            </svg>
                        </div>
                    </div>

                    <!-- Titles with dynamic text gradients -->
                    <h1 class="text-5xl md:text-7xl font-black tracking-tight mb-6 bg-clip-text text-transparent bg-gradient-to-r from-white via-emerald-100 to-teal-200 drop-shadow-xl leading-tight">
                        مِنَصَّة دُنُم
                    </h1>
                    <h2 class="text-lg md:text-xl font-black text-emerald-400 tracking-[0.2em] uppercase mb-6 select-none">
                        المخططات الذكية المتكاملة
                    </h2>
                    <p class="text-slate-400 font-bold text-sm md:text-base leading-relaxed max-w-lg mb-12">
                        بوابتك الاستثمارية التفاعلية المتكاملة لاستكشاف، تملك، وحجز الأراضي والمحاضر العقارية في المحافظات السورية بدقة نظم المعلومات الجغرافية الفائقة.
                    </p>

                    <!-- Supreme Glowing CTA button -->
                    <button @click="dismissPortal"
                            class="group relative px-8 py-4.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black text-base md:text-lg tracking-wide transition-all duration-300 shadow-[0_20px_50px_-12px_rgba(16,185,129,0.3)] hover:shadow-emerald-500/40 hover:-translate-y-1 active:scale-95 select-none">
                        <div class="absolute inset-0 w-full h-full rounded-2xl ring-4 ring-emerald-400/30 group-hover:ring-emerald-400/50 transition-all duration-300 animate-ping opacity-30 group-hover:opacity-0"></div>
                        <span class="relative flex items-center gap-3 justify-center">
                            ابدأ استكشاف المخططات 🗺️
                            <svg class="w-5 h-5 transform group-hover:-translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"></path></svg>
                        </span>
                    </button>

                    <!-- Bottom Trademark -->
                    <div class="mt-16 flex items-center gap-2 text-[11px] font-bold text-slate-600 tracking-widest uppercase select-none">
                        <span>دقة هندسية</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-800"></span>
                        <span>تكنولوجيا الجيل القادم</span>
                    </div>
                </div>
                <!-- Subtle Pattern Overlay -->
                <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDQwIDQwIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4wMiI+PHBhdGggZD0iTTAgMGg0MHY0MEgweiIvPjwvZz48L2c+PC9zdmc+')] pointer-events-none opacity-30"></div>
            </div>
        </transition>

        <!-- ========================================================== -->
        <!-- ✨ LUXURY FLOATING USER PROFILE & BOOKING DRAWER           -->
        <!-- ========================================================== -->
        <transition
            enter-active-class="transition ease-out duration-300 transform"
            enter-from-class="translate-x-full opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition ease-in duration-250 transform"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-full opacity-0">
            
            <div v-if="userDrawer" 
                 class="fixed inset-y-0 right-0 w-full sm:w-[420px] z-[9999] bg-white/98 dark:bg-[#1e293b]/98 backdrop-blur-2xl border-l border-slate-200 dark:border-slate-800 shadow-[-20px_0_50px_-12px_rgba(0,0,0,0.3)] flex flex-col overflow-hidden">
                
                <!-- 🔝 Drawer Header -->
                <div class="p-6 bg-slate-50/60 dark:bg-black/10 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-200 dark:border-emerald-800/30 shadow-inner">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <div>
                            <h3 class="font-black text-base text-slate-900 dark:text-white">ملفي الاستثماري</h3>
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500">تتبع الطلبات والمحاضر النشطة</p>
                        </div>
                    </div>
                    
                    <button @click="userDrawer = false" class="w-9 h-9 rounded-xl bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-400 dark:text-gray-500 hover:text-rose-500 transition shadow-sm active:scale-95 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- 📋 Profile Summary Pill -->
                <div class="p-6 border-b border-slate-100 dark:border-slate-800/50 bg-slate-50/20 dark:bg-[#0f172a]/20">
                    <div class="flex items-center gap-4 mb-1">
                        <div class="relative">
                            <div class="w-14 h-14 rounded-3xl bg-gradient-to-br from-emerald-50 to-emerald-100 dark:from-gray-800 dark:to-[#0f172a] flex items-center justify-center text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/30 shadow-md text-xl font-black select-none">
                                {{ $page.props.auth.user.name[0].toUpperCase() }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 w-4.5 h-4.5 rounded-full bg-green-500 border-2 border-white dark:border-[#1e293b] shadow-sm flex items-center justify-center text-[8px] text-white">✓</span>
                        </div>
                        <div>
                            <h4 class="font-black text-slate-900 dark:text-white text-base tracking-tight leading-none mb-1.5">{{ $page.props.auth.user.name }}</h4>
                            <p class="text-xs font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1.5 opacity-85">
                                <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                {{ $page.props.auth.user.email }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 📥 Dynamic Body Scrollable Container -->
                <div class="flex-1 overflow-y-auto p-6 space-y-5 scrollbar-thin">
                    <div class="flex items-center justify-between mb-1">
                        <h5 class="text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-widest">🛒 عروض الحجز وطلبات التملك</h5>
                        <span class="text-[10px] bg-slate-100 dark:bg-[#0f172a] px-2.5 py-1 rounded-lg text-slate-600 dark:text-gray-400 font-black border border-slate-200/60 dark:border-slate-800/80 shadow-sm">
                            {{ userReservations.length }} حجز
                        </span>
                    </div>

                    <!-- Loading Skeleton Overlay -->
                    <div v-if="loadingReservations" class="space-y-4">
                        <div v-for="i in 3" :key="i" class="h-32 rounded-2xl bg-slate-100 dark:bg-[#0f172a] animate-pulse relative overflow-hidden border border-slate-200 dark:border-slate-800">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 dark:via-white/5 to-transparent w-full h-full" style="animation: shimmer 1.6s infinite;"></div>
                        </div>
                    </div>

                    <!-- Empty State Placeholder -->
                    <div v-else-if="userReservations.length === 0" class="flex flex-col items-center justify-center py-16 text-center">
                        <div class="w-20 h-20 rounded-3xl bg-slate-50 dark:bg-[#0f172a]/50 text-slate-300 dark:text-slate-700 flex items-center justify-center mb-5 border border-slate-200/50 dark:border-gray-800 shadow-inner">
                            <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </div>
                        <p class="font-black text-sm text-slate-700 dark:text-gray-200 mb-2">لم تقم بـأية طلبات حجز بعد</p>
                        <p class="text-xs font-medium text-slate-400 dark:text-gray-500 max-w-[260px] leading-relaxed px-4">تصفح الخريطة الذكية حالاً وحدد المحاضر المتاحة، ثم اضغط "حجز الآن" لتبدأ قائمة استثماراتك بالظهور هنا!</p>
                    </div>

                    <!-- Luxurious Cards rendering for personal Bookings -->
                    <div v-else class="space-y-4">
                        <div v-for="res in userReservations" :key="res.id" 
                             class="group p-4.5 bg-white dark:bg-[#0f172a]/30 rounded-3xl border border-slate-200 dark:border-gray-800/80 hover:border-emerald-500/40 dark:hover:border-emerald-800/50 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col relative overflow-hidden">
                            
                            <!-- Status Left Accent Rim -->
                            <div class="absolute left-0 top-0 bottom-0 w-1.5 group-hover:w-2 transition-all" 
                                 :class="{
                                     'bg-amber-500': res.status === 'pending',
                                     'bg-emerald-500': res.status === 'active',
                                     'bg-rose-500': res.status === 'expired' || res.status === 'cancelled'
                                 }"></div>

                            <div class="flex flex-col gap-3 pl-1">
                                <!-- Card Meta Headers -->
                                <div class="flex items-start justify-between">
                                    <div>
                                        <span class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-100 dark:border-emerald-900/40 px-1.5 py-0.5 rounded mb-1.5 inline-block">📍 مخطط {{ res.plot?.gov_name || 'دُنُم' }}</span>
                                        <h6 class="font-black text-slate-900 dark:text-white text-[17px] tracking-tight">محضر رقم #{{ res.plot?.plot_number || 'N/A' }}</h6>
                                    </div>
                                    <span class="text-[9px] font-black px-2.5 py-1 rounded-full uppercase border shadow-inner whitespace-nowrap"
                                          :class="{
                                              'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-900/30': res.status === 'pending',
                                              'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-900/30': res.status === 'active',
                                              'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-900/30': res.status === 'expired' || res.status === 'cancelled'
                                          }">
                                        {{ res.status === 'pending' ? 'بانتظار المراجعة ⏳' : (res.status === 'active' ? 'تم التفعيل ✅' : 'ملغي/منتهي ❌') }}
                                    </span>
                                </div>

                                <!-- Technical Spec Matrix -->
                                <div class="grid grid-cols-2 gap-2.5 bg-slate-50/80 dark:bg-[#0f172a]/50 border border-slate-100 dark:border-slate-800/60 rounded-2xl p-3 shadow-inner">
                                    <div>
                                        <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 block tracking-wide uppercase">المساحة المصرحة</span>
                                        <span class="text-sm font-black text-slate-800 dark:text-gray-200 tracking-tight">{{ res.plot?.declared_area }} م²</span>
                                    </div>
                                    <div>
                                        <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 block tracking-wide uppercase">القيمة التقديرية</span>
                                        <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-mono leading-none inline-block tracking-tight">{{ formatCurrency(res.plot?.price) }}</span>
                                    </div>
                                </div>

                                <!-- Interactive Flying Maps Interface trigger -->
                                <div class="flex items-center justify-between pt-2.5 mt-1 border-t border-slate-100 dark:border-slate-800/60">
                                    <span class="text-[10px] font-medium text-slate-400 dark:text-slate-500 flex items-center gap-1">
                                        <svg class="w-3 h-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> 
                                        {{ res.created_at }}
                                    </span>
                                    
                                    <button v-if="res.plot?.geometry" 
                                            @click="flyToReservation(res)"
                                            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black rounded-xl shadow-lg shadow-emerald-600/10 hover:shadow-emerald-500/25 transition transform active:scale-95 flex items-center gap-1.5 cursor-pointer group-hover:-translate-y-0.5">
                                        <svg class="w-4 h-4 transform group-hover:rotate-12 transition duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                        طيران للخريطة 📍
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 🚪 Safe Exit Bottom Banner -->
                <div class="p-6 border-t border-slate-100 dark:border-slate-800/80 bg-slate-50/60 dark:bg-[#0f172a]/40 flex gap-3 items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-gray-500 leading-relaxed flex items-center gap-1 select-none">
                        🛡️ مشفر بالكامل وآمن
                    </span>
                    
                    <Link :href="route('logout')" method="post" as="button" class="px-5 py-2.5 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white text-xs font-black rounded-xl border border-rose-200/60 dark:border-rose-900/30 shadow-sm hover:shadow-rose-600/15 transition transform active:scale-95 flex items-center gap-2 cursor-pointer whitespace-nowrap">
                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                         تسجيل الخروج
                    </Link>
                </div>
            </div>
        </transition>

    </div>
</template>

<!-- Add Shimmer Animation for Premium Design -->
<style>
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
</style>

<style>
.leaflet-container { background: #0f172a !important; }
.leaflet-control-zoom { margin-bottom: 20px !important; margin-right: 15px !important; }
.leaflet-control-zoom a { background: #1e293b !important; color: #f8fafc !important; border-color: #334155 !important; box-shadow: 0 4px 12px rgba(0,0,0,0.2) !important; border-radius: 8px !important; margin-bottom: 4px !important; display: flex !important; align-items: center; justify-content: center; font-weight: bold; }
.leaflet-control-zoom a:hover { background: #334155 !important; }
.leaflet-control-attribution { background: rgba(15,23,42,0.7) !important; color: #64748b !important; font-size: 10px !important; border-radius: 4px 0 0 0; }

/* Elevation adjustments for mobile viewport bottom overlays */
@media (max-width: 768px) {
    .leaflet-bottom.leaflet-right { bottom: 38vh !important; }
    .leaflet-control-attribution { bottom: -38vh !important; } /* hide or move attribution out of viewport flow */
}

/* 3D plot effects */
.plot-shadow path  { transform: translate(5px, 5px) !important; filter: blur(4px) !important; }
.plot-glow-ring path { filter: blur(5px) !important; }
.plot-face path { filter: drop-shadow(0 4px 8px rgba(0,0,0,0.7)) !important; transition: filter 0.2s !important; }
.plot-edge path { filter: drop-shadow(0 0 3px currentColor) !important; }

.plot-label {
    font-weight: 900;
    font-size: 13px;
    white-space: nowrap;
    pointer-events: none;
    text-shadow: 0 0 8px rgba(0,0,0,1), 0 0 16px rgba(0,0,0,0.8), 0 2px 4px rgba(0,0,0,1);
    letter-spacing: 0.5px;
}
</style>
