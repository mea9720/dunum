<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';

const props = defineProps({
    stats: Object,
    monthlySales: Array,
    geoDistribution: Array
});

const page = usePage();

// Compute max monthly total to scale the bar heights safely
const maxSalesValue = Math.max(...props.monthlySales.map(m => m.total), 1); 

const getBarHeight = (total) => {
    if (total === 0) return '4%'; // baseline visibility
    return `${(total / maxSalesValue) * 90 + 4}%`; 
};

// Format large values
const formatCompact = (val) => {
    return new Intl.NumberFormat('en-US', { notation: 'compact', compactDisplay: 'short' }).format(val);
};

const formatCurrency = (val) => {
    const currency = page.props.settings?.default_currency || 'SYP';
    
    if (currency === 'USD') {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 0 }).format(val);
    } else if (currency === 'SYP') {
        return new Intl.NumberFormat('en-US', { minimumFractionDigits: 0 }).format(val) + ' ل.س';
    }
    return new Intl.NumberFormat('en-US', { minimumFractionDigits: 0 }).format(val) + ' ' + currency;
};

// Doughnut calculations
const totalPlots = props.stats.plots.total || 1;
const availPct = Math.round((props.stats.plots.available / totalPlots) * 100) || 0;
const soldPct = Math.round((props.stats.plots.sold / totalPlots) * 100) || 0;
const resPct = Math.max(0, 100 - availPct - soldPct);

const donutStyle = computed(() => {
    if (props.stats.plots.total === 0) return 'conic-gradient(#e2e8f0 0% 100%)';
    const a = availPct;
    const s = a + soldPct;
    return `conic-gradient(#10b981 0% ${a}%, #f43f5e ${a}% ${s}%, #f59e0b ${s}% 100%)`;
});

// Active Month filtering emulation
const currentYear = new Date().getFullYear();
</script>

<template>
    <Head title="التقارير والتحليلات" />
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scrollbar">
            <AdminHeader title="مركز التقارير والتحليلات" subtitle="مؤشرات الأداء الفورية وحجم التداول المالي الفعلي" icon="chart">
                <template #actions>
                    <div class="px-4 py-2 bg-white dark:bg-[#1e293b] rounded-xl text-xs font-black border border-slate-200 dark:border-gray-800 shadow-sm text-slate-600 dark:text-slate-300 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        التقرير السنوي {{ currentYear }}
                    </div>
                </template>
            </AdminHeader>

            <div class="p-8 space-y-6">
                
                <!-- Main Interactive Data Visualization Grid -->
                <div class="grid lg:grid-cols-3 gap-6">
                    
                    <!-- Dynamic Monthly Bar Chart (Takes 2 cols) -->
                    <div class="lg:col-span-2 bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm dark:shadow-xl transition-colors">
                        <div class="flex justify-between items-center mb-8">
                            <div>
                                <h3 class="font-black text-slate-900 dark:text-white">منحنى السيولة والمبيعات</h3>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 font-bold mt-0.5">الحجم المالي الإجمالي لعقود البيع المغلقة شهرياً</p>
                            </div>
                            <div class="text-left">
                                <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tighter">{{ formatCurrency(props.stats.revenue) }}</span>
                                <span class="text-[9px] font-black text-slate-400 block uppercase">مبيعات السنة تراكمي</span>
                            </div>
                        </div>
                        
                        <!-- Bars rendering dynamically scaled to Max sales value -->
                        <div class="h-52 flex items-end gap-2.5 sm:gap-4 justify-between px-2 relative">
                            <!-- Dynamic Y-Axis Lines (Mocking background scale) -->
                            <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                                <div class="border-b border-slate-100 dark:border-gray-800/40 w-full h-px"></div>
                                <div class="border-b border-slate-100 dark:border-gray-800/40 w-full h-px"></div>
                                <div class="border-b border-slate-100 dark:border-gray-800/40 w-full h-px"></div>
                            </div>

                            <!-- Render real-time data bars -->
                            <div v-for="(m, index) in props.monthlySales" :key="index" 
                                 class="w-full group relative transition-all cursor-pointer" 
                                 :style="{ height: getBarHeight(m.total) }">
                                
                                <!-- Premium Popup Tooltip -->
                                <div class="absolute -top-10 left-1/2 -translate-x-1/2 bg-slate-900 dark:bg-emerald-950 text-white text-[10px] font-black px-2 py-1 rounded-lg shadow-xl opacity-0 group-hover:opacity-100 transition pointer-events-none z-10 whitespace-nowrap border border-white/10">
                                    {{ formatCurrency(m.total) }}
                                </div>

                                <!-- Actual Bar Fill -->
                                <div class="w-full h-full rounded-t-lg sm:rounded-t-xl transition-all"
                                     :class="m.total === maxSalesValue 
                                        ? 'bg-gradient-to-t from-emerald-600 to-emerald-400 shadow-lg shadow-emerald-500/20' 
                                        : 'bg-slate-100 hover:bg-emerald-100 dark:bg-[#121b28] dark:hover:bg-emerald-900/20'">
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic X-Axis Month labels -->
                        <div class="flex justify-between text-[9px] sm:text-[10px] text-slate-400 dark:text-slate-500 font-black mt-4 px-2">
                            <span v-for="(m, index) in props.monthlySales" :key="index" class="w-full text-center truncate">{{ m.name }}</span>
                        </div>
                    </div>

                    <!-- Live Smart Conic Donut Chart (Geographical & Inventory Split) -->
                    <div class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm dark:shadow-xl flex flex-col justify-between transition-colors">
                        <div>
                            <h3 class="font-black text-slate-900 dark:text-white">موقف المخزون العقاري</h3>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 font-bold mt-0.5">حالات إشغال وتوافر المحاضر الفعلية بالمنظومة</p>
                        </div>

                        <div class="my-6 flex items-center justify-center relative">
                            <!-- True Conic Donut emulation computed live from statuses -->
                            <div class="w-36 h-36 rounded-full flex items-center justify-center shadow-inner relative" 
                                 :style="{ background: donutStyle }">
                                <!-- Inner Cutout creating the Doughnut Hole -->
                                <div class="absolute inset-5 bg-white dark:bg-[#1e293b] rounded-full shadow flex flex-col items-center justify-center transition-colors duration-300">
                                    <span class="text-3xl font-black text-slate-900 dark:text-white font-mono leading-none">{{ props.stats.plots.total }}</span>
                                    <span class="text-[9px] font-black text-slate-400 uppercase mt-1">محضر إجمالي</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 text-[11px] font-black">
                            <div class="flex justify-between items-center p-2 rounded-xl hover:bg-slate-50 dark:hover:bg-black/10 transition">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-slate-600 dark:text-gray-300">متاح للبيع</span>
                                </div>
                                <div class="flex items-center gap-3 font-mono">
                                    <span class="text-slate-400 dark:text-slate-500 font-bold">{{ props.stats.plots.available }}</span>
                                    <span class="text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 px-1.5 py-0.5 rounded w-10 text-center">{{ availPct }}%</span>
                                </div>
                            </div>
                            <div class="flex justify-between items-center p-2 rounded-xl hover:bg-slate-50 dark:hover:bg-black/10 transition">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                                    <span class="text-slate-600 dark:text-gray-300">مباع نهائي</span>
                                </div>
                                <div class="flex items-center gap-3 font-mono">
                                    <span class="text-slate-400 dark:text-slate-500 font-bold">{{ props.stats.plots.sold }}</span>
                                    <span class="text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 px-1.5 py-0.5 rounded w-10 text-center">{{ soldPct }}%</span>
                                </div>
                            </div>
                            <div class="flex justify-between items-center p-2 rounded-xl hover:bg-slate-50 dark:hover:bg-black/10 transition">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-slate-600 dark:text-gray-300">محجوز مؤقت</span>
                                </div>
                                <div class="flex items-center gap-3 font-mono">
                                    <span class="text-slate-400 dark:text-slate-500 font-bold">{{ props.stats.plots.reserved }}</span>
                                    <span class="text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 px-1.5 py-0.5 rounded w-10 text-center">{{ resPct }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Secondary Metric Grid: KPI Cards and Geo Coverage -->
                <div class="grid lg:grid-cols-3 gap-6">
                    <!-- Live Mini KPI Cards (Stack 2 rows vertically) -->
                    <div class="grid grid-cols-2 gap-4 lg:col-span-2">
                        
                        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 p-6 rounded-3xl shadow-sm transition duration-300 flex items-center justify-between relative overflow-hidden group">
                            <div class="space-y-1 relative z-10">
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider">العملاء النشطين</span>
                                <h4 class="text-3xl font-black text-slate-900 dark:text-white font-mono leading-none mt-1">{{ props.stats.customers }}</h4>
                                <p class="text-[10px] text-slate-400 font-medium">مستثمر مسجل في المنصة</p>
                            </div>
                            <div class="text-emerald-600/10 dark:text-emerald-400/5 absolute left-[-10px] bottom-[-10px] transition-transform group-hover:scale-110"><svg class="w-24 h-24" fill="currentColor" viewBox="0 0 20 20"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a7 7 0 00-7 7v1h12v-1a7 7 0 00-7-7z"></path></svg></div>
                        </div>

                        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 p-6 rounded-3xl shadow-sm transition duration-300 flex items-center justify-between relative overflow-hidden group">
                            <div class="space-y-1 relative z-10">
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider">المكاتب الشريكة</span>
                                <h4 class="text-3xl font-black text-indigo-600 dark:text-indigo-400 font-mono leading-none mt-1">{{ props.stats.offices }}</h4>
                                <p class="text-[10px] text-slate-400 font-medium">مكتب تسويق ووساطة</p>
                            </div>
                            <div class="text-indigo-600/10 dark:text-indigo-400/5 absolute left-[-10px] bottom-[-10px] transition-transform group-hover:scale-110"><svg class="w-24 h-24" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 110 2h-3a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H4a1 1 0 110-2V4zm3 1h2v2H7V5zm2 4H7v2h2V9zm2-4h2v2h-2V5zm2 4h-2v2h2V9z" clip-rule="evenodd"></path></svg></div>
                        </div>

                        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 p-6 rounded-3xl shadow-sm transition duration-300 flex items-center justify-between relative overflow-hidden group">
                            <div class="space-y-1 relative z-10">
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider">حجوزات نشطة</span>
                                <h4 class="text-3xl font-black text-amber-600 dark:text-amber-400 font-mono leading-none mt-1">{{ props.stats.reservations }}</h4>
                                <p class="text-[10px] text-slate-400 font-medium">محضر محتجز تحت المراجعة</p>
                            </div>
                            <div class="text-amber-600/10 dark:text-amber-400/5 absolute left-[-10px] bottom-[-10px] transition-transform group-hover:scale-110"><svg class="w-24 h-24" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path></svg></div>
                        </div>

                        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 p-6 rounded-3xl shadow-sm transition duration-300 flex items-center justify-between relative overflow-hidden group">
                            <div class="space-y-1 relative z-10">
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider">متوسط سعر المتر</span>
                                <h4 class="text-3xl font-black text-slate-900 dark:text-white font-mono leading-none mt-1">$115</h4>
                                <p class="text-[10px] text-slate-400 font-medium">بالمتر المربع عبر المحاضر</p>
                            </div>
                            <div class="text-slate-600/10 dark:text-slate-400/5 absolute left-[-10px] bottom-[-10px] transition-transform group-hover:scale-110"><svg class="w-24 h-24" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg></div>
                        </div>

                    </div>

                    <!-- Geographical Distribution (Progress Bars) -->
                    <div class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm dark:shadow-xl transition-colors flex flex-col justify-between">
                        <div>
                            <h3 class="font-black text-slate-900 dark:text-white">التوزيع الجغرافي</h3>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 font-bold mt-0.5">أعلى 5 محافظات كثافة عقارية في المنظومة</p>
                        </div>

                        <div class="space-y-4 mt-6">
                            <div v-for="gov in props.geoDistribution" :key="gov.id" class="space-y-1">
                                <div class="flex justify-between text-[11px] font-black text-slate-700 dark:text-slate-300">
                                    <span>{{ gov.name }}</span>
                                    <span class="font-mono text-slate-400 dark:text-slate-500">{{ gov.plots_count }} محضر</span>
                                </div>
                                <!-- Dynamic Progress Fill based on max plots count globally -->
                                <div class="w-full bg-slate-100 dark:bg-[#0f172a] h-2 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-600 dark:bg-emerald-500 rounded-full transition-all"
                                         :style="{ width: `${Math.min(100, (gov.plots_count / props.stats.plots.total) * 100)}%` }"></div>
                                </div>
                            </div>
                            <div v-if="props.geoDistribution.length === 0" class="text-center text-slate-400 text-xs font-bold py-8">لا توجد بيانات جغرافية مسجلة.</div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-slate-300 dark:bg-slate-800 rounded-full;
}
</style>
