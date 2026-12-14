<script setup>
import { Head } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';

const customers = [
    { name: 'أحمد السالم', phone: '0991234567', region: 'دمشق', interactions: 12, totalSpent: '$1.2M', type: 'VIP' },
    { name: 'مريم العلي', phone: '0933445566', region: 'طرطوس', interactions: 2, totalSpent: '$450K', type: 'جديد' },
    { name: 'شركة الإعمار المتحدة', phone: '011-223344', region: 'حلب', interactions: 45, totalSpent: '$12.4M', type: 'شركة' },
];
</script>

<template>
    <Head title="إدارة العملاء" />
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scrollbar">
            <AdminHeader title="إدارة العملاء" subtitle="سجل المستثمرين وتتبع نشاطات التواصل والشراء" icon="users">
                <template #actions>
                    <button class="px-5 py-2.5 bg-gradient-to-br from-green-600 to-emerald-600 hover:from-green-500 hover:to-emerald-500 text-white text-sm font-black rounded-xl shadow-lg shadow-green-500/20 transition transform active:scale-95">+ إضافة مستثمر</button>
                </template>
            </AdminHeader>

            <div class="p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div v-for="c in customers" :key="c.name" class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm dark:shadow-xl relative group overflow-hidden transition-all duration-300 hover:-translate-y-1">
                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-gradient-to-br from-indigo-500/5 to-purple-500/5 dark:from-indigo-500/10 dark:to-purple-500/10 rounded-full blur-2xl group-hover:scale-150 transition-transform pointer-events-none"></div>
                        
                        <div class="flex justify-between items-start relative mb-5">
                            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-slate-100 to-slate-50 dark:from-gray-800 dark:to-gray-700 flex items-center justify-center text-2xl font-black text-slate-800 dark:text-white shadow-sm border border-slate-200 dark:border-gray-600">
                                {{ c.name.charAt(0) }}
                            </div>
                            <span class="px-3 py-1.5 text-[10px] font-black rounded-full border uppercase tracking-wider shadow-sm"
                                  :class="c.type === 'VIP' ? 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30 text-amber-700 dark:text-amber-400' : c.type === 'شركة' ? 'bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/30 text-blue-700 dark:text-blue-400' : 'bg-slate-100 dark:bg-gray-700 text-slate-700 dark:text-gray-300 border-slate-200 dark:border-gray-600'">
                                {{ c.type }}
                            </span>
                        </div>

                        <h4 class="text-xl font-black text-slate-900 dark:text-white mb-1">{{ c.name }}</h4>
                        <p class="text-sm font-mono font-bold text-slate-500 dark:text-gray-400 mb-5">{{ c.phone }}</p>

                        <div class="pt-5 border-t border-slate-100 dark:border-gray-800 grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 block uppercase tracking-wider mb-1">المحافظة</span>
                                <span class="text-sm font-black text-slate-700 dark:text-gray-300">{{ c.region }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-black text-slate-400 dark:text-gray-500 block uppercase tracking-wider mb-1">إجمالي القيمة</span>
                                <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">{{ c.totalSpent }}</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-2 flex gap-2">
                            <button class="flex-1 py-2.5 text-xs font-black bg-slate-50 dark:bg-[#0f172a] hover:bg-slate-100 dark:hover:bg-gray-800 border border-slate-200 dark:border-gray-700 text-slate-700 dark:text-gray-300 rounded-xl transition shadow-sm">الملف الشخصي</button>
                            <button class="w-11 h-10 flex items-center justify-center bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 rounded-xl text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white transition shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                            </button>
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
