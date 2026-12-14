<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const activeIndex = ref(0);
const faqs = [
    { q: 'ما هي منصة دُنُم؟', a: 'منصة رقمية متطورة لإدارة وتخطيط وبيع المخططات العقارية والمحاضر السكنية/التجارية عبر واجهات خرائط تفاعلية مبنية على تكنولوجيا الـ GIS المتطورة.' },
    { q: 'كيف أقوم بحجز محضر؟', a: 'قم باختيار المحافظة من الخريطة الرئيسية، ابحث عن المحضر الذي تريده (الذي يظهر باللون الأخضر المتاح)، اضغط عليه ثم اختر "طلب حجز" وأرسل بياناتك وسنتواصل معك فريقنا فوراً.' },
    { q: 'هل البيانات الجغرافية دقيقة؟', a: 'نعم، نحن نعتمد على دمج صور الأقمار الصناعية عالية الدقة مع مسوحات الأراضي الهندسية الفعلية المرفوعة من قبل مكاتب هندسية معتمدة، لضمان دقة الحدود والمساحات.' },
    { q: 'ما الفرق بين محضر محجوز ومباع؟', a: 'المحضر "المحجوز" يعني أن هناك مستثمراً مهتماً قد قام بالطلب وهو قيد المراجعة الإدارية حالياً. أما "المباع" فيعني أنه تم نقل ملكية المحضر بالكامل وأصبح خارج العرض.' },
    { q: 'هل المنصة متاحة لكافة المحافظات؟', a: 'نعمل حالياً على رقمنة ورفع كافة المخططات تباعاً لتشمل جميع أرجاء القطر السوري، يمكنك تصفح الخريطة لمعرفة المناطق المتوفرة والمدعومة حالياً.' }
];

const toggle = (idx) => {
    activeIndex.value = activeIndex.value === idx ? null : idx;
};
</script>

<template>
    <Head title="الأسئلة الشائعة - دُنُم" />
    
    <PublicLayout>
        <main class="max-w-3xl mx-auto px-6 py-16 md:py-24">
            
            <div class="text-center mb-16">
                <span class="px-4 py-1.5 rounded-full bg-emerald-100 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-700 dark:text-emerald-400 text-xs font-black uppercase tracking-widest mb-4 inline-block">مركز المساعدة</span>
                <h2 class="text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-4 tracking-tight">الأسئلة الشائعة</h2>
                <p class="text-slate-600 dark:text-gray-400 leading-relaxed max-w-md mx-auto">كل الإجابات التي تحتاج لمعرفتها حول كيفية استخدام المنصة والتحقق من المخططات.</p>
            </div>

            <div class="space-y-4">
                <div v-for="(faq, i) in faqs" :key="i" 
                     class="bg-white dark:bg-[#1e293b]/40 border rounded-2xl transition-all duration-300 overflow-hidden shadow-md dark:shadow-lg"
                     :class="activeIndex === i ? 'border-emerald-500/50 bg-emerald-50/50 dark:bg-[#1e293b]/80 ring-1 ring-emerald-500/10' : 'border-slate-200 dark:border-gray-800 hover:border-emerald-300 dark:hover:border-gray-700'">
                    
                    <button @click="toggle(i)" class="w-full px-6 py-5 flex items-center justify-between text-right gap-4 select-none">
                        <span class="font-bold text-base md:text-lg transition-colors" :class="activeIndex === i ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-800 dark:text-white'">{{ faq.q }}</span>
                        <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-gray-800 flex items-center justify-center transition-colors"
                             :class="{ 'bg-emerald-100 dark:bg-emerald-900/30': activeIndex === i }">
                            <svg class="w-4 h-4 text-slate-500 dark:text-gray-400 transition-transform duration-300" 
                                 :class="{ 'rotate-180 !text-emerald-600 dark:!text-emerald-400': activeIndex === i }" 
                                 fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </button>
                    
                    <transition 
                        enter-active-class="transition-[max-height,opacity] duration-300 ease-out overflow-hidden" 
                        enter-from-class="max-h-0 opacity-0" 
                        enter-to-class="max-h-96 opacity-100" 
                        leave-active-class="transition-[max-height,opacity] duration-200 ease-in overflow-hidden" 
                        leave-from-class="max-h-96 opacity-100" 
                        leave-to-class="max-h-0 opacity-0">
                        
                        <div v-show="activeIndex === i" class="px-6 pb-6">
                            <div class="h-px bg-slate-200 dark:bg-gray-700/50 mb-4 w-full"></div>
                            <p class="text-slate-600 dark:text-gray-300 leading-relaxed text-sm md:text-base font-medium">{{ faq.a }}</p>
                        </div>
                    </transition>
                </div>
            </div>

            <!-- Prompt to contact if still stuck -->
            <div class="mt-20 bg-white dark:bg-gradient-to-br dark:from-emerald-600/10 dark:to-teal-600/5 border border-emerald-200 dark:border-emerald-500/20 p-8 md:p-12 rounded-3xl text-center shadow-xl shadow-emerald-900/5 backdrop-blur transition-colors">
                <div class="w-16 h-16 bg-emerald-100 dark:bg-emerald-900/30 rounded-2xl flex items-center justify-center mx-auto mb-5">
                    <svg class="w-8 h-8 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                </div>
                <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-2">هل لديك استفسار آخر؟</h3>
                <p class="text-slate-600 dark:text-gray-400 text-sm md:text-base mb-8 max-w-md mx-auto">فريق الدعم الفني متوفر لمساعدتك في إتمام حجزك أو الإجابة عن أي تساؤلات تقنية.</p>
                
                <Link :href="route('contact')" class="inline-flex items-center gap-2 px-8 py-4 bg-emerald-600 hover:bg-emerald-500 text-white font-black rounded-2xl shadow-lg shadow-emerald-500/30 transition active:scale-95">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    تواصل معنا مباشرة
                </Link>
            </div>
        </main>
    </PublicLayout>
</template>
