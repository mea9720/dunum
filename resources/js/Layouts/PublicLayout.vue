<script setup>
import { ref, watch, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

// ── DARK MODE THEME ──
const isDark = ref(localStorage.getItem('theme') !== 'light');
const applyTheme = () => {
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    }
};
watch(isDark, applyTheme);
onMounted(applyTheme);
const toggleTheme = () => { isDark.value = !isDark.value; };
</script>

<template>
    <div dir="rtl" class="min-h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans selection:bg-emerald-500/30 transition-colors duration-300 flex flex-col overflow-x-hidden relative">
        
        <!-- Ambient Glow Decor -->
        <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none -z-10">
            <div class="absolute -top-40 -right-40 w-[600px] h-[600px] bg-emerald-500/10 rounded-full blur-[120px]"></div>
            <div class="absolute top-1/2 -left-60 w-[800px] h-[800px] bg-teal-500/5 rounded-full blur-[150px]"></div>
        </div>

        <!-- Sticky Navbar -->
        <header class="w-full z-50 bg-white/85 dark:bg-[#0f172a]/90 backdrop-blur-md border-b border-slate-200 dark:border-gray-800 shadow-sm sticky top-0 transition-colors duration-300">
            <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">

                <!-- Logo -->
                <Link :href="route('home')" class="flex items-center gap-3 group cursor-pointer">
                    <svg class="w-8 h-8 text-green-500 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                    </svg>
                    <div>
                        <h1 class="text-lg md:text-xl font-black text-slate-900 dark:text-white tracking-wide">دُنُم</h1>
                        <p class="hidden sm:block text-[10px] md:text-xs font-bold text-slate-500 dark:text-gray-400">للتطوير وإدارة الأراضي</p>
                    </div>
                </Link>

                <!-- Desktop Nav -->
                <nav class="hidden md:flex items-center gap-8 font-bold text-sm">
                    <Link :href="route('home')" 
                          :class="route().current('home') ? 'text-emerald-600 dark:text-emerald-400 border-b-2 border-emerald-500 pb-1' : 'text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition'">المخططات</Link>
                    <Link :href="route('about')" 
                          :class="route().current('about') ? 'text-emerald-600 dark:text-emerald-400 border-b-2 border-emerald-500 pb-1' : 'text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition'">عن المشروع</Link>
                    <Link :href="route('faq')" 
                          :class="route().current('faq') ? 'text-emerald-600 dark:text-emerald-400 border-b-2 border-emerald-500 pb-1' : 'text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition'">الأسئلة الشائعة</Link>
                    <Link :href="route('contact')" 
                          :class="route().current('contact') ? 'text-emerald-600 dark:text-emerald-400 border-b-2 border-emerald-500 pb-1' : 'text-slate-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-white transition'">تواصل معنا</Link>
                </nav>

                <!-- Auth & Theme -->
                <div class="flex items-center gap-3">
                    
                    <!-- Theme Switcher -->
                    <button @click="toggleTheme" 
                            class="w-9 h-9 rounded-xl flex items-center justify-center bg-slate-100 dark:bg-gray-800 hover:scale-105 transition-all shadow-sm text-slate-600 dark:text-yellow-400 border border-slate-200 dark:border-gray-700 mr-2"
                            :title="isDark ? 'الوضع المضيء' : 'الوضع الداكن'">
                        <svg v-if="isDark" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path></svg>
                        <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
                    </button>

                    <template v-if="$page.props.auth.user">
                        <Link :href="route('dashboard')"
                              class="px-4 md:px-5 py-2 md:py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs md:text-sm font-black rounded-xl transition shadow-lg shadow-emerald-500/20 transform active:scale-95 whitespace-nowrap">
                            لوحة التحكم
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="text-xs md:text-sm font-black text-slate-600 dark:text-gray-300 hover:text-slate-900 dark:hover:text-white transition whitespace-nowrap">
                            دخول
                        </Link>
                        <Link :href="route('register')"
                              class="px-3 md:px-4 py-2 md:py-2.5 bg-white dark:bg-[#1e293b] hover:bg-slate-50 dark:hover:bg-gray-700 border border-slate-200 dark:border-gray-600 text-slate-900 dark:text-white text-xs md:text-sm font-black rounded-xl transition shadow-sm whitespace-nowrap">
                            تسجيل جديد
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Dynamic Page Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Reusable Footer -->
        <footer class="border-t border-slate-200 dark:border-gray-800 py-12 bg-white/50 dark:bg-black/20 backdrop-blur-sm mt-auto">
            <div class="max-w-7xl mx-auto px-6 text-center text-sm text-slate-500 dark:text-gray-400 font-medium">
                <p dir="ltr" class="mb-2">&copy; 2026 Dunum Real Estate Platform. All rights reserved.</p>
                <p>منصة دُنُم لإدارة المخططات وتطوير الأراضي في سوريا.</p>
            </div>
        </footer>
    </div>
</template>
