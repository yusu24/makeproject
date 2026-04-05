<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { 
    User, 
    Mail, 
    Lock, 
    ArrowRight, 
    Briefcase, // Jasa
    ShoppingCart, // Retail
    Sprout, // Budidaya
    Factory // Manufaktur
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
    { id: 'retail', icon: ShoppingCart, label: 'Retail', desc: 'Stores & Shops' },
    { id: 'budidaya', icon: Sprout, label: 'Budidaya', desc: 'Agriculture & Farming' },
    { id: 'manufaktur', icon: Factory, label: 'Manufaktur', desc: 'Production & Factory' },
    { id: 'jasa', icon: Briefcase, label: 'Jasa', desc: 'Service Business' },
];

const handleRegister = async () => {
    if (!formData.value.category) {
        alert('Please select a business category');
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
        router.push('/login');
    } catch (error: any) {
        console.error('Registration failed:', error);
        errorMessage.value = error.response?.data?.message || 'Registration failed. Please try again.';
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <div class="max-w-2xl w-full glass-card p-8 animate-in fade-in zoom-in duration-300">
      <div class="text-center mb-8">
        <h1 class="text-2xl font-bold text-slate-800">Create Account</h1>
        <p class="text-slate-500 mt-2">Join MakeProject and manage your business efficiently</p>
      </div>

        <div v-if="errorMessage" class="mb-6 p-3 bg-rose-50 border border-rose-100 text-rose-600 text-sm rounded-xl text-center">
            {{ errorMessage }}
        </div>

      <form @submit.prevent="handleRegister" class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <!-- Left Column: Account Details -->
        <div class="space-y-5">
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Account Information</h3>
            
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                <div class="relative">
                    <User class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                    <input v-model="formData.name" type="text" class="input-field w-full pl-10" placeholder="John Doe" required />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Business Name</label>
                <div class="relative">
                    <Briefcase class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                    <input v-model="formData.business_name" type="text" class="input-field w-full pl-10" placeholder="Your Business" required />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <div class="relative">
                    <Mail class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                    <input v-model="formData.email" type="email" class="input-field w-full pl-10" placeholder="you@company.com" required />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <Lock class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                    <input v-model="formData.password" type="password" class="input-field w-full pl-10" placeholder="••••••••" required />
                </div>
            </div>
        </div>

        <!-- Right Column: Category Selection -->
        <div>
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Select Business Category</h3>
            <div class="grid grid-cols-1 gap-3">
                <div 
                    v-for="cat in categories" 
                    :key="cat.id"
                    @click="formData.category = cat.id"
                    :class="[
                        'p-3 rounded-xl border cursor-pointer transition-all flex items-center gap-4 hover:shadow-md',
                        formData.category === cat.id 
                            ? 'bg-primary/5 border-primary ring-1 ring-primary' 
                            : 'bg-white border-slate-200 hover:border-primary/50'
                    ]"
                >
                    <div :class="[
                        'w-10 h-10 rounded-lg flex items-center justify-center transition-colors',
                        formData.category === cat.id ? 'bg-primary text-white' : 'bg-slate-100 text-slate-500'
                    ]">
                        <component :is="cat.icon" :size="20" />
                    </div>
                    <div>
                        <h4 :class="['font-bold text-sm', formData.category === cat.id ? 'text-primary' : 'text-slate-800']">{{ cat.label }}</h4>
                        <p class="text-xs text-slate-500">{{ cat.desc }}</p>
                    </div>
                     <div v-if="formData.category === cat.id" class="ml-auto w-2 h-2 rounded-full bg-primary"></div>
                </div>
            </div>
        </div>

        <!-- Submit Button (Spans both cols) -->
        <div class="md:col-span-2 pt-4 border-t border-slate-100 mt-2">
            <button 
                type="submit" 
                :disabled="isLoading"
                class="btn-primary w-full flex items-center justify-center gap-2 group"
            >
                <span v-if="!isLoading">Register Account</span>
                <ArrowRight v-if="!isLoading" :size="18" class="group-hover:translate-x-1 transition-transform" />
                <span v-else class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            </button>
             <div class="mt-4 text-center text-sm text-slate-500">
                Already have an account? 
                <RouterLink to="/login" class="font-bold text-primary hover:text-primary/80 transition-colors">
                Sign In
                </RouterLink>
            </div>
        </div>
      </form>
    </div>
  </div>
</template>
