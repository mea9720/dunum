<script setup>
import { onMounted, ref, shallowRef, computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';
import 'leaflet/dist/leaflet.css';
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css';

const props = defineProps({
    governorates: { type: Array, default: () => [] },
    preSelectedPlot: { type: Object, default: null }
});

const mapContainer = ref(null);
const map = shallowRef(null);
const drawnItems = shallowRef(null);

const currentStep = ref(1); // 1: Draw, 2: Details
const drawnArea = ref(0);

const editMode = ref(false);
const editPlotId = ref(null);

let governorateGeoData = null;
let baseLayers = {};
const mapStyle = ref('satellite');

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

// Selected governorate drives the regions list
const selectedGovernorateId = ref('');
const availableRegions = computed(() => {
    if (!selectedGovernorateId.value) return [];
    const gov = props.governorates.find(g => g.id === Number(selectedGovernorateId.value));
    return gov ? gov.regions : [];
});

// Alert users if critical specifications are still missing
const isIncomplete = computed(() => {
    return !form.governorate_id || !form.region_id || !form.price || !form.declared_area;
});

// Helper function to calculate spherical polygon area in meters
const calculateLatLngArea = (latLngs) => {
    let area = 0;
    const R = 6378137; // Earth radius
    if (latLngs.length > 2) {
        for (let i = 0; i < latLngs.length; i++) {
            const p1 = latLngs[i];
            const p2 = latLngs[(i + 1) % latLngs.length];
            area += (p2.lng - p1.lng) * Math.PI / 180 * (2 + Math.sin(p1.lat * Math.PI / 180) + Math.sin(p2.lat * Math.PI / 180));
        }
        area = area * R * R / 2.0;
    }
    return Math.abs(area);
};

const form = useForm({
    project_id: 1,
    status: 'available',
    plot_number: '',
    price: '',
    usage_type: 'سكني',
    direction: 'شرقية',
    declared_area: '',
    governorate_id: '',
    region_id: '',
    category: 'land', // 'land' or 'building'
    building_type: '', 
    images: [], // File array
    geometry: null,
});

// Auto-zoom map helper on creation mode selection
watch(selectedGovernorateId, async (newVal) => {
    if (!newVal || !map.value || !governorateGeoData) return;
    
    const govInfo = props.governorates.find(g => g.id === Number(newVal));
    if (!govInfo) return;
    
    const match = governorateGeoData.features.find(f => f.properties.name === govInfo.name);
    if (match) {
        const L = (await import('leaflet')).default;
        const tempLayer = L.geoJSON(match);
        map.value.fitBounds(tempLayer.getBounds(), { padding: [20, 20] });
    }
});

// Images and Real Estate specific reactive pipelines
const imagePreviews = ref([]);
const currentPlotImages = ref([]);

const handleImageUpload = (e) => {
    const files = Array.from(e.target.files);
    form.images = [...form.images, ...files];
    
    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = (ev) => {
            imagePreviews.value.push(ev.target.result);
        };
        reader.readAsDataURL(file);
    });
};

const removeImage = (index) => {
    form.images.splice(index, 1);
    imagePreviews.value.splice(index, 1);
};

const showToast = ref(false);
const toastConfig = ref({ message: '', type: 'success' });

const enableDrawingMode = () => {
    if (map.value && map.value.pm) {
        currentStep.value = 1; // Revert to step 1
        drawnItems.value.clearLayers(); // Wipe active visual geometry
        form.geometry = null; // Reset payload
        map.value.pm.enableDraw('Polygon'); // Trigger core draw
        triggerToast('🎯 وضع الرسم نشط: ابدأ النقر على الخريطة لتحديد الحدود', 'success');
    }
};

const clearDrawnGeometry = () => {
    triggerConfirm({
        title: 'مسح وحذف حدود المحضر',
        message: 'هل تريد بالتأكيد حذف الحدود المرسومة بالكامل لإعادة الرسم؟ لا يمكن التراجع عن عملية المسح.',
        confirmText: 'نعم، احذف وابدأ من جديد',
        cancelText: 'تراجع وإلغاء',
        confirmClass: 'bg-red-600 hover:bg-red-500 text-white shadow-red-500/20',
        action: () => {
            if (drawnItems.value) {
                drawnItems.value.clearLayers();
            }
            if (map.value && map.value.pm) {
                map.value.pm.disableDraw();
            }
            form.geometry = null;
            drawnArea.value = 0;
            form.declared_area = '';
            currentStep.value = 1;
            triggerToast('🗑️ تم حذف ومسح حدود المحضر.', 'info');
        }
    });
};

// 🚀 High-Fidelity Custom Confirmation Modals
const showConfirmModal = ref(false);
const modalConfig = ref({
    title: '',
    message: '',
    confirmText: '',
    cancelText: '',
    confirmClass: '',
    action: () => {}
});

const triggerConfirm = (config) => {
    modalConfig.value = {
        title: config.title || 'تأكيد الإجراء',
        message: config.message || 'هل أنت متأكد؟',
        confirmText: config.confirmText || 'تأكيد',
        cancelText: config.cancelText || 'إلغاء',
        confirmClass: config.confirmClass || 'bg-red-600 hover:bg-red-500 text-white shadow-red-500/20',
        action: config.action || (() => {})
    };
    showConfirmModal.value = true;
};

const executeModalAction = () => {
    if (modalConfig.value.action) modalConfig.value.action();
    showConfirmModal.value = false;
};

const triggerToast = (msg, type = 'success') => {
    toastConfig.value = { message: msg, type };
    showToast.value = true;
    setTimeout(() => { showToast.value = false; }, 4000);
};

const isDrawing = ref(true);
let existingPlotGroup = null; // track layer group

const submitPlot = () => {
    const isUpdating = editMode.value && editPlotId.value;
    
    if (isUpdating) {
        // Transform to spoof PUT using POST for multipart/form-data file support in Laravel
        form.transform((data) => ({
            ...data,
            _method: 'PUT'
        })).post(route('plots.update', { plot: editPlotId.value }), {
            onSuccess: () => {
                triggerToast('✅ تم تحديث المحضر بنجاح!');
                resetFormState();
            },
            onError: (errors) => triggerToast('❌ خطأ: ' + (errors.error || 'فشل التحديث'), 'danger')
        });
    } else {
        form.post(route('plots.store'), {
            onSuccess: () => {
                triggerToast('🚀 تم إنشاء المحضر بنجاح!');
                resetFormState();
            },
            onError: (errors) => triggerToast('❌ خطأ: ' + (errors.error || 'فشل الحفظ'), 'danger')
        });
    }
};

const deletePlot = () => {
    if (!editPlotId.value) return;
    
    triggerConfirm({
        title: 'حذف المحضر نهائياً',
        message: 'هل أنت متأكد من حذف هذا المحضر نهائياً؟ سيؤدي هذا إلى مسح كافة البيانات والمساحات والخرائط المرتبطة به من النظام ولا يمكن التراجع أبداً.',
        confirmText: 'نعم، احذف نهائياً',
        cancelText: 'تراجع وحفظ',
        confirmClass: 'bg-red-600 hover:bg-red-500 text-white shadow-red-500/20',
        action: () => {
            window.axios.delete(`/plots/${editPlotId.value}`)
                .then(() => {
                    triggerToast('🗑️ تم حذف المحضر نهائياً.', 'danger');
                    resetFormState();
                })
                .catch(err => {
                    triggerToast('⚠️ تعذر حذف المحضر.', 'danger');
                });
        }
    });
};

const resetFormState = () => {
    form.reset();
    editMode.value = false;
    editPlotId.value = null;
    drawnArea.value = 0;
    currentStep.value = 1;
    selectedGovernorateId.value = '';
    imagePreviews.value = [];
    currentPlotImages.value = [];
    drawnItems.value.clearLayers();
    loadExistingPlots();
};

const cancelDrawing = () => {
    resetFormState();
};

const loadExistingPlots = async () => {
    const L = (await import('leaflet')).default;
    try {
        if (existingPlotGroup) {
            existingPlotGroup.clearLayers();
        } else {
            existingPlotGroup = L.layerGroup().addTo(map.value);
        }
        
        const response = await fetch('/plots');
        const data = await response.json();
        
        L.geoJSON(data, {
            style: (feature) => {
                let color = '#3b82f6';
                if(feature.properties.status === 'available') color = '#22c55e';
                if(feature.properties.status === 'reserved') color = '#eab308';
                if(feature.properties.status === 'sold') color = '#ef4444';
                
                return {
                    color: color,
                    weight: 2,
                    opacity: 0.8,
                    fillColor: color,
                    fillOpacity: 0.2
                };
            },
            onEachFeature: (feature, layer) => {
                layer.bindTooltip(`محضر: ${feature.properties.plot_number}`, { 
                    permanent: true, 
                    direction: 'center', 
                    className: 'bg-transparent border-0 text-white font-bold text-shadow-sm shadow-none pointer-events-none' 
                });
                
                layer.on('mouseover', () => {
                   layer.setStyle({fillOpacity: 0.5, weight: 3});
                });
                
                layer.on('mouseout', () => {
                   layer.setStyle({fillOpacity: 0.2, weight: 2});
                });

                // Fill form when clicking existing layer
                layer.on('click', (e) => {
                    L.DomEvent.stopPropagation(e);
                    
                    // Switch into edit mode
                    editMode.value = true;
                    editPlotId.value = feature.id;
                    
                    // Populate the form values directly
                    form.plot_number = feature.properties.plot_number;
                    form.declared_area = feature.properties.declared_area;
                    form.price = feature.properties.price;
                    form.status = feature.properties.status || 'available';
                    form.usage_type = feature.properties.usage_type || 'سكني';
                    form.direction = feature.properties.direction || 'شرقية';
                    
                    form.category = feature.properties.category || 'land';
                    form.building_type = feature.properties.building_type || '';
                    form.images = []; 
                    currentPlotImages.value = feature.properties.images || [];
                    
                    selectedGovernorateId.value = feature.properties.governorate_id || '';
                    form.governorate_id = feature.properties.governorate_id || '';
                    form.region_id = feature.properties.region_id || '';
                    
                    drawnArea.value = feature.properties.calculated_area || feature.properties.declared_area;
                    form.geometry = null; // don't set geometry unless drawing new one
                    
                    currentStep.value = 2; // Reveal panel
                });
            }
        }).addTo(existingPlotGroup);
        
    } catch (error) {
        console.error("Error loading plots:", error);
    }
};

onMounted(async () => {
    const L = (await import('leaflet')).default;
    await import('@geoman-io/leaflet-geoman-free');

    // Setup map
    map.value = L.map(mapContainer.value, {
        zoomControl: false
    }).setView([34.8021, 38.9968], 7); // Initial View: Syria

    // Pre-fetch boundaries for automatic zooming during editor work
    fetch('/data/syria_governorates.geojson')
        .then(r => r.json())
        .then(data => { governorateGeoData = data; })
        .catch(e => console.warn("Boundaries fetch fail, skipping auto-zoom."));

    // Setup both layer types for toggling
    baseLayers.satellite = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains:['mt0','mt1','mt2','mt3']
    });

    baseLayers.dark = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; CartoDB',
        subdomains: 'abcd',
        maxZoom: 20
    });

    // Set default
    baseLayers.satellite.addTo(map.value);

    drawnItems.value = new L.FeatureGroup();
    map.value.addLayer(drawnItems.value);

    // Setup Geoman controls with custom Arabic language and styling
    map.value.pm.setLang('en'); // We can customize translation manually if needed
    // Enable high-fidelity vertex snapping to existing layers for flawless boundary matching like a puzzle!
    map.value.pm.setGlobalOptions({
        snappable: true,
        snapDistance: 20,
        allowSelfIntersection: false,
        templineStyle: { color: '#10b981', dashArray: '5, 5', weight: 2 },
        hintlineStyle: { color: '#10b981', dashArray: '5, 5', opacity: 0.6 }
    });

    // Handle polygon creation
    map.value.on('pm:create', (e) => {
        const layer = e.layer;
        const geojson = layer.toGeoJSON();
        
        try {
            // Pull actual ring coords
            const rings = layer.getLatLngs()[0];
            const calculated = calculateLatLngArea(rings);
            drawnArea.value = calculated.toFixed(2);
            form.declared_area = calculated.toFixed(2);
        } catch (err) {
            console.error("Area calculation error:", err);
            form.declared_area = 0;
        }
        
        form.geometry = JSON.stringify(geojson.geometry);
        currentStep.value = 2; 
        drawnItems.value.addLayer(layer);
    });
    
    // Trigger existing plots render on initialization
    await loadExistingPlots();

    // CRITICAL: Handle pre-selected plot auto-focus and edit mode activation immediately
    if (props.preSelectedPlot) {
        const activeP = props.preSelectedPlot;
        editMode.value = true;
        editPlotId.value = activeP.id;

        // Map data to form instantly
        form.plot_number = activeP.plot_number;
        form.declared_area = activeP.declared_area;
        form.price = activeP.price;
        form.status = activeP.status;
        form.usage_type = activeP.usage_type;
        form.direction = activeP.direction;
        form.category = activeP.category || 'land';
        form.building_type = activeP.building_type || '';
        form.images = [];
        currentPlotImages.value = activeP.images || [];
        selectedGovernorateId.value = activeP.governorate_id || '';
        form.governorate_id = activeP.governorate_id || '';
        form.region_id = activeP.region_id || '';
        drawnArea.value = activeP.calculated_area || activeP.declared_area;
        currentStep.value = 2; // Advance logic panel to configurations

        // Spatial Positioning Auto-Cascade
        try {
            if (activeP.geometry) {
                const geomJson = typeof activeP.geometry === 'string' ? JSON.parse(activeP.geometry) : activeP.geometry;
                
                // 1. Add directly to main drawn layer to render visually as ACTIVE polygon
                const L = (await import('leaflet')).default;
                const editLayer = L.geoJSON(geomJson, {
                    style: { color: '#10b981', weight: 3, fillOpacity: 0.4, dashArray: '5, 5' }
                });
                editLayer.addTo(drawnItems.value); // Render visible boundary instantly!

                // 2. Set accurate geometry string in the form natively!
                form.geometry = JSON.stringify(geomJson); 
                
                // 3. Auto focus visual viewport
                map.value.fitBounds(editLayer.getBounds(), { padding: [100, 100], maxZoom: 18 });
            }
        } catch (ex) {
            console.warn("Failed to decode preSelectedPlot geometry logic:", ex);
        }
    } else {
        // ⚡ UX ENHANCEMENT: Automatically fire drawing mode instantly for zero-friction onboarding!
        setTimeout(() => {
            if (map.value && map.value.pm && !map.value.pm.globalDrawModeEnabled()) {
                map.value.pm.enableDraw('Polygon');
            }
        }, 800);
    }
});
</script>

<template>
    <Head title="لوحة التحكم - رسم المحاضر" />

    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <!-- Main Viewport Container -->
        <main class="flex-1 flex flex-col relative z-10 h-screen overflow-hidden">
            
            <AdminHeader :title="editMode ? 'تعديل بيانات المحضر' : 'رسم المحاضر'" 
                         :subtitle="editMode ? 'تحديث البيانات الهندسية والسعرية والحدود' : 'رسم وتحديد حدود المحاضر العقارية هندسياً عبر الخريطة'" 
                         icon="map" />

            <!-- Split Screen Canvas -->
            <div class="flex-1 flex flex-col lg:flex-row gap-6 p-6 overflow-hidden bg-slate-50 dark:bg-[#0f172a] transition-colors duration-300">
                
                <!-- [SIDE 1] The Interactive Geospatial Map -->
                <div class="flex-1 relative rounded-3xl overflow-hidden border border-slate-200 dark:border-gray-800 shadow-xl dark:shadow-2xl bg-white dark:bg-[#1e293b] flex flex-col transition-all duration-300">
                    
                    <!-- Premium Map Header Control Bar (Outside Map Frame) -->
                    <div class="px-6 py-3 bg-slate-50/80 dark:bg-[#1e293b]/80 border-b border-slate-100 dark:border-gray-800 flex items-center justify-between shrink-0 transition-all z-20 backdrop-blur-md">
                        <!-- Right Side: Drawing/Logic Step Context -->
                        <div class="flex items-center gap-3">
                            <div class="flex items-center px-3 py-1.5 gap-2 rounded-xl border bg-white dark:bg-[#0f172a] shadow-sm transition-all" 
                                 :class="currentStep === 1 ? 'border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400 font-black ring-2 ring-emerald-500/10' : 'border-slate-200 dark:border-gray-700 text-slate-400 dark:text-gray-500 opacity-60'">
                                <span class="w-5 h-5 rounded-lg flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-gray-300 text-xs font-black leading-none" :class="{'!bg-emerald-500 !text-white': currentStep === 1}">١</span>
                                <span class="text-xs font-bold">رسم الحدود</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-300 dark:text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"></path></svg>
                            <div class="flex items-center px-3 py-1.5 gap-2 rounded-xl border bg-white dark:bg-[#0f172a] shadow-sm transition-all" 
                                 :class="currentStep === 2 ? 'border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400 font-black ring-2 ring-emerald-500/10' : 'border-slate-200 dark:border-gray-700 text-slate-400 dark:text-gray-500 opacity-60'">
                                <span class="w-5 h-5 rounded-lg flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-gray-300 text-xs font-black leading-none" :class="{'!bg-emerald-500 !text-white': currentStep === 2}">٢</span>
                                <span class="text-xs font-bold">مواصفات المحضر</span>
                            </div>
                        </div>

                        <!-- Left Side: Precision Control Tools requested by USER -->
                        <div class="flex items-center gap-2">
                            <button type="button" @click="enableDrawingMode"
                                    class="px-4 py-2 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-500 text-white border border-emerald-500/20 shadow-md flex items-center gap-2 transition active:scale-95 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                إضافة حدود
                            </button>
                            <button type="button" @click="clearDrawnGeometry"
                                    class="px-4 py-2 rounded-xl text-xs font-black bg-white dark:bg-red-500/10 hover:bg-red-50 dark:hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-slate-200 dark:border-red-500/30 shadow-sm flex items-center gap-2 transition active:scale-95 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                حذف الحدود
                            </button>
                        </div>
                    </div>

                    <!-- Live Interactive Drawing Guide Banner -->
                    <transition 
                        enter-active-class="transition ease-out duration-500 transform" 
                        enter-from-class="-translate-y-12 opacity-0 scale-95" 
                        enter-to-class="translate-y-0 opacity-100 scale-100"
                        leave-active-class="transition ease-in duration-300 transform" 
                        leave-from-class="translate-y-0 opacity-100 scale-100"
                        leave-to-class="-translate-y-12 opacity-0 scale-95">
                        
                        <div v-if="currentStep === 1 && !editMode && !form.geometry" 
                             class="absolute top-20 left-1/2 -translate-x-1/2 z-[1000] w-[90%] max-w-md bg-emerald-900/90 backdrop-blur-md border border-emerald-500/30 text-white p-4 rounded-2xl shadow-2xl flex items-center gap-4 transition-all pointer-events-none select-none">
                            
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 flex items-center justify-center flex-shrink-0 text-emerald-300 animate-pulse border border-emerald-500/20">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h5 class="text-[13px] font-black text-white flex items-center gap-1.5">
                                    <span>وضع رسم المحضر نشط</span>
                                    <span class="inline-flex w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                </h5>
                                <p class="text-[10px] font-bold text-emerald-200/80 leading-relaxed mt-0.5">انقر على الخريطة لتحديد زوايا الأرض. عُد وانقر على النقطة الأولى مجدداً لإغلاق الشكل وتثبيته.</p>
                            </div>
                        </div>
                    </transition>

                    <!-- Core Leaflet Render target -->
                    <div ref="mapContainer" class="flex-1 w-full h-full z-0 bg-slate-200 dark:bg-[#0f172a]"></div>

                    <!-- Aesthetic Map Style Toggle Overlay -->
                    <div class="absolute bottom-6 left-6 z-[1000]">
                        <button @click="toggleMapStyle"
                                class="group flex items-center gap-3 bg-white/90 dark:bg-[#1e293b]/90 backdrop-blur-xl hover:bg-white dark:hover:bg-[#1e293b] text-slate-800 dark:text-white font-bold px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-gray-700 shadow-xl transition-all active:scale-95">
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center bg-slate-100 dark:bg-gray-800 border border-slate-200 dark:border-gray-700 transition-colors group-hover:border-emerald-500/50">
                                <svg v-if="mapStyle === 'satellite'" class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <svg v-else class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                            </div>
                            <span class="text-xs font-black tracking-wide">{{ mapStyle === 'satellite' ? 'تفعيل الوضع الداكن' : 'تفعيل القمر الصناعي' }}</span>
                        </button>
                    </div>
                    
                </div>

                <!-- [SIDE 2] Smart Properties Configurator -->
                <div class="w-full lg:w-[380px] xl:w-[420px] h-full flex flex-col bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 rounded-3xl shadow-lg dark:shadow-2xl overflow-hidden transition-all duration-300">
                    
                    <!-- Panel Banner -->
                    <div class="p-6 border-b border-slate-100 dark:border-gray-800 bg-white dark:bg-[#1e293b] flex justify-between items-center relative shrink-0">
                        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-l from-emerald-500 to-emerald-300"></div>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white leading-none mb-1">
                                {{ editMode ? 'تحديث المواصفات' : 'مواصفات المحضر' }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-gray-400">أكمل تفاصيل المحضر لربطه بالخريطة.</p>
                        </div>
                        <div v-if="editMode" class="flex items-center gap-1 px-3 py-1.5 bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 text-[10px] font-black border border-amber-200 dark:border-amber-500/20 rounded-xl uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 bg-current rounded-full"></span> تعديل
                        </div>
                    </div>
                    
                    <!-- Form Body: Scrollable Content Area -->
                    <form @submit.prevent="submitPlot" class="flex-1 flex flex-col overflow-hidden">
                        <div class="flex-1 overflow-y-auto p-6 space-y-6 custom-scrollbar">
                            
                            <!-- Smart Specifications Alert Banner -->
                            <transition
                                enter-active-class="transition duration-300 ease-out"
                                enter-from-class="opacity-0 -translate-y-2"
                                enter-to-class="opacity-100 translate-y-0"
                                leave-active-class="transition duration-200 ease-in"
                                leave-from-class="opacity-100 translate-y-0"
                                leave-to-class="opacity-0 -translate-y-2">
                                
                                <div v-if="isIncomplete" 
                                     class="p-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-2xl flex gap-3 transition-all duration-300">
                                    <div class="flex-shrink-0 text-amber-600 dark:text-amber-400 mt-0.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    </div>
                                    <div class="flex flex-col gap-0.5 leading-relaxed">
                                        <span class="text-xs font-black text-amber-800 dark:text-amber-300">مواصفات غير مكتملة للمحضر</span>
                                        <span class="text-[10px] font-bold text-amber-700 dark:text-amber-400/80">يرجى ملء بيانات المحافظة، المنطقة، وسعر المتر المربع لضمان دقة فلترة المحاضر وظهورها الصحيح في تحليلات العملاء العامة.</span>
                                    </div>
                                </div>
                            </transition>
                            
                            <!-- Property Classification Segment -->
                            <div class="space-y-3 animate-fade-in">
                                <h4 class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest flex items-center gap-2 mb-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                    تصنيف المحضر العقاري
                                </h4>
                                
                                <div class="grid grid-cols-2 gap-3 p-1 bg-slate-100 dark:bg-slate-800/50 rounded-2xl">
                                    <button type="button" @click="form.category = 'land'; form.building_type = ''"
                                            class="flex items-center justify-center gap-2 py-2.5 rounded-xl text-xs font-black transition-all duration-300 active:scale-95"
                                            :class="form.category === 'land' ? 'bg-white dark:bg-[#0f172a] text-emerald-600 dark:text-emerald-400 shadow-sm border border-slate-200 dark:border-gray-700' : 'text-slate-500 hover:text-slate-700 dark:text-gray-400 dark:hover:text-white'">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                        أرض فضاء
                                    </button>
                                    <button type="button" @click="form.category = 'building'"
                                            class="flex items-center justify-center gap-2 py-2.5 rounded-xl text-xs font-black transition-all duration-300 active:scale-95"
                                            :class="form.category === 'building' ? 'bg-white dark:bg-[#0f172a] text-emerald-600 dark:text-emerald-400 shadow-sm border border-slate-200 dark:border-gray-700' : 'text-slate-500 hover:text-slate-700 dark:text-gray-400 dark:hover:text-white'">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                        عقار / بناء قائم
                                    </button>
                                </div>

                                <!-- Real Estate Type Dropdown (Conditional) -->
                                <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
                                    <div v-if="form.category === 'building'" class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">نوع العقار</label>
                                        <div class="relative">
                                            <select v-model="form.building_type" required
                                                    class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 appearance-none transition-all">
                                                <option value="">اختر النوع</option>
                                                <option value="بيت">بيت مستقل</option>
                                                <option value="شقة">شقة سكنية</option>
                                                <option value="محل">محل تجاري</option>
                                                <option value="معمل">معمل / مصنع</option>
                                                <option value="مكتب">مكتب إداري</option>
                                                <option value="فيلا">فيلا فاخرة</option>
                                                <option value="مستودع">مستودع / هنجر</option>
                                            </select>
                                            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-slate-400"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg></div>
                                        </div>
                                    </div>
                                </transition>
                            </div>

                            <!-- Separation divider -->
                            <div class="h-px bg-slate-100 dark:bg-gray-800 animate-fade-in"></div>

                            <!-- Geographical Selection Segment -->
                            <div class="space-y-3">
                                <h4 class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest flex items-center gap-2 mb-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                    النطاق الإداري
                                </h4>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">المحافظة</label>
                                        <div class="relative">
                                            <select v-model="selectedGovernorateId" @change="form.governorate_id = selectedGovernorateId; form.region_id = null" 
                                                    class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 appearance-none transition-all"
                                                    required>
                                                <option value="">اختر</option>
                                                <option v-for="gov in governorates" :key="gov.id" :value="gov.id">{{ gov.name }}</option>
                                            </select>
                                            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-slate-400"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg></div>
                                        </div>
                                        <p v-if="form.errors.governorate_id" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.governorate_id }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">المنطقة</label>
                                        <div class="relative">
                                            <select v-model="form.region_id" :disabled="!selectedGovernorateId" 
                                                    class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 appearance-none transition-all disabled:opacity-40"
                                                    required>
                                                <option value="">اختر</option>
                                                <option v-for="region in availableRegions" :key="region.id" :value="region.id">{{ region.name }}</option>
                                            </select>
                                            <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-slate-400"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg></div>
                                        </div>
                                        <p v-if="form.errors.region_id" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.region_id }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="h-px bg-slate-100 dark:bg-gray-800"></div>

                            <!-- Financial and Meta Segment -->
                            <div class="space-y-4">
                                <h4 class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest flex items-center gap-2 mb-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    بيانات المحضر الفنية
                                </h4>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">رقم المحضر</label>
                                        <input v-model="form.plot_number" type="text" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all" placeholder="مثال: 154" required>
                                        <p v-if="form.errors.plot_number" class="text-red-500 text-[10px] font-bold">{{ form.errors.plot_number }}</p>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">حالة العرض</label>
                                        <select v-model="form.status" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all">
                                            <option value="available">متاح</option>
                                            <option value="reserved">محجوز</option>
                                            <option value="sold">مباع</option>
                                            <option value="draft">مسودة</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">المساحة المسجلة (م²)</label>
                                        <input v-model="form.declared_area" type="number" step="0.01" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all" placeholder="0.00" required>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">سعر المتر المربع ({{ $page.props.settings.default_currency === 'SYP' ? 'ل.س' : '$' }})</label>
                                        <input v-model="form.price" type="number" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all" placeholder="0.00" required>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">نوع الاستخدام</label>
                                        <select v-model="form.usage_type" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all">
                                            <option value="سكني">سكني</option>
                                            <option value="تجاري">تجاري</option>
                                            <option value="زراعي">زراعي</option>
                                            <option value="صناعي">صناعي</option>
                                        </select>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-xs font-bold text-slate-700 dark:text-gray-300">الاتجاه / الواجهة</label>
                                        <select v-model="form.direction" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-xl px-4 py-3 text-slate-900 dark:text-white text-sm font-black focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all">
                                            <option value="شرقية">شرقية</option>
                                            <option value="غربية">غربية</option>
                                            <option value="شمالية">شمالية</option>
                                            <option value="جنوبية">جنوبية</option>
                                            <option value="زاوية">زاوية</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="h-px bg-slate-100 dark:bg-gray-800 animate-fade-in" v-if="form.category === 'building'"></div>

                            <!-- Image Upload & Gallery Segment (Conditional for building) -->
                            <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
                                <div v-if="form.category === 'building'" class="space-y-3 animate-fade-in">
                                    <h4 class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest flex items-center gap-2 mb-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        صور وتفاصيل العقار
                                    </h4>
                                    
                                    <!-- Dropzone Area -->
                                    <label class="flex flex-col items-center justify-center w-full h-28 px-4 border-2 border-dashed border-slate-200 dark:border-gray-700 hover:border-emerald-500 dark:hover:border-emerald-500/50 bg-slate-50/50 dark:bg-[#0f172a]/50 rounded-2xl cursor-pointer group transition-all duration-300">
                                        <div class="flex flex-col items-center justify-center pt-4 pb-4 text-center">
                                            <div class="p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-gray-400 group-hover:bg-emerald-50 dark:group-hover:bg-emerald-500/10 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-all mb-2">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                            </div>
                                            <p class="text-xs font-black text-slate-700 dark:text-gray-300 mb-0.5">اضغط لرفع صور العقار</p>
                                            <p class="text-[9px] font-bold text-slate-400 dark:text-gray-500">حتى 5 ميغابايت للملف</p>
                                        </div>
                                        <input type="file" class="hidden" multiple accept="image/*" @change="handleImageUpload" />
                                    </label>

                                    <!-- Selected Images Mini Preview Grid -->
                                    <div v-if="imagePreviews.length > 0" class="grid grid-cols-3 gap-2 mt-2">
                                        <div v-for="(p, i) in imagePreviews" :key="i" class="relative aspect-square rounded-xl overflow-hidden border border-slate-200 dark:border-gray-700 shadow-sm group">
                                            <img :src="p" class="w-full h-full object-cover" />
                                            <button type="button" @click="removeImage(i)" class="absolute top-1 right-1 w-5 h-5 bg-red-600 hover:bg-red-500 text-white flex items-center justify-center rounded-md shadow-lg transition active:scale-90 opacity-90 group-hover:opacity-100">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <!-- Backend Existent Images Grid -->
                                    <div v-if="editMode && currentPlotImages.length > 0" class="space-y-2 mt-2 border-t border-slate-100 dark:border-gray-800 pt-3">
                                        <span class="text-[9px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            الصور الحالية المخزنة 
                                        </span>
                                        <div class="grid grid-cols-3 gap-2">
                                            <div v-for="(img, idx) in currentPlotImages" :key="idx" class="relative aspect-square rounded-xl overflow-hidden border border-slate-200 dark:border-gray-700/50">
                                                <img :src="img" class="w-full h-full object-cover" />
                                            </div>
                                        </div>
                                        <p class="text-[9px] font-bold text-slate-400 dark:text-gray-500">رفع صور جديدة سيستبدل هذه المجموعة.</p>
                                    </div>
                                </div>
                            </transition>

                            <!-- Geometry State Warning Block -->
                            <div v-if="!editMode && !form.geometry" class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/50 rounded-2xl flex items-start gap-3 animate-pulse transition-all duration-500">
                                <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <p class="text-xs font-bold text-amber-800 dark:text-amber-300 leading-relaxed">لم يتم تحديد حدود المحضر هندسياً. استخدم أيقونة المضلع على الخريطة لرسم الحدود قبل المتابعة.</p>
                            </div>

                        </div>

                        <!-- Action Bar: Sticky Bottom -->
                        <div class="p-6 bg-slate-50 dark:bg-[#0f172a]/30 border-t border-slate-100 dark:border-gray-800 shrink-0">
                            <div class="flex gap-3">
                                <template v-if="editMode">
                                    <button type="button" @click="deletePlot" 
                                            class="flex-1 py-3.5 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 font-black text-sm rounded-xl border border-red-100 dark:border-red-900/30 hover:bg-red-100 dark:hover:bg-red-900/40 transition active:scale-95">
                                        حذف
                                    </button>
                                    <button type="submit" :disabled="form.processing" 
                                            class="flex-[2.5] py-3.5 bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-black text-sm rounded-xl shadow-lg shadow-emerald-500/20 transition active:scale-95">
                                        {{ form.processing ? 'جاري الحفظ...' : 'تحديث المحضر' }}
                                    </button>
                                </template>
                                <template v-else>
                                    <button type="button" @click="cancelDrawing" 
                                            class="flex-1 py-3.5 bg-slate-100 dark:bg-[#1e293b] text-slate-600 dark:text-gray-400 font-bold text-sm rounded-xl border border-slate-200 dark:border-gray-700 hover:bg-slate-200 dark:hover:bg-gray-700 transition active:scale-95">
                                        إلغاء
                                    </button>
                                    <button type="submit" :disabled="form.processing || !form.geometry" 
                                            class="flex-[2.5] py-3.5 bg-gradient-to-r from-emerald-600 to-green-500 hover:from-emerald-500 hover:to-green-400 disabled:opacity-50 disabled:cursor-not-allowed text-white font-black text-sm rounded-xl shadow-lg shadow-emerald-500/30 transition transform active:scale-[0.98] flex items-center justify-center gap-2">
                                        <svg v-if="form.processing" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" viewBox="0 0 24 24"></svg>
                                        <span>{{ form.processing ? 'جاري التثبيت...' : 'تثبيت المحضر' }}</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </main>

        <!-- Premium Glassmorphic Confirmation Modal Overlay -->
        <transition 
            enter-active-class="transition ease-out duration-300" 
            enter-from-class="opacity-0" 
            enter-to-class="opacity-100" 
            leave-active-class="transition ease-in duration-200" 
            leave-from-class="opacity-100" 
            leave-to-class="opacity-0">
            
            <div v-if="showConfirmModal" class="fixed inset-0 z-[15000] bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
                
                <transition 
                    enter-active-class="transition ease-out duration-300 delay-75 transform" 
                    enter-from-class="scale-90 translate-y-8 opacity-0" 
                    enter-to-class="scale-100 translate-y-0 opacity-100" 
                    leave-active-class="transition ease-in duration-200 transform" 
                    leave-from-class="scale-100 translate-y-0 opacity-100" 
                    leave-to-class="scale-95 translate-y-4 opacity-0">
                    
                    <div class="w-full max-w-md bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700/60 rounded-3xl shadow-2xl overflow-hidden transform transition-all duration-300">
                        <!-- Gradient Top Border Indicator -->
                        <div class="h-1.5 w-full bg-gradient-to-r from-red-500 via-amber-500 to-red-600"></div>
                        
                        <div class="p-6 sm:p-8 flex flex-col items-center text-center">
                            <!-- Alert Visual Icon -->
                            <div class="w-16 h-16 rounded-2xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 border border-red-100 dark:border-red-900/20">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </div>
                            
                            <!-- Title & Text content -->
                            <h3 class="text-lg font-black text-slate-900 dark:text-white leading-snug mb-2">{{ modalConfig.title }}</h3>
                            <p class="text-sm font-bold text-slate-500 dark:text-gray-400 leading-relaxed px-2">{{ modalConfig.message }}</p>
                        </div>
                        
                        <!-- Actions Button Tray -->
                        <div class="px-6 py-5 bg-slate-50 dark:bg-[#0f172a]/40 border-t border-slate-100 dark:border-gray-800/60 flex flex-row-reverse gap-3">
                            <button type="button" @click="executeModalAction"
                                    class="flex-1 px-4 py-3 text-xs font-black rounded-xl shadow-md transition-all transform active:scale-[0.97]"
                                    :class="modalConfig.confirmClass">
                                {{ modalConfig.confirmText }}
                            </button>
                            <button type="button" @click="showConfirmModal = false"
                                    class="flex-1 px-4 py-3 text-xs font-black text-slate-600 dark:text-gray-400 bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition active:scale-[0.97]">
                                {{ modalConfig.cancelText }}
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </transition>

        <!-- Dynamic High Fidelity Notifications Toast -->
        <transition 
            enter-active-class="transition ease-out duration-300 transform" 
            enter-from-class="translate-y-4 opacity-0 scale-95" 
            enter-to-class="translate-y-0 opacity-100 scale-100" 
            leave-active-class="transition ease-in duration-200" 
            leave-from-class="opacity-100 scale-100" 
            leave-to-class="opacity-0 scale-95">
            <div v-if="showToast" class="fixed top-6 left-1/2 -translate-x-1/2 z-[9999] px-6 py-3.5 rounded-2xl shadow-2xl flex items-center gap-3 border font-black tracking-wide transition-all"
                 :class="toastConfig.type === 'danger' ? 'bg-red-600 text-white border-red-400 shadow-red-600/20' : 'bg-emerald-600 text-white border-emerald-400 shadow-emerald-600/20'">
                <span class="text-sm">{{ toastConfig.message }}</span>
            </div>
        </transition>
    </div>
</template>

<style>
/* Map Container Overrides for Aesthetic Dark Transitions */
.leaflet-container {
    background-color: transparent !important;
    font-family: inherit !important;
}
/* Leaflet Control Panel Reskin */
.leaflet-bar {
    border: none !important;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
    border-radius: 12px !important;
    overflow: hidden;
}
.leaflet-bar a {
    background-color: #ffffff !important;
    color: #334155 !important;
    border-bottom: 1px solid #f1f5f9 !important;
    width: 36px !important;
    height: 36px !important;
    line-height: 36px !important;
    transition: all 0.2s ease;
}
.dark .leaflet-bar a {
    background-color: #1e293b !important;
    color: #cbd5e1 !important;
    border-bottom: 1px solid #334155 !important;
}
.leaflet-bar a:hover {
    background-color: #f8fafc !important;
    color: #059669 !important;
}
.dark .leaflet-bar a:hover {
    background-color: #334155 !important;
    color: #10b981 !important;
}
/* Custom Scrollbar */
.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
.dark .custom-scrollbar::-webkit-scrollbar-thumb {
    background: #334155;
}
</style>
