<template>
  <div class="min-h-screen bg-gradient-to-br from-[#b66dff]/10 via-white to-purple-50/30 flex items-center justify-center p-6 text-roboto overflow-y-auto custom-scrollbar">
    <div class="max-w-4xl w-full purple-card p-10 animate-in fade-in slide-in-from-bottom-4 duration-500 shadow-2xl my-10 relative">
      <div class="text-center mb-10">
        <!-- Branding Match -->
        <div class="w-14 h-14 bg-[#b66dff] rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-purple-500/20 rotate-3 group hover:rotate-0 transition-transform duration-300">
          <LayoutDashboard class="text-white" :size="24" />
        </div>
        <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Daftar akun</h1>
        <p class="text-gray-400 text-sm font-medium mt-1">Pilih tipe bisnis Anda dan mulai kelola sekarang</p>
        
        <div v-if="errorMessage" class="mt-6 p-4 bg-pink-50 border border-pink-100 text-pink-600 text-[10px] font-bold uppercase tracking-widest rounded-xl animate-in shake duration-300 text-center">
            {{ errorMessage }}
        </div>
      </div>

      <form @submit.prevent="handleRegister" class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        <!-- Left: Account Details -->
        <div class="space-y-6">
            <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-6 pb-2 border-b border-gray-50">Informasi akun</h3>
            
            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Nama lengkap</label>
                <div class="relative group">
                    <User class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
                    <input v-model="formData.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" placeholder="Contoh: Budi Santoso" required />
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Nama bisnis</label>
                <div class="relative group">
                    <Briefcase class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
                    <input v-model="formData.business_name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" placeholder="Contoh: Toko Berkah" required />
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Alamat email</label>
                <div class="relative group">
                    <Mail class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
                    <input v-model="formData.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" placeholder="nama@email.com" required />
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Kata sandi</label>
                <div class="relative group">
                    <Lock class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
                    <input v-model="formData.password" type="password" class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" placeholder="••••••••" required />
                </div>
            </div>
        </div>

        <!-- Right: Category Selection -->
        <div class="space-y-6">
            <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-6 pb-2 border-b border-gray-50">Kategori bisnis</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div 
                    v-for="cat in categories" 
                    :key="cat.id"
                    @click="formData.category = cat.id"
                    :class="[
                        'p-5 rounded-2xl border transition-all duration-300 cursor-pointer flex flex-col items-center text-center group hover:shadow-xl hover:-translate-y-1',
                        formData.category === cat.id 
                            ? 'bg-[#b66dff] border-[#b66dff] text-white shadow-lg shadow-purple-500/20' 
                            : 'bg-white border-gray-100 text-gray-400 hover:border-purple-200'
                    ]"
                >
                    <div :class="[
                        'w-12 h-12 rounded-xl flex items-center justify-center mb-4 transition-colors duration-300 shadow-sm',
                        formData.category === cat.id ? 'bg-white/20 text-white' : 'bg-gray-50 text-gray-400 shadow-inner'
                    ]">
                        <component :is="cat.icon" :size="24" />
                    </div>
                    <h4 :class="['text-xs font-bold tracking-widest uppercase mb-1', formData.category === cat.id ? 'text-white' : 'text-gray-700']">{{ cat.label }}</h4>
                    <p :class="['text-[9px] font-medium leading-relaxed', formData.category === cat.id ? 'text-white/70' : 'text-gray-400']">{{ cat.desc }}</p>
                    
                    <div v-if="formData.category === cat.id" class="mt-4 w-5 h-1 bg-white rounded-full"></div>
                </div>
            </div>
        </div>

        <!-- Submit Button Footer -->
        <div class="lg:col-span-2 pt-10 border-t border-gray-50 mt-4 flex flex-col items-center gap-6">
            <button 
                type="submit" 
                :disabled="isLoading"
                id="btn-register-submit"
                class="btn-purple max-w-sm w-full py-4 text-xs tracking-widest flex items-center justify-center gap-2 group shadow-xl shadow-purple-500/10"
            >
                <span v-if="!isLoading">Daftar sekarang</span>
                <ArrowRight v-if="!isLoading" :size="16" class="group-hover:translate-x-1 transition-transform" />
                <div v-else class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
            </button>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                Sudah punya akun? 
                <RouterLink to="/login" class="text-[#b66dff] hover:underline ml-1">Masuk</RouterLink>
            </p>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { 
    User, 
    Mail, 
    Lock, 
    ArrowRight, 
    Briefcase, 
    ShoppingCart, 
    Sprout, 
    Factory,
    LayoutDashboard
} from 'lucide-vue-next';
import api from '../core/api/api';

const router = useRouter();
const isLoading = ref(false);
const errorMessage = ref('');

const formData = ref({
    name: '',
    email: '',
    password: '',
    business_name: '',
    category: ''
});

const categories = [
    { id: 'retail', icon: ShoppingCart, label: 'Retail', desc: 'Shop & grocery management' },
    { id: 'budidaya', icon: Sprout, label: 'Budidaya', desc: 'Agriculture & farming logs' },
    { id: 'jasa', icon: Briefcase, label: 'Jasa', desc: 'Professional service desk' },
    { id: 'manufaktur', icon: Factory, label: 'Manufaktur', desc: 'Production & factory ops' },
];

const handleRegister = async () => {
    if (!formData.value.category) {
        errorMessage.value = 'Silakan pilih kategori bisnis untuk melanjutkan';
        return;
    }
    
    isLoading.value = true;
    errorMessage.value = '';
    
    try {
        const response: any = await api.post('/register', {
            name: formData.value.name,
            email: formData.value.email,
            password: formData.value.password,
            business_name: formData.value.business_name,
            category: formData.value.category.toLowerCase()
        });
        
        console.log('Registration success:', response);
        window.alert('Registrasi berhasil! Silakan masuk dengan akun baru Anda.');
        router.push('/login');
    } catch (error: any) {
        console.error('Registration failed:', error);
        errorMessage.value = error.response?.data?.message || 'Registrasi gagal. Silakan periksa inputan Anda.';
    } finally {
        isLoading.value = false;
    }
};
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(182, 109, 255, 0.1);
  border-radius: 10px;
}
</style>
