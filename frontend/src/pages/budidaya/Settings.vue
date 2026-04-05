<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { User, Lock, Camera, Loader2, CheckCircle2 } from 'lucide-vue-next';
import api from '../../core/api/api';

const isLoading = ref(false);
const isSavingProfile = ref(false);
const isSavingPassword = ref(false);

const profileForm = ref({
    name: '',
    email: ''
});

const passwordForm = ref({
    current_password: '',
    password: '',
    password_confirmation: ''
});

const alertMessage = ref('');
const alertType = ref<'success' | 'error' | ''>('');

const fetchProfile = async () => {
    try {
        isLoading.value = true;
        const res: any = await api.get('/user');
        profileForm.value.name = res.data.name;
        profileForm.value.email = res.data.email;
    } catch (err: any) {
        console.error('Failed to load profile', err);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchProfile);

const handleProfileUpdate = async () => {
    isSavingProfile.value = true;
    alertMessage.value = '';
    try {
        const res: any = await api.put('/user/profile', profileForm.value);
        localStorage.setItem('user', JSON.stringify(res.data.user));
        alertType.value = 'success';
        alertMessage.value = 'Profil berhasil diperbarui.';
        setTimeout(() => alertMessage.value = '', 3000);
    } catch (err: any) {
        alertType.value = 'error';
        alertMessage.value = err.response?.data?.message || 'Gagal memperbarui profil.';
    } finally {
        isSavingProfile.value = false;
    }
};

const handlePasswordUpdate = async () => {
    isSavingPassword.value = true;
    alertMessage.value = '';
    try {
        await api.put('/user/password', passwordForm.value);
        alertType.value = 'success';
        alertMessage.value = 'Password berhasil diubah.';
        passwordForm.value = { current_password: '', password: '', password_confirmation: '' };
        setTimeout(() => alertMessage.value = '', 3000);
    } catch (err: any) {
        alertType.value = 'error';
        alertMessage.value = err.response?.data?.message || 'Gagal mengubah password.';
    } finally {
        isSavingPassword.value = false;
    }
};
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-start">
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Pengaturan Profil</h1>
    </div>

    <!-- Alert -->
    <div v-if="alertMessage" :class="['p-4 rounded-xl flex items-center gap-3 transition-colors', alertType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-100' : 'bg-rose-50 text-rose-800 border border-rose-100']">
        <CheckCircle2 v-if="alertType === 'success'" class="text-emerald-500" :size="20" />
        <span class="font-medium text-sm">{{ alertMessage }}</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Profile Photo (Mock UI) -->
        <div class="col-span-1">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col items-center text-center">
                <div class="relative group cursor-pointer">
                    <div class="w-32 h-32 rounded-full bg-emerald-50 border-4 border-white shadow-md flex items-center justify-center overflow-hidden transition-all duration-300 group-hover:bg-emerald-100">
                        <User class="text-emerald-300" :size="48" />
                    </div>
                    <!-- Hover overlay -->
                    <div class="absolute inset-0 bg-slate-900/40 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300 backdrop-blur-sm">
                        <Camera class="text-white" :size="24" />
                    </div>
                </div>
                <h3 class="mt-4 font-semibold text-slate-800">{{ profileForm.name || 'User' }}</h3>
                <p class="text-sm text-slate-500">{{ profileForm.email }}</p>
                <button class="mt-4 text-sm font-medium text-emerald-600 bg-emerald-50 hover:bg-emerald-100 px-4 py-2 rounded-lg transition-colors">
                    Ubah Foto Profil
                </button>
            </div>
        </div>

        <div class="col-span-1 md:col-span-2 space-y-6">
            
            <!-- Update Info Form -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 relative">
                <div v-if="isLoading" class="absolute inset-0 bg-white/60 backdrop-blur-sm flex items-center justify-center z-10 rounded-2xl">
                    <Loader2 class="animate-spin text-emerald-500" :size="24" />
                </div>
                <div class="flex items-center gap-2 mb-6 border-b border-slate-100 pb-4">
                    <User class="text-emerald-500" :size="20" />
                    <h2 class="text-lg font-semibold text-slate-800">Informasi Pribadi</h2>
                </div>
                
                <form @submit.prevent="handleProfileUpdate" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap</label>
                        <input v-model="profileForm.name" type="text" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm text-slate-800" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email Akses</label>
                        <input v-model="profileForm.email" type="email" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm text-slate-800" />
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" :disabled="isSavingProfile" class="h-10 px-6 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium text-sm transition-colors shadow-sm inline-flex items-center justify-center min-w-[120px]">
                            <Loader2 v-if="isSavingProfile" class="animate-spin mr-2" :size="16" />
                            Simpan Profil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Update Password Form -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-6 border-b border-slate-100 pb-4">
                    <Lock class="text-rose-500" :size="20" />
                    <h2 class="text-lg font-semibold text-slate-800">Ubah Password</h2>
                </div>

                <form @submit.prevent="handlePasswordUpdate" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Password Saat Ini</label>
                        <input v-model="passwordForm.current_password" type="password" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm text-slate-800" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Password Baru</label>
                            <input v-model="passwordForm.password" type="password" required minlength="8" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm text-slate-800" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Konfirmasi Password</label>
                            <input v-model="passwordForm.password_confirmation" type="password" required minlength="8" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm text-slate-800" />
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" :disabled="isSavingPassword" class="h-10 px-6 bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-medium text-sm transition-colors shadow-sm inline-flex items-center justify-center min-w-[120px]">
                            <Loader2 v-if="isSavingPassword" class="animate-spin mr-2" :size="16" />
                            Update Password
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
  </div>
</template>
