<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
</script>

<template>
    <Head title="عن مشروع دُنُم" />

    <PublicLayout>
        <div class="max-w-5xl mx-auto px-6 py-16 md:py-24">
            
            <!-- Hero Section -->
            <section class="text-center mb-20">
                <span class="px-4 py-1.5 rounded-full bg-emerald-100 dark:bg-green-500/10 border border-emerald-200 dark:border-green-500/20 text-emerald-600 dark:text-green-400 text-xs font-black uppercase tracking-widest mb-4 inline-block">بناء المستقبل</span>
                <h2 class="text-4xl md:text-6xl font-black text-slate-900 dark:text-white leading-tight tracking-tight mb-6">
                    إعادة ابتكار <br/><span class="bg-clip-text text-transparent bg-gradient-to-r from-emerald-600 via-green-500 to-teal-500 dark:from-green-400 dark:via-emerald-300 dark:to-teal-400">إدارة الأراضي السورية</span>
                </h2>
                <p class="text-lg text-slate-600 dark:text-gray-400 max-w-2xl mx-auto leading-relaxed">منصة ذكية تجمع بين تكنولوجيا الـ GIS الحديثة، وإدارة البيانات الشفافة لتسهيل تداول، تقسيم، وتسويق العقارات والكتل السكنية بكفاءة غير مسبوقة.</p>
            </section>

            <!-- Features Grid -->
            <div class="grid md:grid-cols-2 gap-8 mb-24">
                <div class="bg-white dark:bg-[#1e293b]/50 border border-slate-200 dark:border-gray-800 p-8 md:p-10 rounded-3xl shadow-lg dark:shadow-2xl transition-colors">
                    <div class="w-14 h-14 bg-emerald-50 dark:bg-green-500/10 rounded-2xl flex items-center justify-center mb-6 border border-emerald-100 dark:border-green-500/20">
                        <svg class="w-7 h-7 text-emerald-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-3">الرؤية الجغرافية</h3>
                    <p class="text-slate-600 dark:text-gray-400 leading-relaxed text-base">نهدف لتحويل البيانات العقارية الورقية والمعقدة إلى خرائط تفاعلية حية تعكس الواقع، ليتمكن المستثمرون والمطورون من اتخاذ القرارات بدقة متناهية من خلال الأقمار الصناعية والتحليلات المكانية.</p>
                </div>

                <div class="bg-white dark:bg-[#1e293b]/50 border border-slate-200 dark:border-gray-800 p-8 md:p-10 rounded-3xl shadow-lg dark:shadow-2xl transition-colors">
                    <div class="w-14 h-14 bg-teal-50 dark:bg-teal-500/10 rounded-2xl flex items-center justify-center mb-6 border border-teal-100 dark:border-teal-500/20">
                        <svg class="w-7 h-7 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white mb-3">الكفاءة التشغيلية</h3>
                    <p class="text-slate-600 dark:text-gray-400 leading-relaxed text-base">نعمل على تقليل الروتين الإداري في عمليات فرز الأراضي، تقسيم المخططات التنظيمية، وإطلاق الحملات التسويقية الموجهة للمحاضر السكنية والتجارية بطريقة رقمية بنسبة 100%.</p>
                </div>
            </div>

            <!-- Story Timeline -->
            <section class="relative border-r-4 border-slate-200 dark:border-gray-800 pr-8 mr-4">
                <div class="mb-16 relative">
                    <div class="absolute top-1.5 -right-[42px] w-6 h-6 rounded-full bg-white dark:bg-[#0f172a] border-4 border-emerald-500 flex items-center justify-center"></div>
                    <h4 class="text-2xl font-black text-slate-900 dark:text-white mb-3">من أين بدأنا؟</h4>
                    <p class="text-lg text-slate-600 dark:text-gray-400 leading-relaxed">بدأت فكرة "دُنُم" من الاحتياج الملّح لتنظيم قطاع التطوير العقاري المحلي، حيث كانت تضيع المعلومات والتحديثات اللحظية للمشاريع، مما دفعنا لابتكار أول محرك خرائط سوري احترافي مخصص للتجارة العقارية.</p>
                </div>
                <div class="relative">
                    <div class="absolute top-1.5 -right-[42px] w-6 h-6 rounded-full bg-white dark:bg-[#0f172a] border-4 border-teal-500 flex items-center justify-center"></div>
                    <h4 class="text-2xl font-black text-slate-900 dark:text-white mb-3">إلى أين نحن ذاهبون؟</h4>
                    <p class="text-lg text-slate-600 dark:text-gray-400 leading-relaxed">نطمح لتغطية كافة المحافظات السورية وتزويد مكاتب التطوير بأدوات استقصاء ذكاء اصطناعي لتوقع أسعار الأراضي بناءً على الحركة التنموية في المنطقة ودعم عجلة إعادة الإعمار.</p>
                </div>
            </section>

            <div class="mt-28 text-center">
                <Link :href="route('home')" class="inline-flex items-center gap-3 px-10 py-5 bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black text-lg rounded-2xl shadow-xl shadow-emerald-500/20 dark:shadow-green-900/30 hover:scale-[1.02] transition active:scale-95">
                    استكشف المخططات الآن
                    <svg class="w-6 h-6 transform rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
