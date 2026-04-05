<template>
  <div class="min-h-screen bg-gradient-to-br from-[#b66dff]/10 via-white to-purple-50/30 flex items-center justify-center p-6 text-roboto">
    <div class="max-w-md w-full purple-card p-10 animate-in fade-in slide-in-from-bottom-4 duration-500 shadow-2xl">
      <div class="text-center mb-10">
        <!-- Branding Match -->
        <div class="w-14 h-14 bg-[#b66dff] rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-xl shadow-purple-500/20 rotate-3 group hover:rotate-0 transition-transform duration-300">
          <LayoutDashboard class="text-white" :size="24" />
        </div>
        <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Welcome back</h1>
        <p class="text-gray-400 text-sm font-medium mt-1">Sign in to manage your workspace</p>
        
        <div v-if="errorMessage" class="mt-6 p-4 bg-pink-50 border border-pink-100 text-pink-600 text-[10px] font-bold uppercase tracking-widest rounded-xl animate-in shake duration-300">
            {{ errorMessage }}
        </div>
      </div>

      <form @submit.prevent="handleLogin" class="space-y-6">
        <div>
          <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2 ml-1">Email address</label>
          <div class="relative">
            <User class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
            <input 
              v-model="email"
              type="email" 
              class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" 
              placeholder="e.g. admin@example.com"
              required
            />
          </div>
        </div>

        <div>
           <div class="flex items-center justify-between mb-2">
            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Password</label>
            <a href="#" class="text-[10px] font-bold text-[#b66dff] hover:underline uppercase tracking-wider">Forgot?</a>
          </div>
          <div class="relative">
            <Lock class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-focus-within:text-[#b66dff] transition-colors" :size="18" />
            <input 
              v-model="password"
              type="password" 
              class="w-full bg-gray-50 border border-gray-100 rounded-xl pl-12 pr-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all placeholder-gray-300" 
              placeholder="••••••••"
              required
            />
          </div>
        </div>

        <button 
          type="submit" 
          :disabled="isLoading"
          class="btn-purple w-full py-4 text-xs tracking-widest flex items-center justify-center gap-2 group shadow-lg shadow-purple-500/20"
        >
          <span v-if="!isLoading">Sign in</span>
          <ArrowRight v-if="!isLoading" :size="16" class="group-hover:translate-x-1 transition-transform" />
          <div v-else class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
        </button>
      </form>

      <!-- Quick Access Refined -->
      <div class="mt-10 pt-8 border-t border-gray-50">
        <p class="text-[9px] font-bold text-gray-300 uppercase tracking-[0.2em] text-center mb-6">Quick access demo</p>
        <div class="grid grid-cols-2 gap-4">
          <button 
            @click="email = 'owner.jasa@needle.com'; password = 'password'; handleLogin()"
            class="p-4 rounded-xl bg-purple-50/50 border border-purple-50 text-[#b66dff] hover:bg-[#b66dff] hover:text-white transition-all text-left group shadow-sm hover:shadow-purple-500/20"
          >
            <p class="text-[8px] font-black uppercase tracking-widest opacity-60">Module jasa</p>
            <p class="text-[10px] font-bold mt-1">Owner login →</p>
          </button>
          <button 
            @click="email = 'owner.retail@needle.com'; password = 'password'; handleLogin()"
            class="p-4 rounded-xl bg-blue-50/50 border border-blue-50 text-blue-500 hover:bg-blue-500 hover:text-white transition-all text-left group shadow-sm hover:shadow-blue-500/20"
          >
            <p class="text-[8px] font-black uppercase tracking-widest opacity-60">Module retail</p>
            <p class="text-[10px] font-bold mt-1">Owner login →</p>
          </button>
        </div>
      </div>

      <div class="mt-8 text-center text-[10px] font-bold text-gray-400 uppercase tracking-widest">
        Need assistance? 
        <RouterLink to="/register" class="text-[#b66dff] hover:underline ml-1">Contact support</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { User, Lock, ArrowRight, LayoutDashboard } from 'lucide-vue-next';
import api from '../core/api/api';

const router = useRouter();
const email = ref('');
const password = ref('');
const isLoading = ref(false);
const errorMessage = ref('');

const handleLogin = async () => {
  isLoading.value = true;
  errorMessage.value = '';
  try {
    const response: any = await api.post('/login', {
      email: email.value,
      password: password.value
    });
    
    localStorage.setItem('token', response.access_token);
    localStorage.setItem('user', JSON.stringify(response.user));
    
    if (response.user.tenants && response.user.tenants.length > 0) {
        localStorage.setItem('tenant_id', response.user.tenants[0].id);
    }
    
    const category = response.user.category || response.user.tenants?.[0]?.category;
    
    if (response.user.role === 'super_admin') {
        router.push('/');
    } else if (category?.toLowerCase() === 'budidaya') {
        router.push('/budidaya/dashboard');
    } else if (category?.toLowerCase() === 'jasa') {
        router.push('/jasa/dashboard');
    } else {
        router.push('/retail/dashboard');
    }
  } catch (error: any) {
    errorMessage.value = error.response?.data?.message || 'Login failed. Please check your credentials.';
  } finally {
    isLoading.value = false;
  }
};
</script>

