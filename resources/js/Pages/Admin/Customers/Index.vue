<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AdminSidebar from '@/Components/AdminSidebar.vue';
import AdminHeader from '@/Components/AdminHeader.vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    customers: Object,
    governorates: Array,
    filters: Object
});

const search = ref(props.filters.search || '');
watch(search, debounce((val) => {
    router.get(route('admin.customers'), { search: val }, { preserveState: true, replace: true });
}, 300));

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const form = useForm({
    id: null,
    name: '',
    phone: '+96309', // prefill required start
    email: '',
    location: '',
    notes: '',
    password: '',
    password_confirmation: '',
    type: 'individual'
});

const openCreate = () => {
    isEditing.value = false;
    form.reset();
    form.clearErrors();
    form.type = 'individual';
    form.phone = '+96309';
    showModal.value = true;
};

const openEdit = (cust) => {
    isEditing.value = true;
    form.clearErrors();
    form.id = cust.id;
    form.name = cust.name;
    form.phone = cust.phone;
    form.email = cust.email;
    form.location = cust.location;
    form.notes = cust.notes;
    form.password = '';
    form.password_confirmation = '';
    form.type = 'individual';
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
        'حذف بيانات العميل',
        'هل أنت متأكد من حذف هذا العميل نهائياً؟ سيتم مسح بيانات السجل بالكامل وحذف صلاحيات الدخول.',
        'danger',
        () => router.delete(route('admin.directory.destroy', { customer: id }))
    );
};

const formatDate = (d) => new Date(d).toLocaleDateString('ar-EG');
</script>

<template>
    <Head title="دليل العملاء" />
    
    <div dir="rtl" class="flex h-screen bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-gray-200 font-sans overflow-hidden transition-colors">
        <AdminSidebar />

        <main class="flex-1 flex flex-col overflow-y-auto">
            <AdminHeader title="دليل العملاء" subtitle="إدارة بيانات المستثمرين والمشترين المستقلين وتتبع التواصل" icon="users" />

            <div class="p-8 space-y-6">
                <!-- Top ActionBar -->
                <div class="flex justify-between items-center gap-4">
                    <div class="relative w-72">
                        <input v-model="search" type="text" placeholder="ابحث بالاسم أو الهاتف..." 
                               class="w-full pr-10 pl-4 py-2.5 rounded-xl bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-gray-700 shadow-sm focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 dark:text-white text-sm outline-none transition font-medium" />
                        <svg class="w-5 h-5 absolute right-3 top-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>

                    <button @click="openCreate" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-black text-sm shadow-lg shadow-emerald-600/20 transition transform hover:-translate-y-0.5 active:translate-y-0 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        إضافة عميل جديد
                    </button>
                </div>

                <!-- Dynamic Table Grid -->
                <div class="bg-white dark:bg-[#1e293b] rounded-3xl border border-slate-200 dark:border-gray-800 shadow-sm overflow-hidden transition-colors">
                    <div class="overflow-x-auto">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 dark:bg-black/20 text-slate-500 dark:text-gray-400 text-xs font-black uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-4">العميل</th>
                                    <th class="px-6 py-4">بيانات التواصل</th>
                                    <th class="px-6 py-4">المنطقة</th>
                                    <th class="px-6 py-4">تاريخ التسجيل</th>
                                    <th class="px-6 py-4 text-center">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                <tr v-for="cust in customers.data" :key="cust.id" class="hover:bg-slate-50 dark:hover:bg-white/[0.02] transition">
                                    <td class="px-6 py-5 font-bold text-slate-900 dark:text-white text-base">{{ cust.name }}</td>
                                    <td class="px-6 py-4">
                                        <div class="font-mono text-emerald-600 dark:text-emerald-400 font-bold">{{ cust.phone || '-' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-500">{{ cust.email || '' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-gray-300 font-medium">{{ cust.location || '-' }}</td>
                                    <td class="px-6 py-4 text-slate-400 dark:text-gray-500 font-mono text-xs">{{ formatDate(cust.created_at) }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex justify-center gap-2">
                                            <button @click="openEdit(cust)" class="p-2 bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white rounded-xl transition" title="تعديل">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            <button @click="confirmDelete(cust.id)" class="p-2 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-600 hover:text-white rounded-xl transition" title="حذف">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="customers.data.length === 0">
                                    <td colspan="5" class="px-6 py-16 text-center text-slate-400 font-bold bg-slate-50 dark:bg-black/10">لا يوجد عملاء مسجلين حالياً.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

        <!-- Dynamic Slide Over Modal for Creation / Edit -->
        <transition enter-active-class="transition ease-out duration-300" enter-from-class="opacity-0 scale-95" enter-to-class="opacity-100 scale-100" leave-active-class="transition ease-in duration-200" leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
            <div v-if="showModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
                <div class="bg-white dark:bg-[#1e293b] w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 dark:border-gray-700 overflow-hidden relative">
                    <div class="p-6 border-b border-slate-100 dark:border-gray-800 flex justify-between items-center bg-slate-50 dark:bg-transparent">
                        <h3 class="font-black text-lg text-slate-900 dark:text-white">{{ isEditing ? 'تعديل بيانات العميل' : 'إضافة عميل جديد' }}</h3>
                        <button @click="showModal = false" class="text-slate-400 hover:text-rose-500 transition"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                    </div>
                    
                    <form @submit.prevent="submitForm" class="p-6 space-y-4">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-600 dark:text-gray-400">اسم العميل الكامل *</label>
                            <input v-model="form.name" type="text" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm font-bold outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition" />
                            <div v-if="form.errors.name" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-600 dark:text-gray-400">رقم الهاتف (+96309xxxxxxxx)</label>
                                <input v-model="form.phone" type="text" placeholder="+96309XXXXXXXX" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none font-mono focus:border-emerald-500 transition" />
                                <div v-if="form.errors.phone" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.phone }}</div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-600 dark:text-gray-400">المدينة/المنطقة</label>
                                <select v-model="form.location" class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 transition cursor-pointer">
                                    <option value="">اختر المحافظة...</option>
                                    <option v-for="gov in governorates" :key="gov.id" :value="gov.name">{{ gov.name }}</option>
                                </select>
                                <div v-if="form.errors.location" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.location }}</div>
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-600 dark:text-gray-400">البريد الإلكتروني (اسم المستخدم)</label>
                            <input v-model="form.email" type="email" required class="w-full px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-gray-700 text-slate-900 dark:text-white text-sm outline-none focus:border-emerald-500 transition" />
                            <div v-if="form.errors.email" class="text-xs text-red-500 font-bold mt-1">{{ form.errors.email }}</div>
                        </div>
                        
                        <!-- Authentication Credentials -->
                        <div class="p-4 bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-gray-800 rounded-2xl space-y-4 mt-2">
                            <p class="text-xs font-black text-slate-500 dark:text-gray-400 flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg> إعدادات حساب الدخول للمنصة</p>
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
                            <div v-if="form.errors.password" class="text-xs text-red-500 font-bold">{{ form.errors.password }}</div>
                            <p v-if="isEditing" class="text-[10px] text-amber-600 dark:text-amber-400 font-medium italic">اترك كلمة المرور فارغة في حال لم ترغب بتغييرها.</p>
                        </div>

                        <div class="pt-4 flex gap-3">
                            <button type="submit" :disabled="form.processing" class="flex-1 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-black rounded-xl shadow-lg transition active:scale-95 disabled:opacity-50">
                                {{ form.processing ? 'جاري الحفظ...' : 'حفظ البيانات' }}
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
