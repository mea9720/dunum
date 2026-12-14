<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const sent = ref(false);
const form = ref({ name: '', email: '', message: '' });

const submitForm = () => {
    sent.value = true;
    form.value = { name: '', email: '', message: '' };
    setTimeout(() => { sent.value = false; }, 5000);
};
</script>

<template>
    <Head title="تواصل معنا - دُنُم" />
    
    <PublicLayout>
        <main class="max-w-5xl mx-auto px-6 py-16 md:py-24 grid md:grid-cols-5 gap-12 items-start">
            <!-- Info Left Column -->
            <div class="md:col-span-2 pt-4">
                <span class="px-4 py-1.5 rounded-full bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 text-xs font-black uppercase tracking-widest mb-4 inline-block">لنبقى على اتصال</span>
                <h2 class="text-4xl font-black text-slate-900 dark:text-white mb-4 leading-tight">لنبنِ المستقبل <br/><span class="text-emerald-600 dark:text-emerald-400 bg-clip-text bg-gradient-to-r from-emerald-600 to-teal-500">معاً</span></h2>
                <p class="text-slate-600 dark:text-gray-400 text-base leading-relaxed mb-10">فريق دُنُم مستعد دائماً للرد على كافة الاستفسارات الفنية، التجارية والهندسية. لا تتردد في الاتصال بنا.</p>

                <div class="space-y-5">
                    <div class="flex items-center gap-4 bg-white dark:bg-[#1e293b]/50 p-5 rounded-2xl border border-slate-200 dark:border-gray-800 shadow-md transition-colors">
                        <div class="w-12 h-12 bg-emerald-50 dark:bg-emerald-500/10 rounded-xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/30">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 dark:text-gray-500 uppercase tracking-wider">اتصل بنا</p>
                            <p class="text-base font-black text-slate-800 dark:text-white font-mono mt-0.5" dir="ltr">+963 930 000 000</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 bg-white dark:bg-[#1e293b]/50 p-5 rounded-2xl border border-slate-200 dark:border-gray-800 shadow-md transition-colors">
                        <div class="w-12 h-12 bg-teal-50 dark:bg-teal-500/10 rounded-xl flex items-center justify-center text-teal-600 dark:text-teal-400 border border-teal-100 dark:border-teal-900/30">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 dark:text-gray-500 uppercase tracking-wider">البريد الإلكتروني</p>
                            <p class="text-base font-black text-slate-800 dark:text-white mt-0.5">info@dunum-sy.com</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 bg-white dark:bg-[#1e293b]/50 p-5 rounded-2xl border border-slate-200 dark:border-gray-800 shadow-md transition-colors">
                        <div class="w-12 h-12 bg-slate-50 dark:bg-gray-700/50 rounded-xl flex items-center justify-center text-slate-600 dark:text-gray-300 border border-slate-200 dark:border-gray-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 dark:text-gray-500 uppercase tracking-wider">المقر الرئيسي</p>
                            <p class="text-base font-black text-slate-800 dark:text-white mt-0.5">دمشق، سوريا</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Elegant Contact Form -->
            <div class="md:col-span-3 bg-white dark:bg-[#1e293b] p-8 md:p-10 rounded-3xl border border-slate-200 dark:border-gray-700 shadow-2xl shadow-slate-200 dark:shadow-black/40 relative overflow-hidden transition-colors">
                <!-- Branding accent bar -->
                <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-emerald-500 via-green-400 to-teal-500"></div>
                
                <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-6">أرسل لنا رسالة</h3>

                <transition enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
                    <div v-if="sent" class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-xl text-emerald-700 dark:text-emerald-400 font-bold text-sm flex items-center gap-3">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        تم إرسال رسالتك بنجاح! سنتواصل معك قريباً.
                    </div>
                </transition>

                <form @submit.prevent="submitForm" class="space-y-6">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-2 uppercase tracking-wider">الاسم بالكامل</label>
                            <input v-model="form.name" type="text" required placeholder="محمد الأحمد"
                                   class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 rounded-xl px-4 py-3.5 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-gray-600 outline-none transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-2 uppercase tracking-wider">البريد الإلكتروني</label>
                            <input v-model="form.email" type="email" required placeholder="mail@domain.com" dir="ltr"
                                   class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 rounded-xl px-4 py-3.5 text-slate-900 dark:text-white text-right placeholder-slate-400 dark:placeholder-gray-600 outline-none transition-all">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 dark:text-gray-400 mb-2 uppercase tracking-wider">نص الرسالة</label>
                        <textarea v-model="form.message" required rows="6" placeholder="اكتب استفسارك بالتفصيل هنا..."
                                  class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 rounded-xl px-4 py-3.5 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-gray-600 outline-none transition-all resize-none"></textarea>
                    </div>

                    <button type="submit" class="w-full py-4.5 py-4 bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black text-base rounded-2xl shadow-xl shadow-emerald-500/20 dark:shadow-emerald-900/20 transition transform hover:scale-[1.01] active:scale-[0.98] flex items-center justify-center gap-3">
                        <span>إرسال الرسالة</span>
                        <svg class="w-5 h-5 rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </button>
                </form>
            </div>
        </main>
    </PublicLayout>
</template>
