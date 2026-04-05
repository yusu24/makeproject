<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Award, Calendar } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const commissions = ref<any[]>([]);
const loading = ref(false);
const month = ref(new Date().toISOString().slice(0, 7)); // YYYY-MM

const fetchCommissions = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/commissions`, { ...getAuthHeaders(), params: { month: month.value } });
    commissions.value = res.data.data ?? [];
  } catch { commissions.value = []; } finally { loading.value = false; }
};

onMounted(fetchCommissions);

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Komisi & penggajian <Award class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Pantau performa insentif, bagi hasil, dan akumulasi kinerja tim</p>
      </div>
      <div class="flex items-center gap-2 bg-white/50 backdrop-blur-md p-1.5 rounded-[1.25rem] border border-white shadow-sm">
        <div class="flex items-center px-4 py-2 bg-white rounded-xl border border-slate-100 shadow-inner">
            <Calendar :size="14" class="text-slate-400 mr-2" />
            <input v-model="month" type="month" @change="fetchCommissions" class="text-xs font-medium text-slate-700 border-0 focus:ring-0 bg-transparent p-0" />
        </div>
      </div>
    </div>

    <!-- Summary Grid -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="i in 4" :key="i" class="bg-white rounded-2xl p-5 border border-slate-100 animate-pulse h-32"></div>
    </div>
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
      <div v-for="c in commissions" :key="c.employee_name" class="group relative bg-white rounded-[2.5rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 overflow-hidden flex flex-col">
        <!-- Background Decor -->
        <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-violet-500/5 group-hover:scale-150 transition-transform duration-700"></div>

        <div class="flex items-center gap-4 mb-8 relative z-10">
          <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center text-white font-medium text-xl shadow-xl shadow-violet-600/20 transform group-hover:rotate-6 transition-transform">
            {{ c.employee_name.charAt(0) }}
          </div>
          <div class="min-w-0">
             <p class="text-base font-medium text-slate-900 tracking-tight truncate">{{ c.employee_name }}</p>
             <span class="premium-badge premium-badge-violet mt-1">{{ c.employee_role }}</span>
          </div>
        </div>

        <div class="mt-auto relative z-10">
          <div class="flex justify-between items-end mb-2">
            <div>
                <p class="text-[10px] font-medium text-slate-400 mb-1">Estimasi komisi</p>
                <p class="text-xl font-medium text-emerald-600 tracking-tight leading-none">{{ formatCurrency(c.total_commission) }}</p>
            </div>
          </div>
          
          <div class="pt-6 border-t border-slate-50 mt-6">
              <div class="flex justify-between items-center text-[10px] font-medium text-slate-400 mb-2">
                <span>Kecepatan performa</span>
                <span class="text-slate-900">{{ c.transaction_count }} Tx</span>
              </div>
              <div class="w-full bg-slate-50 rounded-full h-2 overflow-hidden border border-white shadow-inner">
                <div class="bg-gradient-to-r from-violet-400 to-violet-600 h-full transition-all duration-1000 ease-out relative" :style="{ width: Math.min(100, (c.transaction_count / 15) * 100) + '%' }">
                     <div class="absolute inset-0 bg-white/20 animate-pulse"></div>
                </div>
              </div>
          </div>
        </div>
      </div>
    </div>

    <div v-if="!loading && !commissions.length" class="text-center py-20 bg-white rounded-3xl border border-slate-100">
      <Star :size="48" class="mx-auto text-slate-100 mb-4" />
      <p class="text-slate-400">Tidak ada data komisi untuk periode ini.</p>
    </div>
  </div>
</template>
