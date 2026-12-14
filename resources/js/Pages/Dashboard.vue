<script setup>
import { Head } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, ArcElement, Filler } from 'chart.js';
import { Line, Doughnut } from 'vue-chartjs';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, ArcElement, Filler);

const props = defineProps({
    stats: Object,
    recentReservations: Array
});

// --- CHARTS CONFIGURATION ---
const doughnutData = {
    labels: ['متاح', 'محجوز', 'مباع', 'مسودة'],
    datasets: [{
        backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#64748b'],
        data: [props.stats.available, props.stats.reserved, props.stats.sold, props.stats.draft],
        borderWidth: 2,
        borderColor: 'transparent',
        hoverOffset: 4
    }]
};

const doughnutOptions = {
    responsive: true, maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom', labels: { boxWidth: 12, font: { weight: 'bold' } } }
    },
    cutout: '70%'
};

const lineData = {
    labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
    datasets: [{
        label: 'تفاعل الزوار',
        backgroundColor: 'rgba(16, 185, 129, 0.1)',
        borderColor: '#10b981',
        data: [40, 70, 55, 90, 85, 110],
        fill: true, tension: 0.4, borderWidth: 3,
        pointBackgroundColor: '#10b981', pointHoverRadius: 6
    }]
};

const lineOptions = {
    responsive: true, maintainAspectRatio: false,
    scales: {
        y: { grid: { color: 'rgba(128,128,128,0.1)' }, border: { display: false } },
        x: { grid: { display: false } }
    },
    plugins: { legend: { display: false } }
};

const formatDate = (d) => new Date(d).toLocaleDateString('ar-SY', { month: 'short', day: 'numeric' });
</script>

<template>
    <Head title="لوحة التحكم - نظرة عامة" />

    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <!-- Main Content Viewport -->
        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scroll">
            
            <!-- Reusable Ultra Modern Header -->
            <AdminHeader title="نظرة عامة" subtitle="تحليل أداء المنصة اللحظي" :showDate="true" icon="chart" />

            <!-- Dashboard Content Area -->
            <div class="p-8 space-y-8 relative">
                <!-- Subtly animated background glows for dark mode -->
                <div class="absolute top-20 left-1/2 -translate-x-1/2 w-full max-w-5xl h-64 bg-green-500/5 dark:bg-green-500/10 blur-[120px] pointer-events-none -z-10"></div>

                <!-- Enhanced Grid Stat Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 xl:grid-cols-5 gap-6">
                    <!-- Card 1 -->
                    <div class="group relative bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl shadow-slate-200/50 dark:shadow-black/20 flex flex-col transition-all duration-300 hover:-translate-y-1">
                        <div class="w-10 h-10 bg-blue-500/10 rounded-2xl flex items-center justify-center text-blue-500 mb-4 group-hover:scale-110 transition duration-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider">المحاضر الكلية</span>
                        <span class="text-4xl font-black mt-1 tracking-tight text-slate-900 dark:text-white transition-colors duration-300">{{ stats.total }}</span>
                    </div>

                    <!-- Card 2 -->
                    <div class="group relative bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl shadow-slate-200/50 dark:shadow-black/20 flex flex-col transition-all duration-300 hover:-translate-y-1">
                        <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent opacity-0 group-hover:opacity-100 rounded-3xl transition duration-500"></div>
                        <div class="w-10 h-10 bg-emerald-500/10 rounded-2xl flex items-center justify-center text-emerald-500 mb-4 relative group-hover:scale-110 transition duration-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider relative">متاح للبيع</span>
                        <span class="text-4xl font-black mt-1 tracking-tight text-emerald-500 relative transition-all duration-300">{{ stats.available }}</span>
                    </div>

                    <!-- Card 3 -->
                    <div class="group bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl shadow-slate-200/50 dark:shadow-black/20 flex flex-col transition-all hover:-translate-y-1">
                        <div class="w-10 h-10 bg-amber-500/10 rounded-2xl flex items-center justify-center text-amber-500 mb-4 group-hover:scale-110 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider">محجوز</span>
                        <span class="text-4xl font-black mt-1 tracking-tight text-amber-500">{{ stats.reserved }}</span>
                    </div>

                    <!-- Card 4 -->
                    <div class="group bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl shadow-slate-200/50 dark:shadow-black/20 flex flex-col transition-all hover:-translate-y-1">
                        <div class="w-10 h-10 bg-rose-500/10 rounded-2xl flex items-center justify-center text-rose-500 mb-4 group-hover:scale-110 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider">مباع / نهائي</span>
                        <span class="text-4xl font-black mt-1 tracking-tight text-rose-500">{{ stats.sold }}</span>
                    </div>

                    <!-- Card 5 -->
                    <div class="group bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl shadow-slate-200/50 dark:shadow-black/20 flex flex-col transition-all hover:-translate-y-1">
                        <div class="w-10 h-10 bg-slate-200 dark:bg-gray-700 rounded-2xl flex items-center justify-center text-slate-600 dark:text-gray-300 mb-4">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold uppercase tracking-wider">مسودات</span>
                        <span class="text-4xl font-black mt-1 tracking-tight text-slate-400 dark:text-gray-500">{{ stats.draft }}</span>
                    </div>
                </div>

                <!-- Split Section: Analytics and Table -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Left: Performance Chart -->
                    <div class="lg:col-span-2 bg-white dark:bg-[#1e293b] rounded-3xl p-6 border border-slate-100 dark:border-gray-800 shadow-xl transition-colors duration-300 flex flex-col min-h-[350px]">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="font-bold text-lg text-slate-900 dark:text-white">تحليل تفاعل العملاء</h3>
                                <p class="text-xs text-slate-500 dark:text-gray-400">توزيع الزيارات وطلبات الحجز خلال آخر 6 أشهر</p>
                            </div>
                            <select class="bg-slate-50 dark:bg-[#0f172a] text-xs font-bold border border-slate-200 dark:border-gray-700 text-slate-600 dark:text-gray-300 rounded-xl px-4 py-2 focus:ring-2 ring-green-500/20 focus:outline-none transition-colors">
                                <option>هذا العام</option>
                                <option>أسبوعي</option>
                            </select>
                        </div>
                        <div class="flex-1 relative">
                            <Line :data="lineData" :options="lineOptions" />
                        </div>
                    </div>

                    <!-- Right: Dynamic Pie Data -->
                    <div class="bg-white dark:bg-[#1e293b] rounded-3xl p-6 border border-slate-100 dark:border-gray-800 shadow-xl transition-colors duration-300 flex flex-col items-center justify-center relative">
                        <h3 class="font-bold text-slate-900 dark:text-white absolute top-6 right-6">توزيع المحاضر الجغرافي</h3>
                        <div class="w-full h-52 mt-8 relative">
                            <Doughnut :data="doughnutData" :options="doughnutOptions" />
                        </div>
                    </div>
                </div>

                <!-- Bottom: Latest Transactions -->
                <div class="bg-white dark:bg-[#1e293b] rounded-3xl border border-slate-100 dark:border-gray-800 shadow-xl transition-colors overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-100 dark:border-gray-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></div>
                            <h3 class="font-bold text-slate-900 dark:text-white">أحدث طلبات الحجز الواصلة</h3>
                        </div>
                        <a :href="route('reservations.indexAdmin')" class="text-xs font-bold text-green-600 dark:text-green-400 hover:underline">عرض الجميع &larr;</a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-right">
                            <thead class="bg-slate-50 dark:bg-black/20 text-slate-500 dark:text-gray-400 text-xs font-bold uppercase">
                                <tr>
                                    <th class="px-6 py-4 font-black tracking-wider">العميل</th>
                                    <th class="px-6 py-4 font-black tracking-wider">المحضر</th>
                                    <th class="px-6 py-4 font-black tracking-wider">تاريخ الطلب</th>
                                    <th class="px-6 py-4 font-black tracking-wider text-center">الحالة</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                <tr v-for="res in recentReservations" :key="res.id" class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-gray-700 flex items-center justify-center text-xs font-bold text-slate-600 dark:text-gray-300">
                                                {{ res.customer_name ? res.customer_name.charAt(0) : 'U' }}
                                            </div>
                                            <div>
                                                <p class="font-bold text-sm text-slate-900 dark:text-white leading-none">{{ res.customer_name || 'مستخدم عام' }}</p>
                                                <p class="text-[10px] text-slate-400 dark:text-gray-500 mt-1">{{ res.customer_phone || '---' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-mono text-xs bg-slate-100 dark:bg-gray-800 text-slate-600 dark:text-gray-300 px-2 py-1 rounded border border-slate-200 dark:border-gray-700">#{{ res.plot?.number || '---' }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 dark:text-gray-400 text-sm">{{ formatDate(res.created_at) }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide border"
                                              :class="{
                                                  'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/20 text-amber-600 dark:text-amber-400': res.status === 'pending',
                                                  'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/20 text-emerald-600 dark:text-emerald-400': res.status === 'approved',
                                                  'bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-500/20 text-rose-600 dark:text-rose-400': res.status === 'cancelled'
                                              }">
                                            {{ res.status === 'pending' ? 'قيد المراجعة' : res.status === 'approved' ? 'مقبول' : 'ملغي' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!recentReservations || !recentReservations.length">
                                    <td colspan="4" class="px-6 py-12 text-center text-slate-400 dark:text-gray-500 italic text-sm">لا توجد حجوزات نشطة حالياً.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>
</template>

<style>
/* Hide Scrollbar but preserve functionality for cleaner look */
.custom-scroll::-webkit-scrollbar {
    width: 6px;
}
.custom-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scroll::-webkit-scrollbar-thumb {
    @apply bg-slate-300 dark:bg-slate-800 rounded-full;
}
</style>
