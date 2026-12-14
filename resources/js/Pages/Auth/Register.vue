<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'user', // user, office
    phone: '',
    company_name: '',
    address: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="إنشاء حساب جديد" />

        <!-- Aesthetic Header inside the box -->
        <div class="mb-8 text-right">
            <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">مرحباً بك في دُنُم!</h2>
            <p class="mt-2 text-sm font-bold text-slate-500 dark:text-gray-400">انضم إلينا اليوم وابدأ بتجربة الاستثمار العقاري الذكي.</p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Premium Role Selector Segment -->
            <div class="space-y-3 mb-6">
                <label class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">نوع الحساب</label>
                <div class="grid grid-cols-2 gap-3 p-1.5 bg-slate-100 dark:bg-[#0f172a] rounded-2xl border border-slate-200/50 dark:border-gray-800/50">
                    <button type="button" @click="form.role = 'user'"
                            class="flex flex-col items-center gap-1.5 py-3 px-2 rounded-xl border transition-all relative cursor-pointer"
                            :class="form.role === 'user' ? 'bg-white dark:bg-[#1e293b] text-emerald-600 dark:text-emerald-400 shadow-md border-emerald-500/30 font-black scale-[1.02]' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400 dark:hover:text-gray-300 opacity-70 hover:opacity-100'">
                        <span class="text-xl">👤</span>
                        <div class="text-center">
                            <p class="text-[11px] font-black leading-tight">مستثمر / فرد</p>
                            <p class="text-[8px] font-bold opacity-70 leading-relaxed mt-0.5">للبحث والحجز وإضافة العروض</p>
                        </div>
                    </button>
                    <button type="button" @click="form.role = 'office'"
                            class="flex flex-col items-center gap-1.5 py-3 px-2 rounded-xl border transition-all relative cursor-pointer"
                            :class="form.role === 'office' ? 'bg-white dark:bg-[#1e293b] text-teal-600 dark:text-teal-400 shadow-md border-teal-500/30 font-black scale-[1.02]' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-gray-400 dark:hover:text-gray-300 opacity-70 hover:opacity-100'">
                        <span class="text-xl">🏢</span>
                        <div class="text-center">
                            <p class="text-[11px] font-black leading-tight">مكتب عقاري</p>
                            <p class="text-[8px] font-bold opacity-70 leading-relaxed mt-0.5">لوحة تحكم وإدارة لمحاضرك</p>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Extra Fields for Offices (phone, company name, address) -->
            <transition 
                enter-active-class="transition ease-out duration-300 transform" 
                enter-from-class="-translate-y-4 opacity-0 scale-95" 
                enter-to-class="translate-y-0 opacity-100 scale-100"
                leave-active-class="transition ease-in duration-200 transform" 
                leave-from-class="translate-y-0 opacity-100 scale-100" 
                leave-to-class="-translate-y-4 opacity-0 scale-95">
                <div v-if="form.role === 'office'" class="space-y-4 p-4 bg-teal-50/40 dark:bg-teal-950/10 border border-teal-500/20 rounded-2xl relative overflow-hidden">
                    <!-- Company Name -->
                    <div class="space-y-1.5">
                        <label for="company_name" class="block text-[10px] font-black text-teal-700 dark:text-teal-400 uppercase tracking-wider">اسم المكتب العقاري *</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-teal-500 dark:text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                            </div>
                            <input id="company_name" type="text" v-model="form.company_name" :required="form.role === 'office'" placeholder="مثال: شركة الجوار العقارية"
                                   class="block w-full pr-11 pl-4 py-3 bg-white dark:bg-[#0f172a] border border-teal-200 dark:border-teal-900/30 rounded-xl text-slate-900 dark:text-white font-bold text-sm placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-teal-500/10 focus:border-teal-500 transition shadow-sm outline-none" />
                        </div>
                        <InputError class="mt-1" :message="form.errors.company_name" />
                    </div>

                    <!-- Phone Number -->
                    <div class="space-y-1.5">
                        <label for="phone" class="block text-[10px] font-black text-teal-700 dark:text-teal-400 uppercase tracking-wider">رقم الهاتف للتواصل *</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-teal-500 dark:text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.21.886L7.84 7.91a13.071 13.071 0 005.455 5.456l1.294-1.294a1 1 0 01.886-.21l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                            </div>
                            <input id="phone" type="text" v-model="form.phone" :required="form.role === 'office'" placeholder="مثال: 09XXXXXXXX"
                                   class="block w-full pr-11 pl-4 py-3 bg-white dark:bg-[#0f172a] border border-teal-200 dark:border-teal-900/30 rounded-xl text-slate-900 dark:text-white font-bold text-sm placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-teal-500/10 focus:border-teal-500 transition shadow-sm outline-none" />
                        </div>
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>
                </div>
            </transition>

            <!-- Name Field -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">الاسم الكامل</label>
                <div class="relative">
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                    </div>
                    <input id="name" type="text" v-model="form.name" required autofocus autocomplete="name" placeholder="مثال: محمد السعيد"
                           class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                </div>
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <!-- Email Field -->
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">البريد الإلكتروني</label>
                <div class="relative">
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" /></svg>
                    </div>
                    <input id="email" type="email" v-model="form.email" required autocomplete="username" placeholder="your@example.com"
                           class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">كلمة المرور</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        </div>
                        <input id="password" type="password" v-model="form.password" required autocomplete="new-password" placeholder="••••••••"
                               class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                    </div>
                    <InputError class="mt-1" :message="form.errors.password" />
                </div>

                <!-- Confirm Password -->
                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-xs font-black text-slate-500 dark:text-gray-400 uppercase tracking-wider">تأكيد كلمة المرور</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-slate-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        </div>
                        <input id="password_confirmation" type="password" v-model="form.password_confirmation" required autocomplete="new-password" placeholder="••••••••"
                               class="block w-full pr-11 pl-4 py-3.5 bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 rounded-2xl text-slate-900 dark:text-white font-bold placeholder-slate-400 dark:placeholder-gray-600 focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 transition shadow-sm outline-none" />
                    </div>
                    <InputError class="mt-1" :message="form.errors.password_confirmation" />
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" :class="{ 'opacity-60 cursor-wait': form.processing }" :disabled="form.processing"
                        class="w-full py-4 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black rounded-2xl shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 transition transform active:scale-[0.98] flex items-center justify-center gap-2 relative overflow-hidden group">
                    <div class="absolute inset-0 bg-white/20 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-700 ease-in-out pointer-events-none skew-x-12"></div>
                    <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span class="text-lg">{{ form.processing ? 'جاري إنشاء الحساب...' : 'تسجيل حساب جديد' }}</span>
                </button>
            </div>

            <div class="pt-4 text-center border-t border-slate-100 dark:border-slate-700/50">
                <p class="text-sm font-bold text-slate-500 dark:text-gray-400">
                    تمتلك حساباً بالفعل؟
                    <Link :href="route('login')" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 font-black tracking-wide underline-offset-4 hover:underline transition">
                        سجل دخولك الآن
                    </Link>
                </p>
            </div>
        </form>
    </GuestLayout>
</template>
