<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const currentRoute = computed(() => page.props.ziggy?.location || '');

const isUrl = (partialUrl) => {
    return window.location.pathname.includes(partialUrl);
};
</script>

<template>
    <aside class="w-72 bg-white dark:bg-[#1e293b] border-l border-gray-200 dark:border-gray-800 flex flex-col shadow-2xl z-20 relative overflow-hidden shrink-0 transition-colors duration-300">
        <!-- Subtle sidebar glow -->
        <div class="absolute top-0 left-0 w-full h-32 bg-gradient-to-b from-green-500/5 to-transparent pointer-events-none"></div>
        
        <div class="p-6 border-b border-gray-200 dark:border-gray-800 relative transition-colors duration-300">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center shadow-lg shadow-green-500/20">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <div>
                    <h1 class="text-xl font-black text-gray-900 dark:text-white tracking-wide leading-tight transition-colors duration-300">دُنُم</h1>
                    <p class="text-[10px] text-green-600 dark:text-green-500 uppercase font-bold tracking-widest opacity-80 transition-colors duration-300">لوحة التحكم</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto custom-scrollbar relative">
            <!-- Dashboard -->
            <Link :href="route('dashboard')" class="nav-item" :class="{ 'active': $page.component === 'Dashboard' || $page.component === 'Office/Dashboard' }">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg> 
                نظرة عامة
            </Link>

            <div class="pt-4 pb-1 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider px-4 transition-colors duration-300">إدارة الأصول</div>

            <Link :href="route('plots.indexAdmin')" class="nav-item" :class="{ 'active': $page.component === 'PlotsList' }">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path></svg> 
                قائمة المحاضر
            </Link>

            <Link :href="route('map.editor')" class="nav-item" :class="{ 'active': $page.component === 'MapEditor' }">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg> 
                محرر الخرائط
            </Link>

            <div class="pt-4 pb-1 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider px-4 transition-colors duration-300">الدورة التجارية</div>

            <Link :href="route('reservations.indexAdmin')" class="nav-item" :class="{ 'active': $page.component === 'ReservationsList' }">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg> 
                طلبات الحجز
            </Link>

            <template v-if="$page.props.auth.user.role === 'admin'">
                <Link :href="route('admin.sales')" class="nav-item" :class="{ 'active': $page.component === 'Admin/Sales' }">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> 
                    سجل المبيعات
                </Link>
            </template>

            <Link :href="route('admin.customers')" class="nav-item" :class="{ 'active': $page.component.startsWith('Admin/Customers') }">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg> 
                دليل العملاء
            </Link>

            <template v-if="$page.props.auth.user.role === 'admin'">
                <Link :href="route('admin.offices')" class="nav-item" :class="{ 'active': $page.component.startsWith('Admin/Offices') }">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg> 
                    المكاتب العقارية
                </Link>

                <div class="pt-4 pb-1 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider px-4 transition-colors duration-300">التقارير والنظام</div>

                <Link :href="route('admin.reports')" class="nav-item" :class="{ 'active': $page.component === 'Admin/Reports' }">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg> 
                    التحليلات والتقارير
                </Link>

                <Link :href="route('admin.settings')" class="nav-item" :class="{ 'active': $page.component === 'Admin/Settings' }">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg> 
                    إعدادات المنصة
                </Link>
            </template>
        </nav>
        
        <div class="p-4 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-black/10 transition-colors duration-300">
            <Link :href="route('logout')" method="post" as="button" class="w-full flex items-center gap-3 px-4 py-2.5 text-gray-600 dark:text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/5 rounded-xl transition text-right text-sm font-bold group">
                <svg class="w-5 h-5 group-hover:animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg> تسجيل الخروج
            </Link>
        </div>
    </aside>
</template>

<style scoped>
.nav-item {
    @apply flex items-center gap-3 px-4 py-3 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800/50 rounded-xl transition font-medium text-sm border border-transparent duration-200;
}
.nav-item.active {
    @apply bg-green-50 dark:bg-green-500/10 text-green-600 dark:text-green-400 border-green-200 dark:border-green-500/20 font-bold shadow-inner;
}
.nav-item svg {
    @apply transition-colors duration-200 opacity-70;
}
.nav-item:hover svg, .nav-item.active svg {
    @apply opacity-100;
}
.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-gray-300 dark:bg-[#334155] rounded-full;
}
</style>
