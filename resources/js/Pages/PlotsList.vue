<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, watch } from 'vue';
import debounce from 'lodash/debounce';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';

const props = defineProps({
    plots: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');

// Debounced Inertia reload upon typing
watch(search, debounce((q) => {
    router.get(route('plots.indexAdmin'), { search: q }, {
        preserveState: true,
        replace: true
    });
}, 400));

const formatCurrency = (v) => {
    if (!v) return '-';
    return new Intl.NumberFormat('en-US', {
        style: 'currency', currency: 'USD', maximumFractionDigits: 0
    }).format(v);
};

const showToast = ref(false);
const toastConfig = ref({ message: '', type: 'success' });

const triggerToast = (msg, type = 'success') => {
    toastConfig.value = { message: msg, type };
    showToast.value = true;
    setTimeout(() => { showToast.value = false; }, 4000);
};

// Custom Dropdown Logic
const activeDropdownId = ref(null);
const toggleDropdown = (id) => {
    activeDropdownId.value = activeDropdownId.value === id ? null : id;
};
const handleStatusSelect = (plotId, newStatus) => {
    activeDropdownId.value = null;
    updateStatus(plotId, newStatus);
};

const closeAllDropdowns = () => {
    activeDropdownId.value = null;
};

onMounted(() => {
    document.addEventListener('click', closeAllDropdowns);
});

onUnmounted(() => {
    document.removeEventListener('click', closeAllDropdowns);
});

// ─── Confirmation Modal State ─────────────────────────────
const showDeleteModal = ref(false);
const targetPlotId = ref(null);

const confirmDelete = (plotId) => {
    targetPlotId.value = plotId;
    showDeleteModal.value = true;
};

const updateStatus = (plotId, newStatus) => {
    router.put(route('plots.update', { plot: plotId }), { status: newStatus }, {
        preserveScroll: true,
        onSuccess: () => triggerToast('✅ تم تحديث حالة المحضر بنجاح')
    });
};

const deletePlot = () => {
    if (!targetPlotId.value) return;
    const plotId = targetPlotId.value;
    showDeleteModal.value = false; 
    
    router.delete(route('plots.destroy', { plot: plotId }), {
        preserveScroll: true,
        onSuccess: () => {
            triggerToast('🗑️ تم حذف المحضر بنجاح!', 'danger');
            targetPlotId.value = null;
        },
        onError: () => {
            triggerToast('⚠️ فشل الحذف، حدث خطأ ما', 'danger');
            targetPlotId.value = null;
        }
    });
};
</script>

<template>
    <Head title="إدارة المحاضر" />

    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <!-- Main App Viewport -->
        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scroll">
            
            <!-- Admin Reusable Header -->
            <AdminHeader title="قائمة المحاضر" subtitle="إدارة وتعديل ومراقبة المخططات السكنية والتجارية" icon="list" />

            <div class="p-8 space-y-6">

                <!-- Controls Row -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex flex-1 items-center gap-4 w-full max-w-lg">
                        <!-- Enhanced Smart Search -->
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3.5 pointer-events-none">
                                <svg class="w-4.5 h-4.5 text-slate-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input v-model="search" type="text" placeholder="ابحث برقم المحضر، المنطقة، أو المحافظة..." 
                                   class="w-full pr-11 pl-4 py-2.5 bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 focus:border-emerald-500 dark:focus:border-emerald-500 rounded-xl text-sm font-bold shadow-sm outline-none transition-all focus:ring-4 focus:ring-emerald-500/10 dark:text-white placeholder-slate-400 dark:placeholder-gray-500">
                        </div>
                        
                        <span class="hidden md:inline-block px-3 py-2 rounded-lg bg-slate-100 dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 text-xs font-black text-slate-500 dark:text-gray-400 whitespace-nowrap">
                            العدد: {{ plots.total }}
                        </span>
                    </div>

                    <a :href="route('map.editor')" class="px-5 py-2.5 bg-gradient-to-br from-emerald-600 to-green-600 hover:from-emerald-500 hover:to-green-500 text-white text-sm font-black rounded-xl shadow-lg shadow-emerald-500/20 transition transform hover:scale-[1.02] active:scale-[0.98] flex items-center gap-2 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        إضافة محضر جديد
                    </a>
                </div>
                
                <!-- Standardized Dynamic Light/Dark Table Grid -->
                <div class="overflow-x-visible pb-4">
                    <table class="w-full text-right text-sm border-separate border-spacing-y-3">
                        <thead>
                            <tr class="text-slate-500 dark:text-slate-400">
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest w-16 opacity-70">ID</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest">تفاصيل المحضر</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest">الموقع الجغرافي</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest">المساحة</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest">القيمة المالية</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest">الحالة</th>
                                <th class="px-6 py-2 font-bold uppercase text-xs tracking-widest text-center">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="plot in plots.data" :key="plot.id" 
                                class="group relative bg-white dark:bg-[#1e293b] hover:bg-slate-50 dark:hover:bg-[#233147] transition-all duration-300 shadow-sm dark:shadow-lg border border-slate-100 dark:border-gray-800 rounded-2xl"
                                :class="activeDropdownId === plot.id ? 'z-[100]' : 'z-10'">
                                
                                <td class="px-6 py-5 text-slate-400 dark:text-gray-500 font-mono first:rounded-r-2xl">#{{ plot.id }}</td>
                                <td class="px-6 py-4">
                                    <div class="font-black text-slate-900 dark:text-white text-base">محضر {{ plot.plot_number }}</div>
                                    <div class="text-xs text-slate-500 dark:text-gray-400 mt-0.5 font-medium">{{ plot.usage_type }} | {{ plot.direction }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-slate-800 dark:text-gray-200 font-bold">{{ plot.governorate ? plot.governorate.name : 'غير محدد' }}</span>
                                        <span class="text-xs text-slate-500 dark:text-gray-400">{{ plot.region ? plot.region.name : '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-bold text-slate-600 dark:text-gray-300">{{ plot.calculated_area || plot.declared_area }} م²</td>
                                <td class="px-6 py-4 font-black text-emerald-600 dark:text-emerald-400 text-base">{{ formatCurrency(plot.price) }}</td>
                                <td class="px-6 py-4">
                                    <!-- Custom Premium Dropdown -->
                                    <div class="relative">
                                        <button 
                                            @click.stop="toggleDropdown(plot.id)"
                                            class="flex items-center justify-between w-full border rounded-lg px-3 py-1.5 text-xs font-black transition min-w-[100px]"
                                            :class="{
                                                'text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/5 hover:bg-emerald-100 dark:hover:bg-emerald-500/10': plot.status === 'available',
                                                'text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/5 hover:bg-amber-100 dark:hover:bg-amber-500/10': plot.status === 'reserved',
                                                'text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/5 hover:bg-rose-100 dark:hover:bg-rose-500/10': plot.status === 'sold',
                                                'text-slate-600 dark:text-gray-400 border-slate-200 dark:border-gray-700 bg-slate-100 dark:bg-gray-800/50 hover:bg-slate-200 dark:hover:bg-gray-700/50': plot.status === 'draft'
                                            }"
                                        >
                                            <span class="flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full" :class="{
                                                    'bg-emerald-500': plot.status === 'available',
                                                    'bg-amber-500': plot.status === 'reserved',
                                                    'bg-rose-500': plot.status === 'sold',
                                                    'bg-slate-400': plot.status === 'draft'
                                                }"></span>
                                                {{ plot.status === 'available' ? 'متاح' : plot.status === 'reserved' ? 'محجوز' : plot.status === 'sold' ? 'مباع' : 'مسودة' }}
                                            </span>
                                            <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                                        </button>

                                        <!-- Absolute Dropdown Menu -->
                                        <div v-if="activeDropdownId === plot.id" class="absolute right-0 z-[110] mt-1.5 w-32 origin-top-right rounded-xl bg-white dark:bg-[#1e293b] shadow-2xl border border-slate-200 dark:border-gray-700 overflow-hidden backdrop-blur-md focus:outline-none transition-all">
                                            <div class="p-1 flex flex-col gap-0.5">
                                                <button @click="handleStatusSelect(plot.id, 'available')" class="flex items-center gap-2 w-full text-right px-3 py-2 text-xs font-bold rounded-lg text-slate-700 dark:text-gray-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> متاح
                                                </button>
                                                <button @click="handleStatusSelect(plot.id, 'reserved')" class="flex items-center gap-2 w-full text-right px-3 py-2 text-xs font-bold rounded-lg text-slate-700 dark:text-gray-300 hover:bg-amber-50 dark:hover:bg-amber-500/10 hover:text-amber-600 dark:hover:text-amber-400 transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> محجوز
                                                </button>
                                                <button @click="handleStatusSelect(plot.id, 'sold')" class="flex items-center gap-2 w-full text-right px-3 py-2 text-xs font-bold rounded-lg text-slate-700 dark:text-gray-300 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400 transition">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> مباع
                                                </button>
                                                <button @click="handleStatusSelect(plot.id, 'draft')" class="flex items-center gap-2 w-full text-right px-3 py-2 text-xs font-bold rounded-lg text-slate-500 dark:text-gray-400 hover:bg-slate-100 dark:hover:bg-gray-700 hover:text-slate-900 dark:hover:text-white transition border-t border-slate-100 dark:border-gray-800/50 mt-0.5 pt-1.5">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> مسودة
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 last:rounded-l-2xl">
                                    <div class="flex justify-center gap-2">
                                        <a :href="route('map.editor', { plot_id: plot.id })" class="p-2 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white rounded-xl border border-blue-200 dark:border-blue-500/20 shadow-sm transition flex items-center" title="تعديل الموقع">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                                        </a>
                                        
                                        <button @click="confirmDelete(plot.id)" class="p-2 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white rounded-xl border border-rose-200 dark:border-rose-500/20 shadow-sm transition flex items-center" title="حذف نهائي">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="plots.data.length === 0">
                                <td colspan="7" class="px-6 py-16 text-center bg-white dark:bg-[#1e293b]/50 rounded-2xl border border-slate-200 dark:border-gray-800">
                                    <div class="flex flex-col items-center gap-3 text-slate-400 dark:text-gray-500">
                                        <svg class="w-16 h-16 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" stroke-width="1.5"></path></svg>
                                        <span class="font-bold text-lg">لا توجد أي محاضر مسجلة في النظام حالياً.</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Custom Floating Pagination Controls -->
                <div class="mt-6 p-4 bg-white dark:bg-[#1e293b] rounded-2xl border border-slate-200 dark:border-gray-800 shadow-md dark:shadow-lg flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-gray-400">عرض {{ plots.from }} إلى {{ plots.to }} من أصل {{ plots.total }}</span>
                    <div class="flex gap-1">
                        <template v-for="(link, key) in plots.links" :key="key">
                            <div v-if="link.url === null" 
                                 class="px-3 py-1 text-xs text-slate-400 dark:text-gray-600 bg-transparent cursor-default rounded" 
                                 v-html="link.label"></div>
                            <a v-else 
                               :href="link.url" 
                               class="px-3 py-1 text-xs border rounded-lg transition font-bold"
                               :class="link.active ? 'bg-green-600 border-green-600 text-white shadow-md shadow-green-500/20' : 'bg-white dark:bg-[#1e293b] border-slate-200 dark:border-gray-700 text-slate-600 dark:text-gray-400 hover:bg-slate-50 dark:hover:bg-gray-800'"
                               v-html="link.label"></a>
                        </template>
                    </div>
                </div>

            </div>
        </main>

        <!-- Aesthetic Floating Toast Notification -->
        <transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showToast" class="fixed bottom-8 right-8 z-[200] flex items-center p-4 w-full max-w-sm rounded-2xl shadow-2xl border backdrop-blur-lg transition-all overflow-hidden"
                 :class="toastConfig.type === 'danger' ? 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-500/40' : 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-500/40'">
                
                <div class="flex-shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl"
                     :class="toastConfig.type === 'danger' ? 'bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400' : 'bg-green-100 dark:bg-green-500/20 text-green-600 dark:text-green-400'">
                    <svg v-if="toastConfig.type !== 'danger'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </div>

                <div class="mr-3 text-sm font-black" :class="toastConfig.type === 'danger' ? 'text-red-800 dark:text-red-300' : 'text-green-800 dark:text-green-300'">
                    {{ toastConfig.message }}
                </div>

                <button @click="showToast = false" class="mr-auto -mx-1.5 -my-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg p-1.5 inline-flex transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </transition>

        <!-- Premium Confirmation Modal Overlay -->
        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showDeleteModal" class="fixed inset-0 z-[200] overflow-y-auto flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                
                <transition
                    enter-active-class="transition ease-out duration-300"
                    enter-from-class="opacity-0 scale-95 translate-y-4"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition ease-in duration-200"
                    leave-from-class="opacity-100 scale-100 translate-y-0"
                    leave-to-class="opacity-0 scale-95 translate-y-4"
                >
                    <div class="relative bg-white dark:bg-[#1e293b] rounded-3xl shadow-2xl border border-slate-200 dark:border-gray-700 max-w-md w-full p-6 overflow-hidden text-right">
                        <div class="absolute -top-24 -right-24 w-48 h-48 bg-rose-500/10 dark:bg-rose-500/20 blur-3xl rounded-full pointer-events-none"></div>
                        
                        <div class="flex items-start gap-4 relative z-10">
                            <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-500">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-xl font-black text-slate-900 dark:text-white mb-2">حذف المحضر العقاري</h3>
                                <p class="text-sm font-medium text-slate-500 dark:text-gray-400 leading-relaxed">هل أنت متأكد أنك تريد حذف هذا المحضر نهائياً؟ لا يمكن التراجع عن هذا الإجراء وسيتم مسحه من قواعد البيانات تماماً.</p>
                            </div>
                        </div>

                        <div class="mt-8 flex flex-row-reverse gap-3 relative z-10">
                            <button @click="deletePlot" type="button" class="flex-1 inline-flex justify-center items-center px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-sm font-black rounded-xl transition shadow-lg shadow-rose-500/20 active:scale-95">
                                نعم، حذف نهائياً
                            </button>
                            <button @click="showDeleteModal = false" type="button" class="flex-1 inline-flex justify-center items-center px-4 py-2.5 bg-slate-100 dark:bg-gray-800 hover:bg-slate-200 dark:hover:bg-gray-700 text-slate-700 dark:text-gray-300 text-sm font-bold border border-slate-200 dark:border-gray-700 rounded-xl transition">
                                إلغاء الأمر
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.custom-scroll::-webkit-scrollbar {
    width: 5px;
}
.custom-scroll::-webkit-scrollbar-thumb {
    @apply bg-slate-300 dark:bg-slate-800 rounded-full;
}
</style>
