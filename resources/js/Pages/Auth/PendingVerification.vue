<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <GuestLayout>
        <Head title="الحساب قيد المراجعة" />

        <div class="py-4 text-center flex flex-col items-center">
            <!-- Animated Warning/Timepiece visual badge -->
            <div class="w-20 h-20 rounded-3xl bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center border border-teal-100 dark:border-teal-900/30 shadow-lg shadow-teal-500/5 mb-6 relative animate-pulse">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>

            <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-3 tracking-tight">تم استلام طلبك بنجاح!</h2>
            
            <p class="text-sm font-black text-emerald-600 dark:text-emerald-400 mb-5 bg-emerald-50 dark:bg-emerald-950/30 px-4 py-1.5 rounded-full border border-emerald-200 dark:border-emerald-800/40">
                مرحباً بك في عائلة دُنُم العقارية
            </p>

            <div class="p-6 bg-slate-50 dark:bg-[#0f172a]/40 border border-slate-200/60 dark:border-gray-800/60 rounded-2xl text-right mb-6 leading-relaxed shadow-inner">
                <p class="text-sm font-bold text-slate-600 dark:text-gray-300">
                    ⏳ إن حسابك كمكتب عقاري **تحت المراجعة والتدقيق حالياً** من قِبل الإدارة العامة.
                </p>
                <p class="text-sm font-bold text-slate-500 dark:text-gray-400 mt-3">
                    سيتواصل معك فريق الدعم الفني والعملاء قريباً عبر رقم الهاتف المسجل لتفعيل لوحة التحكم الخاصة بشركتك والبدء في إدراج عروضك ومحاضرك فوراً.
                </p>
            </div>

            <div class="w-full pt-4 border-t border-slate-100 dark:border-gray-800 flex flex-col sm:flex-row gap-3 justify-center items-center">
                <Link :href="route('home')" class="w-full sm:w-auto px-6 py-3 bg-teal-600 hover:bg-teal-500 text-white text-sm font-black rounded-xl shadow-lg transition active:scale-95 text-center cursor-pointer">
                    تصفح الموقع العام
                </Link>
                
                <Link :href="route('logout')" method="post" as="button" class="w-full sm:w-auto px-6 py-3 bg-slate-100 dark:bg-[#1e293b] hover:bg-slate-200 dark:hover:bg-slate-800 text-slate-600 dark:text-gray-400 text-sm font-bold rounded-xl border border-slate-200 dark:border-gray-700 transition active:scale-95 text-center cursor-pointer">
                    تسجيل الخروج
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
