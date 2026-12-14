<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';

const props = defineProps({
    reservations: Object, // paginated
});

// Manage dynamic dropdowns for individual reservation rows
const openActionMenuId = ref(null);
const toggleMenu = (id) => {
    openActionMenuId.value = (openActionMenuId.value === id) ? null : id;
};

// Global close when clicking outside
window.addEventListener('click', (e) => {
    if (!e.target.closest('.menu-trigger-btn')) {
        openActionMenuId.value = null;
    }
});

// Toast State
const showToast = ref(false);
const toastConfig = ref({ message: '', type: 'success' });
const triggerToast = (msg, type='success') => {
    toastConfig.value = { message: msg, type };
    showToast.value = true;
    setTimeout(() => showToast.value = false, 3000);
};

// Status Update Handler
const handleStatusChange = (resId, newStatus) => {
    router.put(route('reservations.update', resId), { status: newStatus }, {
        preserveScroll: true,
        onSuccess: () => {
            triggerToast('✅ تم تحديث حالة الحجز بنجاح', 'success');
            openActionMenuId.value = null;
        },
        onError: () => {
            triggerToast('❌ فشل تحديث حالة الحجز، يرجى المحاولة لاحقاً.', 'danger');
        }
    });
};

// Format helper
const formatDate = (dt) => {
    if (!dt) return '—';
    return new Date(dt).toLocaleDateString('ar-EG', { year: 'numeric', month: 'long', day: 'numeric' });
};

const getStatusConfig = (status) => {
    switch(status) {
        case 'pending':   return { label: 'قيد المراجعة', color: 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/20', dot: 'bg-amber-500' };
        case 'active':    return { label: 'محجوز مؤكد', color: 'text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/20', dot: 'bg-blue-500' };
        case 'completed': return { label: 'تم البيع', color: 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/20', dot: 'bg-emerald-500' };
        case 'cancelled': return { label: 'ملغي', color: 'text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-500/20', dot: 'bg-rose-500' };
        default:          return { label: status, color: 'text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-gray-500/10 border-slate-200 dark:border-gray-500/20', dot: 'bg-slate-500' };
    }
};
</script>

<template>
    <Head title="إدارة الحجوزات" />

    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <!-- Main Application View -->
        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scrollbar">
            
            <!-- Modern Header Component -->
            <AdminHeader title="سجل الحجوزات" subtitle="متابعة ومعالجة طلبات الشراء الواردة لحظة بلحظة" icon="users" />

            <div class="p-8 space-y-6">
                
                <!-- Summary Statistics small row for luxury -->
                <div class="flex flex-wrap gap-3">
                    <span class="px-4 py-1.5 rounded-xl bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 text-xs font-bold text-slate-500 dark:text-gray-400 shadow-sm">إجمالي الحجوزات: {{ reservations.total }}</span>
                </div>

                <!-- Premium Data Grid Container -->
                <div class="overflow-visible">
                    <table class="w-full border-separate border-spacing-y-3">
                        <thead>
                            <tr class="text-right text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">
                                <th class="px-6 pb-1 w-20 opacity-70">الرقم</th>
                                <th class="px-6 pb-1">المحضر</th>
                                <th class="px-6 pb-1">العميل</th>
                                <th class="px-6 pb-1">معلومات التواصل</th>
                                <th class="px-6 pb-1">تاريخ الطلب</th>
                                <th class="px-6 pb-1">الحالة</th>
                                <th class="px-6 pb-1 text-center">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="res in reservations.data" :key="res.id" 
                                class="group relative bg-white dark:bg-[#1e293b] hover:bg-slate-50 dark:hover:bg-[#233147] transition-all duration-300 shadow-sm dark:shadow-lg border border-slate-100 dark:border-gray-800 rounded-2xl"
                                :class="openActionMenuId === res.id ? 'z-[100]' : 'z-10'">
                                
                                <td class="px-6 py-5 font-mono text-sm font-bold text-slate-400 dark:text-gray-500 first:rounded-r-2xl border-y border-r border-slate-100 dark:border-transparent transition">
                                    #{{ res.id }}
                                </td>

                                <td class="px-6 py-5 border-y border-slate-100 dark:border-transparent">
                                    <div class="flex flex-col">
                                        <span class="text-base font-black text-slate-900 dark:text-white">محضر {{ res.plot?.plot_number ?? '?' }}</span>
                                        <span class="text-xs text-slate-500 dark:text-gray-400 mt-0.5">{{ res.plot?.declared_area || '-' }} متر مربّع</span>
                                    </div>
                                </td>

                                <td class="px-6 py-5 border-y border-slate-100 dark:border-transparent">
                                    <div class="font-bold text-slate-800 dark:text-gray-200">{{ res.customer_name || 'مستخدم مسجل' }}</div>
                                    <div class="text-xs text-slate-500 dark:text-gray-500 mt-1 italic truncate max-w-[180px]" :title="res.notes">{{ res.notes || 'لا ملاحظات' }}</div>
                                </td>

                                <td class="px-6 py-5 border-y border-slate-100 dark:border-transparent">
                                    <a v-if="res.customer_phone" :href="'tel:'+res.customer_phone" class="inline-flex items-center gap-2 text-sm font-mono font-black text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-500/10 px-3 py-1 rounded-xl border border-blue-100 dark:border-blue-500/20 hover:bg-blue-600 hover:text-white transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" stroke-width="2.5"></path></svg>
                                        {{ res.customer_phone }}
                                    </a>
                                    <span v-else class="text-slate-400 text-xs">—</span>
                                </td>

                                <td class="px-6 py-5 text-sm font-bold text-slate-600 dark:text-gray-400 border-y border-slate-100 dark:border-transparent">
                                    {{ formatDate(res.created_at) }}
                                </td>

                                <td class="px-6 py-5 border-y border-slate-100 dark:border-transparent">
                                    <span class="px-3 py-1 rounded-full text-[11px] font-black inline-flex items-center gap-1.5 border shadow-sm"
                                          :class="getStatusConfig(res.status).color">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="getStatusConfig(res.status).dot"></span>
                                        {{ getStatusConfig(res.status).label }}
                                    </span>
                                </td>

                                <td class="px-6 py-5 border-y border-l border-slate-100 dark:border-transparent last:rounded-l-2xl text-center relative">
                                    <div class="inline-block text-right relative menu-trigger-btn">
                                        <button @click="toggleMenu(res.id)" 
                                                class="w-9 h-9 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-gray-800 rounded-xl transition text-slate-500 dark:text-gray-400 hover:text-slate-900 dark:hover:text-white border border-transparent hover:border-slate-200 dark:hover:border-gray-700">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path></svg>
                                        </button>

                                        <!-- Absolute Status Switcher Dropdown -->
                                        <transition 
                                            enter-active-class="transition ease-out duration-150"
                                            enter-from-class="transform opacity-0 scale-95"
                                            enter-to-class="transform opacity-100 scale-100"
                                            leave-active-class="transition ease-in duration-100"
                                            leave-from-class="transform opacity-100 scale-100"
                                            leave-to-class="transform opacity-0 scale-95">
                                            
                                            <div v-if="openActionMenuId === res.id" class="absolute left-0 mt-2 w-48 rounded-2xl shadow-2xl bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 ring-1 ring-black/5 focus:outline-none z-[150] overflow-hidden backdrop-blur-xl">
                                                <div class="py-1.5 px-1.5 space-y-0.5">
                                                    <p class="text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase px-3 py-1.5 mt-1 border-b border-slate-100 dark:border-gray-800 mb-1 tracking-wider">تحديث الحالة</p>
                                                    
                                                    <button @click="handleStatusChange(res.id, 'pending')" class="flex items-center gap-2 w-full text-right px-3 py-2.5 text-xs font-bold rounded-xl text-slate-700 dark:text-gray-300 hover:bg-amber-50 dark:hover:bg-amber-500/10 hover:text-amber-700 dark:hover:text-amber-400 transition">
                                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span> قيد المراجعة
                                                    </button>
                                                    <button @click="handleStatusChange(res.id, 'active')" class="flex items-center gap-2 w-full text-right px-3 py-2.5 text-xs font-bold rounded-xl text-slate-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-500/10 hover:text-blue-700 dark:hover:text-blue-400 transition">
                                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span> تعميد الحجز
                                                    </button>
                                                    <button @click="handleStatusChange(res.id, 'completed')" class="flex items-center gap-2 w-full text-right px-3 py-2.5 text-xs font-bold rounded-xl text-slate-700 dark:text-gray-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> إتمام البيع
                                                    </button>
                                                    
                                                    <div class="h-px bg-slate-100 dark:bg-gray-800 my-1 mx-2"></div>

                                                    <button @click="handleStatusChange(res.id, 'cancelled')" class="flex items-center gap-2 w-full text-right px-3 py-2.5 text-xs font-bold rounded-xl text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition">
                                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span> إلغاء الحجز
                                                    </button>
                                                </div>
                                            </div>
                                        </transition>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr v-if="!reservations.data || reservations.data.length === 0">
                                <td colspan="7" class="px-6 py-20 text-center bg-white dark:bg-[#1e293b]/30 rounded-3xl border border-slate-200 dark:border-gray-800 border-dashed">
                                    <div class="flex flex-col items-center opacity-50">
                                        <svg class="w-16 h-16 mb-4 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                        <span class="font-bold text-lg text-slate-600 dark:text-gray-400">لا توجد طلبات حجز واردة حالياً.</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Floating Pagination -->
                <div v-if="reservations.total > 0" class="mt-6 p-4 bg-white dark:bg-[#1e293b] rounded-2xl border border-slate-200 dark:border-gray-800 shadow-md flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 dark:text-gray-400">عرض {{ reservations.from }} إلى {{ reservations.to }} من أصل {{ reservations.total }}</span>
                    <div class="flex gap-1">
                        <template v-for="(link, key) in reservations.links" :key="key">
                            <div v-if="link.url === null" 
                                 class="px-3 py-1 text-xs text-slate-400 dark:text-gray-600 bg-transparent cursor-default rounded-lg" 
                                 v-html="link.label"></div>
                            <a v-else 
                               :href="link.url" 
                               class="px-3 py-1 text-xs border rounded-lg transition font-black flex items-center"
                               :class="link.active ? 'bg-green-600 border-green-600 text-white shadow-md shadow-green-500/20' : 'bg-white dark:bg-[#0f172a] border-slate-200 dark:border-gray-700 text-slate-600 dark:text-gray-400 hover:bg-slate-50 dark:hover:bg-gray-800'"
                               v-html="link.label"></a>
                        </template>
                    </div>
                </div>

            </div>
        </main>

        <!-- Floating Status Toast -->
        <transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="showToast" class="fixed bottom-8 right-8 z-[9999] flex items-center p-4 w-full max-w-sm rounded-2xl shadow-2xl border backdrop-blur-xl transition-all overflow-hidden"
                 :class="toastConfig.type === 'danger' ? 'bg-rose-50 dark:bg-rose-900/20 border-rose-200 dark:border-rose-500/40' : 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-500/40'">
                
                <div class="absolute inset-0 pointer-events-none opacity-10 bg-gradient-to-r from-transparent via-white to-transparent w-[200%] animate-[shimmer_2s_infinite]"></div>
                <div class="flex-shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/10 border border-white/20">
                    <svg v-if="toastConfig.type === 'success'" class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <svg v-else class="w-6 h-6 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div class="mr-3 text-sm font-black" :class="toastConfig.type === 'danger' ? 'text-rose-900 dark:text-rose-200' : 'text-green-900 dark:text-green-100'">
                    {{ toastConfig.message }}
                </div>
            </div>
        </transition>

    </div>
</template>

<style>
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-slate-300 dark:bg-slate-800 rounded-full;
}
</style>
