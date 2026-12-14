<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';
import { ref } from 'vue';

const props = defineProps({
    settings: Object,
});

const form = useForm({
    site_name: props.settings.site_name,
    default_currency: props.settings.default_currency,
    auto_expire_reservations: props.settings.auto_expire_reservations,
    maintenance_mode: props.settings.maintenance_mode,
});

const submit = () => {
    form.post(route('admin.settings.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="إعدادات النظام" />
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors duration-300">
        
        <AdminSidebar />

        <main class="flex-1 flex flex-col relative overflow-y-auto custom-scrollbar">
            <AdminHeader title="إعدادات المنصة" subtitle="التحكم بالبيانات العامة، أتمتة العمليات وحالة النظام" icon="gear" />

            <div class="p-8 max-w-4xl mx-auto w-full space-y-6">
                
                <!-- Section 1: General Info -->
                <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 rounded-3xl overflow-hidden shadow-sm dark:shadow-xl transition-colors">
                    <div class="px-6 py-5 border-b border-slate-100 dark:border-gray-800 flex items-center gap-3 bg-slate-50 dark:bg-transparent">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <h3 class="font-black text-slate-900 dark:text-white text-base">المعلومات العامة للمنصة</h3>
                    </div>
                    <div class="p-6 grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider block">الاسم التجاري للمشروع</label>
                            <input type="text" v-model="form.site_name" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white px-4 py-3 rounded-xl focus:ring-2 focus:ring-emerald-500/20 outline-none focus:border-emerald-500 transition font-medium">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-wider block">العملة الافتراضية</label>
                            <select v-model="form.default_currency" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white px-4 py-3 rounded-xl focus:ring-2 focus:ring-emerald-500/20 outline-none focus:border-emerald-500 transition font-bold cursor-pointer">
                                <option value="SYP">ليرة سورية (SYP)</option>
                                <option value="USD">دولار أمريكي ($)</option>
                                <option value="AED">درهم إماراتي (AED)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Workflow Automation -->
                <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-800 rounded-3xl overflow-hidden shadow-sm dark:shadow-xl transition-colors">
                    <div class="px-6 py-5 border-b border-slate-100 dark:border-gray-800 flex items-center gap-3 bg-slate-50 dark:bg-transparent">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                        <h3 class="font-black text-slate-900 dark:text-white text-base">نظام الأتمتة والحماية</h3>
                    </div>
                    <div class="p-6 space-y-6">
                        <!-- Success Message -->
                        <div v-if="$page.props.flash.success" class="mb-4 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-sm font-black flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            {{ $page.props.flash.success }}
                        </div>
                        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-[#0f172a]/40 rounded-2xl transition-colors">
                            <div class="pl-4">
                                <h4 class="text-sm font-black text-slate-900 dark:text-white">إلغاء حجز تلقائي ذكي</h4>
                                <p class="text-xs font-medium text-slate-500 dark:text-gray-400 mt-1 leading-relaxed">إرجاع حالة المحضر لـ "متاح" تلقائياً إذا لم يتم تعميده خلال 48 ساعة.</p>
                            </div>
                            <button @click="form.auto_expire_reservations = !form.auto_expire_reservations" class="w-12 h-7 rounded-full relative transition-all shrink-0 flex items-center px-1" :class="form.auto_expire_reservations ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-gray-700'">
                                <span class="w-5 h-5 bg-white rounded-full shadow-md transition-transform transform duration-300" :class="form.auto_expire_reservations ? '-translate-x-0' : 'translate-x-5'"></span>
                            </button>
                        </div>

                        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-[#0f172a]/40 rounded-2xl transition-colors">
                            <div class="pl-4">
                                <h4 class="text-sm font-black text-slate-900 dark:text-white">وضع الصيانة (Lockdown)</h4>
                                <p class="text-xs font-medium text-slate-500 dark:text-gray-400 mt-1 leading-relaxed">منع الزوار من تصفح الموقع وعرض صفحة "جاري الصيانة".</p>
                            </div>
                            <button @click="form.maintenance_mode = !form.maintenance_mode" class="w-12 h-7 rounded-full relative transition-all shrink-0 flex items-center px-1" :class="form.maintenance_mode ? 'bg-rose-500' : 'bg-slate-300 dark:bg-gray-700'">
                                <span class="w-5 h-5 bg-white rounded-full shadow-md transition-transform transform duration-300" :class="form.maintenance_mode ? '-translate-x-0' : 'translate-x-5'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Form Footer Actions -->
                <div class="flex justify-end gap-3 pt-2">
                    <button @click="form.reset()" class="px-6 py-3 rounded-xl font-bold text-sm bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-800 transition shadow-sm">إعادة تعيين</button>
                    <button @click="submit" :disabled="form.processing"
                            class="px-8 py-3 rounded-xl font-black text-sm bg-gradient-to-br from-emerald-600 to-emerald-500 text-white shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/40 transition transform active:scale-95 flex items-center gap-2"
                            :class="{ 'opacity-70 cursor-not-allowed': form.processing }">
                        <svg v-if="form.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        {{ form.processing ? 'جاري الحفظ...' : 'حفظ وإرسال التغييرات' }}
                    </button>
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
