<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';

const props = defineProps({
    sales: { type: Object, default: () => ({ data: [] }) },
    stats: { type: Object, default: () => ({ today_revenue: 0, completed_month: 0, month_revenue: 0 }) }
});

const page = usePage();

const formatCurrency = (num) => {
    if(!num) return '-';
    const currency = page.props.settings?.default_currency || 'SYP';
    
    if (currency === 'USD') {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(num);
    } else if (currency === 'SYP') {
        return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(num) + ' ل.س';
    }
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(num) + ' ' + currency;
};

const formatDate = (d) => {
    if(!d) return '-';
    return new Date(d).toLocaleDateString('ar-EG');
};

const confirmDelete = (id) => {
    if (confirm('هل أنت متأكد من رغبتك في حذف هذه الفاتورة؟ سيتم إلغاء البيع وإعادة المحضر ليكون متاحاً في السوق.')) {
        router.delete(route('admin.sales.destroy', { id }));
    }
};
</script>

<template>
    <Head title="سجل المبيعات" />
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scrollbar">
            <!-- Modern Standard Header -->
            <AdminHeader title="إجمالي المبيعات" subtitle="تتبع الدخل المالي وقيمة الصفقات المكتملة" icon="cash" />

            <div class="p-8 space-y-6">
                <!-- Mini Stat Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 relative overflow-hidden group hover:-translate-y-1 shadow-sm dark:shadow-xl transition-all duration-300">
                        <div class="absolute top-0 left-0 w-full h-1 bg-emerald-500"></div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold block mb-1 uppercase">مبيعات اليوم</span>
                        <span class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ formatCurrency(stats.today_revenue) }}</span>
                    </div>
                    
                    <div class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 relative shadow-sm dark:shadow-xl group hover:-translate-y-1 transition-all duration-300">
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold block mb-1 uppercase">الصفقات المكتملة (شهر)</span>
                        <span class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">{{ stats.completed_month }} صفقة</span>
                    </div>
 
                    <div class="bg-white dark:bg-[#1e293b] p-6 rounded-3xl border border-slate-200 dark:border-gray-800 relative shadow-sm dark:shadow-xl group hover:-translate-y-1 transition-all duration-300 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-transparent opacity-100 rounded-3xl pointer-events-none"></div>
                        <span class="text-slate-500 dark:text-gray-400 text-xs font-bold block mb-1 uppercase">عائدات هذا الشهر</span>
                        <span class="text-3xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight relative">{{ formatCurrency(stats.month_revenue) }}</span>
                    </div>
                </div>

                <!-- Table Container -->
                <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 rounded-3xl shadow-sm dark:shadow-xl overflow-hidden transition-colors">
                    <div class="px-6 py-5 border-b border-slate-100 dark:border-gray-800 flex justify-between items-center bg-slate-50 dark:bg-transparent">
                        <h3 class="font-black text-lg text-slate-900 dark:text-white">سجل الفواتير الأخيرة</h3>
                        <button class="px-4 py-2 text-xs font-black text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/5 rounded-xl hover:bg-emerald-600 hover:text-white transition shadow-sm">تصدير Excel</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-100 dark:bg-black/20 text-slate-500 dark:text-gray-400 text-xs font-black uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-4">رقم الفاتورة</th>
                                    <th class="px-6 py-4">المشتري / العميل</th>
                                    <th class="px-6 py-4">العقار المبيع</th>
                                    <th class="px-6 py-4">المبلغ المدفوع</th>
                                    <th class="px-6 py-4">التاريخ</th>
                                    <th class="px-6 py-4 text-center">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800 font-medium">
                                <tr v-for="sale in sales.data" :key="sale.id" class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-6 py-4 font-mono text-slate-400 dark:text-gray-500 font-bold">#INV-{{ sale.id }}</td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ sale.customer_name }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-400">{{ sale.customer_phone }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-slate-800 dark:text-gray-200">محضر {{ sale.plot ? sale.plot.plot_number : 'مجهول' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-400">{{ sale.plot && sale.plot.governorate ? sale.plot.governorate.name : 'غير محدد' }}</div>
                                    </td>
                                    <td class="px-6 py-4 font-black text-emerald-600 dark:text-emerald-400 text-base">
                                        {{ sale.plot ? formatCurrency(sale.plot.price) : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 dark:text-gray-500 text-xs font-bold">{{ formatDate(sale.updated_at) }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Re-use reservation manager for sophisticated data updates -->
                                            <a :href="route('reservations.indexAdmin')" class="p-2 bg-slate-100 dark:bg-gray-800 text-slate-600 dark:text-gray-400 hover:bg-slate-200 dark:hover:bg-gray-700 rounded-xl transition" title="إدارة وتحديث">
                                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </a>
                                            <button @click="confirmDelete(sale.id)" class="p-2 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white rounded-xl transition shadow-sm" title="إلغاء البيع وحذف الفاتورة">
                                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                
                                <tr v-if="!sales.data || sales.data.length === 0">
                                    <td colspan="6" class="px-6 py-16 text-center bg-slate-50/50 dark:bg-black/10">
                                        <div class="flex flex-col items-center gap-2 text-slate-400 dark:text-gray-600">
                                            <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                            <p class="font-black text-sm">لا يوجد أي سجلات مبيعات مكتملة بعد.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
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
