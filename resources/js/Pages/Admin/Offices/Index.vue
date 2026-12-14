<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    offices: Object,
    pendingOffices: Array,
    governorates: Array,
    filters: Object
});

const search = ref(props.filters.search || '');
watch(search, debounce((val) => {
    router.get(route('admin.offices'), { search: val }, { preserveState: true, replace: true });
}, 300));

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const form = useForm({
    id: null,
    name: '',
    phone: '+96309',
    email: '',
    location: '',
    notes: '',
    password: '',
    password_confirmation: '',
    type: 'office' // Set Default to Office
});

const openCreate = () => {
    isEditing.value = false;
    form.reset();
    form.clearErrors();
    form.type = 'office';
    form.phone = '+96309';
    showModal.value = true;
};

const openEdit = (office) => {
    isEditing.value = true;
    form.clearErrors();
    form.id = office.id;
    form.name = office.name;
    form.phone = office.phone;
    form.email = office.email;
    form.location = office.location;
    form.notes = office.notes;
    form.password = '';
    form.password_confirmation = '';
    form.type = 'office';
    showModal.value = true;
};

const submitForm = () => {
    if (isEditing.value) {
        form.put(route('admin.directory.update', { customer: form.id }), {
            onSuccess: () => { showModal.value = false; }
        });
    } else {
        form.post(route('admin.directory.store'), {
            onSuccess: () => { showModal.value = false; form.reset(); }
        });
    }
};

// Bespoke Confirmation Modal State
const showConfirmModal = ref(false);
const confirmData = ref({
    title: '',
    message: '',
    type: 'warning', // warning | danger | info
    onConfirm: null
});

const triggerConfirm = (title, message, type, callback) => {
    confirmData.value = { title, message, type, onConfirm: callback };
    showConfirmModal.value = true;
};

const executeConfirmedAction = () => {
    if (confirmData.value.onConfirm) confirmData.value.onConfirm();
    showConfirmModal.value = false;
};

const confirmDelete = (id) => {
    triggerConfirm(
        'حذف السجل نهائياً', 
        'هل أنت متأكد من حذف بيانات هذا المكتب العقاري؟ سيؤدي هذا الإجراء إلى محو بياناته بالكامل ولا يمكن التراجع عنه.', 
        'danger',
        () => router.delete(route('admin.directory.destroy', { customer: id }))
    );
};

const toggleSuspend = (office) => {
    const isSuspending = !office.is_suspended;
    triggerConfirm(
        isSuspending ? 'تعليق عمل المكتب' : 'إعادة تفعيل النشاط',
        isSuspending 
            ? 'هل أنت متأكد من تعليق عمل هذا المكتب العقاري؟ لن يستطيع هذا الحساب إتمام العمليات مؤقتاً حتى إعادة التفعيل.' 
            : 'سيتم إعادة تنشيط حساب هذا المكتب ليعود للعمل بصلاحياته الكاملة.',
        isSuspending ? 'warning' : 'info',
        () => router.post(route('admin.directory.toggleSuspend', { customer: office.id }))
    );
};

const approveOffice = (user) => {
    triggerConfirm(
        'تفعيل حساب المكتب الشريك',
        `هل توافق على تفعيل حساب مكتب "${user.company_name}"؟ سيتمكن المكتب من الدخول للوحة التحكم وسيقوم النظام آلياً بإنشاء ملف شريك له بدليل المكاتب.`,
        'info',
        () => router.post(route('admin.users.approve', { user: user.id }))
    );
};

const rejectOffice = (user) => {
    triggerConfirm(
        'رفض طلب الانضمام',
        `هل تريد رفض وحذف طلب تسجيل "${user.company_name}"؟ سيتم إزالة هذا الحساب بالكامل ولا يمكنه الدخول مرة أخرى.`,
        'danger',
        () => router.post(route('admin.users.reject', { user: user.id }))
    );
};

const formatDate = (d) => new Date(d).toLocaleDateString('ar-EG');
</script>

<template>
    <Head title="إدارة المكاتب العقارية" />
    
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors">
        <AdminSidebar />

        <main class="flex-1 flex flex-col overflow-y-auto">
            <AdminHeader title="المكاتب العقارية" subtitle="إدارة وتصنيف مكاتب وشركات التسويق العقاري الشريكة" icon="building" />

            <div class="p-8 space-y-6">
                <!-- 🚀 Premium Real-Time Verification Requests Section -->
                <div v-if="pendingOffices && pendingOffices.length > 0" class="relative bg-gradient-to-br from-emerald-50 to-teal-50/20 dark:from-emerald-950/10 dark:to-teal-950/5 rounded-3xl border-2 border-dashed border-emerald-200 dark:border-emerald-900/30 p-6 shadow-inner overflow-hidden transition-all animate-fade-in">
                    <!-- Glowing dynamic header -->
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="relative flex items-center justify-center w-5 h-5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                            </div>
                            <h3 class="font-black text-base text-emerald-800 dark:text-emerald-400">📥 طلبات تسجيل مكاتب جديدة معلّقة ({{ pendingOffices.length }})</h3>
                        </div>
                    </div>

                    <!-- Modern dynamic Cards layout for pending registrations -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div v-for="pending in pendingOffices" :key="pending.id" class="bg-white dark:bg-[#1e293b] rounded-2xl p-5 border border-slate-100 dark:border-gray-800 shadow-lg flex flex-col justify-between hover:-translate-y-0.5 transition duration-300 group">
                            <div>
                                <div class="flex items-start justify-between mb-3">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center group-hover:scale-110 transition duration-300">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                    </div>
                                    <span class="text-[10px] bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 px-2.5 py-1 rounded-full font-black border border-emerald-100 dark:border-emerald-900/20 uppercase">قيد المراجعة</span>
                                </div>
                                <h4 class="font-black text-slate-900 dark:text-white text-base mb-1.5">{{ pending.company_name || pending.name }}</h4>
                                
                                <div class="space-y-1">
                                    <p class="text-xs text-slate-500 dark:text-gray-400 font-bold flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.21.886L7.67 8.16a11.952 11.952 0 005.173 5.173l1.24-1.24a1 1 0 01.886-.21l2.2.547a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg> 
                                        <span class="font-mono font-black text-slate-700 dark:text-slate-300">{{ pending.phone }}</span>
                                    </p>
                                    <p class="text-[11px] text-slate-400 dark:text-gray-500 flex items-center gap-1.5 truncate mb-4">
                                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg> 
                                        {{ pending.email }}
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="pt-3.5 mt-4 border-t border-slate-50 dark:border-gray-800/50 flex gap-2.5">
                                <button @click="approveOffice(pending)" class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-black text-xs shadow-md shadow-emerald-600/10 hover:shadow-emerald-600/20 transition flex items-center justify-center gap-1.5 active:scale-[0.97]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                    تفعيل الحساب
                                </button>
                                <button @click="rejectOffice(pending)" class="px-4 py-2.5 bg-rose-50 dark:bg-rose-950/20 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white rounded-xl font-bold text-xs border border-rose-100 dark:border-rose-900/20 transition active:scale-[0.97]">
                                    رفض الطلب
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top ActionBar -->
                <div class="flex justify-between items-center gap-4">
                    <div class="relative w-72">
                        <input v-model="search" type="text" placeholder="ابحث باسم المكتب..." 
                               class="w-full pr-10 pl-4 py-2.5 rounded-xl bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 shadow-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 dark:text-white text-sm outline-none transition font-medium" />
                        <svg class="w-5 h-5 absolute right-3 top-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>

                    <button @click="openCreate" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-black text-sm shadow-lg shadow-indigo-600/20 transition transform hover:-translate-y-0.5 active:translate-y-0 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        إضافة مكتب جديد
                    </button>
                </div>

                <!-- Dynamic Table Grid -->
                <div class="bg-white dark:bg-[#1e293b] rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm overflow-hidden transition-colors">
                    <div class="overflow-x-auto">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 dark:bg-black/20 text-slate-500 dark:text-gray-400 text-xs font-black uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-4">اسم المكتب / الشركة</th>
                                    <th class="px-6 py-4">بيانات التواصل</th>
                                    <th class="px-6 py-4">الموقع</th>
                                    <th class="px-6 py-4">تاريخ الانضمام</th>
                                    <th class="px-6 py-4 text-center">إجراءات</th>
                                </tr>
                            </thead>
                             <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                <tr v-for="office in offices.data" :key="office.id" 
                                    class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition-all"
                                    :class="{ 'opacity-60 bg-slate-50/50 dark:bg-black/10': office.is_suspended }">
                                    <td class="px-6 py-5 font-bold text-slate-900 dark:text-white text-base">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center flex-shrink-0"
                                                 :class="{ 'bg-slate-200 text-slate-500': office.is_suspended }">
                                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                            </div>
                                            <div class="flex flex-col gap-0.5">
                                                <span :class="{ 'line-through text-slate-400 dark:text-gray-500': office.is_suspended }">{{ office.name }}</span>
                                                <span v-if="office.is_suspended" class="text-[10px] bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 px-1.5 py-0.5 rounded font-black w-fit">العمل معلّق 🚫</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-mono text-slate-700 dark:text-slate-300 font-bold">{{ office.phone || '-' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-500">{{ office.email || '' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-gray-300 font-medium">{{ office.location || '-' }}</td>
                                    <td class="px-6 py-4 text-slate-400 dark:text-gray-500 font-mono text-xs">{{ formatDate(office.created_at) }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex justify-center gap-2">
                                            <button @click="toggleSuspend(office)" 
                                                    class="p-2 text-xs font-bold rounded-xl transition-colors flex items-center gap-1"
                                                    :class="office.is_suspended ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-600 hover:text-white' : 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-600 hover:text-white'" 
                                                    :title="office.is_suspended ? 'إعادة التفعيل' : 'تعليق العمل'">
                                                <svg v-if="office.is_suspended" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            </button>
                                            <button @click="openEdit(office)" class="p-2 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white rounded-xl transition" title="تعديل">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            <button @click="confirmDelete(office.id)" class="p-2 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white rounded-xl transition" title="حذف">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="offices.data.length === 0">
                                    <td colspan="5" class="px-6 py-16 text-center text-slate-400 font-bold bg-slate-50 dark:bg-black/10">لا يوجد مكاتب عقارية مسجلة بعد.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

        <!-- Reuse the Modal specific for office naming conventions -->
        <transition enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 scale-95" enter-to-class="opacity-100 scale-100" leave-active-class="transition ease-in duration-200" leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
            <div v-if="showModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
                <div class="bg-white dark:bg-[#1e293b] w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 dark:border-gray-700 overflow-hidden relative">
                    <div class="p-6 border-b border-slate-100 dark:border-gray-800 flex justify-between items-center bg-slate-50 dark:bg-transparent">
                        <h3 class="font-black text-lg text-slate-900 dark:text-white">{{ isEditing ? 'تعديل بيانات المكتب' : 'إضافة مكتب عقاري جديد' }}</h3>
                        <button @click="showModal = false" class="text-slate-400 hover:text-rose-500 transition"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                    </div>
                    
                    <form @submit.prevent="submitForm" class="p-6 space-y-4">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-600 dark:text-gray-400">اسم المكتب التجاري *</label>
                            <input v-model="form.name" type="text" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm font-bold outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/10 transition" />
                            <div v-if="form.errors.name" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-600 dark:text-gray-400">هاتف المكتب (+96309xxxxxxxx)</label>
                                <input v-model="form.phone" type="text" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none font-mono focus:border-indigo-500 transition" />
                                <div v-if="form.errors.phone" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.phone }}</div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-600 dark:text-gray-400">مقر المكتب (المحافظة)</label>
                                <select v-model="form.location" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none focus:border-indigo-500 transition cursor-pointer">
                                    <option value="">اختر المحافظة...</option>
                                    <option v-for="gov in governorates" :key="gov.id" :value="gov.name">{{ gov.name }}</option>
                                </select>
                                <div v-if="form.errors.location" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.location }}</div>
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-600 dark:text-gray-400">بريد إلكتروني رسمي (اسم المستخدم)</label>
                            <input v-model="form.email" type="email" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none focus:border-indigo-500 transition" />
                            <div v-if="form.errors.email" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.email }}</div>
                        </div>

                        <!-- Authentication Credentials -->
                        <div class="p-4 bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-gray-800 rounded-2xl space-y-4 mt-2">
                            <p class="text-xs font-black text-slate-500 dark:text-gray-400 flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg> إعدادات حساب الدخول للمكتب</p>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="text-[11px] font-bold text-slate-600 dark:text-gray-500">كلمة المرور</label>
                                    <input v-model="form.password" type="password" :required="!isEditing" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 text-sm" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[11px] font-bold text-slate-600 dark:text-gray-500">تأكيد كلمة المرور</label>
                                    <input v-model="form.password_confirmation" type="password" :required="!isEditing" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 text-sm" />
                                </div>
                            </div>
                            <div v-if="form.errors.password" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.password }}</div>
                            <p v-if="isEditing" class="text-[10px] text-amber-600 dark:text-amber-400 font-medium italic">اترك كلمة المرور فارغة إذا لم ترغب بتغييرها.</p>
                        </div>

                        <div class="pt-4 flex gap-3">
                            <button type="submit" :disabled="form.processing" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-500 text-white font-black rounded-xl shadow-lg transition active:scale-95 disabled:opacity-50">
                                {{ form.processing ? 'جاري الحفظ...' : 'تثبيت بيانات المكتب' }}
                            </button>
                            <button type="button" @click="showModal = false" class="px-6 py-3 bg-slate-100 dark:bg-gray-800 text-slate-600 dark:text-gray-400 rounded-xl font-bold hover:bg-slate-200 dark:hover:bg-gray-700 transition">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>

        <!-- Premium Bespoke Confirmation Dialog -->
        <transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showConfirmModal" class="fixed inset-0 z-[10000] flex items-center justify-center p-4 bg-black/60 backdrop-blur-[2px]">
                <div class="bg-white dark:bg-[#1e293b] w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 dark:border-gray-800 overflow-hidden transition transform scale-100">
                    <div class="p-6 text-center space-y-4">
                        <!-- Danger Icon -->
                        <div v-if="confirmData.type === 'danger'" class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <!-- Warning Icon -->
                        <div v-if="confirmData.type === 'warning'" class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <!-- Info Icon -->
                        <div v-if="confirmData.type === 'info'" class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>

                        <div class="space-y-1.5">
                            <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ confirmData.title }}</h3>
                            <p class="text-sm text-slate-500 dark:text-gray-400 font-medium leading-relaxed px-4">{{ confirmData.message }}</p>
                        </div>

                        <div class="pt-2 flex gap-3">
                            <button @click="executeConfirmedAction" 
                                    class="flex-1 py-3 font-black text-white rounded-xl transition active:scale-95 text-sm shadow-lg"
                                    :class="{
                                        'bg-rose-600 hover:bg-rose-500 shadow-rose-600/20': confirmData.type === 'danger',
                                        'bg-amber-500 hover:bg-amber-400 shadow-amber-500/20': confirmData.type === 'warning',
                                        'bg-blue-600 hover:bg-blue-500 shadow-blue-600/20': confirmData.type === 'info',
                                    }">
                                تأكيد المتابعة
                            </button>
                            <button @click="showConfirmModal = false" class="px-6 py-3 bg-slate-100 dark:bg-gray-800 text-slate-600 dark:text-gray-400 font-bold rounded-xl hover:bg-slate-200 dark:hover:bg-gray-700 transition text-sm">
                                إلغاء
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>
