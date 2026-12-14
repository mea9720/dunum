<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="تسجيل الدخول" />

        <!-- Aesthetic Header inside the box -->
        <div class="mb-8 text-right">
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">أهلاً بعودتك!</h2>
            <p class="mt-2 text-sm font-bold text-slate-500 dark:text-gray-400">يرجى تسجيل الدخول للمتابعة إلى حسابك.</p>
        </div>

        <div v-if="status" class="mb-6 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-sm font-bold text-emerald-700 dark:text-emerald-400 flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Email Field -->
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">البريد الإلكتروني</label>
                <div class="relative">
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" /></svg>
                    </div>
                    <input id="email" type="email" v-model="form.email" required autofocus autocomplete="username" placeholder="أدخل بريدك الإلكتروني"
                           class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <!-- Password Field -->
            <div class="space-y-1.5">
                <div class="flex justify-between items-center">
                    <label for="password" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">كلمة المرور</label>
                    <Link v-if="canResetPassword" :href="route('password.request')"
                          class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 transition underline-offset-4 hover:underline">
                        نسيت كلمة المرور؟
                    </Link>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                    </div>
                    <input id="password" type="password" v-model="form.password" required autocomplete="current-password" placeholder="••••••••"
                           class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                </div>
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <!-- Options & Remember -->
            <div class="flex items-center">
                <label class="flex items-center cursor-pointer group">
                    <div class="relative flex items-center justify-center">
                        <Checkbox name="remember" v-model:checked="form.remember" class="rounded-md border-slate-300 dark:border-gray-600 text-emerald-600 shadow-sm focus:ring-emerald-500 w-4 h-4 transition cursor-pointer" />
                    </div>
                    <span class="mr-2 text-sm font-bold text-slate-600 dark:text-gray-300 transition group-hover:text-slate-900 dark:group-hover:text-white">تذكرني على هذا الجهاز</span>
                </label>
            </div>

            <!-- Primary Submission -->
            <div>
                <button type="submit" :class="{ 'opacity-60 cursor-wait': form.processing }" :disabled="form.processing"
                        class="w-full py-4 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black rounded-2xl shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 transition transform active:scale-[0.98] flex items-center justify-center gap-2 relative overflow-hidden group">
                    <div class="absolute inset-0 bg-white/20 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-700 ease-in-out pointer-events-none skew-x-12"></div>
                    <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span class="text-lg">{{ form.processing ? 'جاري التحقق...' : 'تسجيل الدخول' }}</span>
                </button>
            </div>
            
            <div class="pt-4 text-center border-t border-slate-100 dark:border-slate-700/50">
                <p class="text-sm font-bold text-slate-500 dark:text-gray-400">
                    ليس لديك حساب بعد؟
                    <Link :href="route('register')" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 font-black tracking-wide underline-offset-4 hover:underline transition">
                        أنشئ حسابك الآن
                    </Link>
                </p>
            </div>
        </form>
    </GuestLayout>
</template>
