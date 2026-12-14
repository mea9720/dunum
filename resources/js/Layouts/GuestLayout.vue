<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

const isDark = ref(true);

const toggleTheme = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    }
};

onMounted(() => {
    const saved = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (saved === 'dark' || (!saved && prefersDark)) {
        isDark.value = true;
        document.documentElement.classList.add('dark');
    } else {
        isDark.value = false;
        document.documentElement.classList.remove('dark');
    }
});
</script>

<template>
    <div class="min-h-screen bg-[#f8fafc] dark:bg-[#0f172a] flex flex-col justify-center py-12 sm:px-6 lg:px-8 relative overflow-hidden font-sans transition-colors duration-500" dir="rtl">
        
        <!-- Absolute Background Elements -->
        <div class="absolute inset-0 pointer-events-none overflow-hidden">
            <!-- Animated Gradient Orbs -->
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-emerald-500/20 dark:bg-emerald-600/20 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-teal-500/20 dark:bg-teal-600/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
            
            <!-- Mesh Pattern Overlay -->
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] dark:opacity-[0.05] dark:invert"></div>
        </div>

        <!-- Floating Theme Switcher -->
        <div class="absolute top-6 left-6 z-50">
            <button @click="toggleTheme" 
                    class="p-2.5 rounded-xl bg-white/80 dark:bg-[#1e293b]/80 backdrop-blur-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-yellow-400 shadow-lg shadow-black/5 hover:scale-110 active:scale-95 transition-all">
                <svg v-if="isDark" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path></svg>
                <svg v-else class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
            </button>
        </div>

        <div class="sm:mx-auto sm:w-full sm:max-w-md relative z-10 flex flex-col items-center justify-center">
            <Link href="/" class="group flex flex-col items-center gap-3 transition-transform hover:scale-105 duration-300">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-2xl shadow-emerald-500/20 group-hover:shadow-emerald-500/40 transition-all relative overflow-hidden">
                    <div class="absolute inset-0 bg-[linear-gradient(45deg,transparent_25%,rgba(255,255,255,0.2)_50%,transparent_75%)] bg-[length:250%_250%] animate-[shimmer_3s_infinite]"></div>
                    <svg class="w-8 h-8 text-white drop-shadow-md" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                    </svg>
                </div>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white">دُنُم <span class="text-emerald-500">Dunum</span></h1>
                <p class="text-sm font-bold text-slate-500 dark:text-gray-400 tracking-wide">منصة تطوير وإدارة الأراضي الأولى</p>
            </Link>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-lg relative z-10 px-4 sm:px-0">
            <div class="bg-white/70 dark:bg-[#1e293b]/70 backdrop-blur-xl py-8 px-6 sm:px-10 shadow-2xl shadow-slate-200/50 dark:shadow-black/50 border border-white dark:border-slate-800/50 rounded-3xl transition-all duration-300">
                <slot />
            </div>
            
            <div class="mt-8 text-center">
                <p class="text-xs font-bold text-slate-400 dark:text-gray-500 uppercase tracking-widest">
                    &copy; {{ new Date().getFullYear() }} Dunum. جميع الحقوق محفوظة.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes shimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
</style>
