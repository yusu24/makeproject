<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Factory, TrendingUp, AlertTriangle, ShoppingCart, CheckCircle, ArrowUpRight, ArrowDownRight } from 'lucide-vue-next';

const summary = ref<any>(null);
const loading = ref(true);

const fetchDashboard = async () => {
    try {
        const token = localStorage.getItem('token');
        const res = await axios.get('/api/manufaktur/dashboard', { headers: { Authorization: `Bearer ${token}` } });
        summary.value = res.data.data;
    } catch (e) { console.error(e); }
    finally { loading.value = false; }
};

onMounted(fetchDashboard);

const formatCurrency = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="premium-title">Dashboard produksi</h1>
      <p class="premium-subtitle">Ringkasan operasional manufaktur hari ini</p>
    </div>

    <div v-if="loading" class="flex items-center justify-center h-64">
      <div class="w-8 h-8 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <template v-else-if="summary">
      <!-- Animated Background Accent -->
      <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-blue-100/20 blur-[120px] rounded-full -z-10 animate-pulse"></div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 animate-in slide-in-from-bottom-4 duration-500">
        <div class="glass-card p-6 group hover:border-blue-300 transition-all duration-300 relative overflow-hidden bg-white/40">
           <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.15em]">Operasional Aktif</p>
            <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition-all shadow-sm">
              <Factory :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold text-slate-800 tracking-tight">{{ summary.wo_active }}</p>
            <span class="text-xs font-medium text-slate-400 uppercase">Work Order</span>
          </div>
          <div class="flex items-center gap-2 mt-4 relative z-10">
             <div class="flex -space-x-2">
                <div v-for="i in 3" :key="i" class="w-5 h-5 rounded-full border-2 border-white bg-slate-100 flex items-center justify-center text-[8px] font-bold text-slate-400">#</div>
             </div>
             <p class="text-[10px] text-slate-500 font-medium">{{ summary.wo_today }} WO baru hari ini</p>
          </div>
        </div>

        <div class="glass-card p-6 group hover:border-emerald-300 transition-all duration-300 relative overflow-hidden bg-white/40">
           <div class="absolute -right-4 -top-4 w-24 h-24 bg-emerald-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.15em]">Produksi Selesai</p>
            <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition-all shadow-sm">
              <CheckCircle :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold text-slate-800 tracking-tight">{{ summary.wo_done_today }}</p>
            <span class="text-xs font-medium text-slate-400 uppercase">Batch</span>
          </div>
          <p class="text-[10px] text-emerald-600 mt-4 font-bold flex items-center gap-1">
             <TrendingUp :size="12" /> Performa Produksi Stabil
          </p>
        </div>

        <div class="glass-card p-6 group hover:border-amber-300 transition-all duration-300 relative overflow-hidden bg-white/40">
           <div class="absolute -right-4 -top-4 w-24 h-24 bg-amber-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.15em]">Inventori Kritis</p>
            <div class="w-10 h-10 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition-all shadow-sm">
              <AlertTriangle :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold" :class="summary.low_stock_count > 0 ? 'text-amber-600' : 'text-slate-800'">{{ summary.low_stock_count }}</p>
            <span class="text-xs font-medium text-slate-400 uppercase">SKU</span>
          </div>
          <p class="text-[10px] mt-4 font-bold uppercase tracking-wider" :class="summary.low_stock_count > 0 ? 'text-amber-600 animate-pulse' : 'text-slate-400'">
             {{ summary.low_stock_count > 0 ? 'Tindakan Restock Diperlukan' : 'Seluruh Stok Aman' }}
          </p>
        </div>

        <div class="glass-card p-6 group hover:border-indigo-300 transition-all duration-300 relative overflow-hidden bg-white/40">
           <div class="absolute -right-4 -top-4 w-24 h-24 bg-indigo-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.15em]">Estimasi Omzet</p>
            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-all shadow-sm">
              <TrendingUp :size="18"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-slate-800 tracking-tight relative z-10">{{ formatCurrency(summary.revenue_month) }}</p>
          <div class="flex items-center gap-1.5 mt-4 relative z-10">
            <div :class="['flex items-center gap-0.5 px-2.5 py-1 rounded-full text-[10px] font-bold shadow-sm', summary.revenue_growth >= 0 ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100']">
              <component :is="summary.revenue_growth >= 0 ? ArrowUpRight : ArrowDownRight" :size="12" />
              {{ Math.abs(summary.revenue_growth) }}%
            </div>
            <span class="text-[10px] text-slate-400 font-semibold uppercase tracking-tight">vs Bulan Lalu</span>
          </div>
        </div>
      </div>

      <!-- Second row -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 animate-in slide-in-from-bottom-4 duration-700 delay-150">
        <!-- Revenue vs Cost Chart -->
        <div class="xl:col-span-2 glass-card p-8 bg-white/40">
          <div class="flex items-center justify-between mb-8">
            <div>
               <h2 class="text-base font-bold text-slate-800 uppercase tracking-widest">Analisis Performa Finansial</h2>
               <p class="text-[10px] text-slate-400 font-medium uppercase mt-1">Struktur omzet vs biaya produksi</p>
            </div>
            <div class="flex items-center gap-6 text-[10px] font-bold uppercase tracking-widest text-slate-500">
              <span class="flex items-center gap-2"><span class="w-3 h-3 bg-blue-500 rounded-md"></span> Penjualan</span>
              <span class="flex items-center gap-2"><span class="w-3 h-3 bg-rose-400 rounded-md"></span> HPP Produksi</span>
            </div>
          </div>
          
          <div class="space-y-6">
            <div v-for="m in summary.chart" :key="m.month" class="group">
              <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-black text-slate-600 tracking-widest uppercase">{{ m.month }}</span>
                <span class="text-xs font-bold text-slate-800">{{ formatCurrency(m.revenue) }}</span>
              </div>
              <div class="relative h-4 bg-slate-100/50 rounded-full overflow-hidden border border-slate-200/50">
                <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-blue-600 to-blue-400 rounded-full transition-all duration-1000 group-hover:brightness-110 shadow-sm" :style="`width: ${summary.revenue_month > 0 ? (m.revenue / summary.revenue_month) * 100 : 0}%`"></div>
                <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-rose-400/60 to-rose-300/40 rounded-full transition-all duration-1000 delay-100" :style="`width: ${summary.revenue_month > 0 ? (m.cost / summary.revenue_month) * 100 : 0}%`"></div>
              </div>
            </div>
            <div v-if="!summary.chart || summary.chart.length === 0" class="flex flex-col items-center justify-center py-20 opacity-30">
              <TrendingUp :size="48" class="text-slate-300" />
              <p class="text-sm font-bold mt-4 uppercase tracking-[0.3em]">No Analytical Data</p>
            </div>
          </div>
        </div>

        <!-- Critical Stock -->
        <div class="glass-card p-0 flex flex-col bg-white/40 overflow-hidden">
          <div class="p-6 border-b border-slate-100 bg-slate-50/30">
             <h2 class="text-sm font-bold text-slate-700 uppercase tracking-widest">Kontrol Inventori</h2>
             <p class="text-[10px] text-slate-400 font-medium uppercase mt-1">Bahan baku di bawah ambang batas</p>
          </div>
          <div class="flex-1 p-6 space-y-4 overflow-y-auto custom-scrollbar">
            <div v-if="summary.critical_stock.length === 0" class="flex flex-col items-center justify-center h-full text-slate-300 py-20">
              <div class="w-16 h-16 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mb-4 border border-emerald-100 shadow-sm">
                <CheckCircle :size="32" />
              </div>
              <p class="text-xs font-black uppercase tracking-[0.2em] text-emerald-600">Inventory Secure</p>
            </div>
            <div v-for="item in summary.critical_stock" :key="item.name" class="flex items-center justify-between p-4 bg-white border border-slate-100 rounded-2xl hover:border-amber-200 hover:bg-amber-50/30 transition-all group cursor-pointer shadow-sm">
              <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center border border-amber-100 group-hover:scale-110 transition-transform">
                  <Package :size="20" />
                </div>
                <div>
                  <p class="text-xs font-bold text-slate-800 line-clamp-1 truncate w-24">{{ item.name }}</p>
                  <p class="text-[10px] text-amber-600 font-bold uppercase mt-0.5">{{ item.stock_qty }} {{ item.unit }} left</p>
                </div>
              </div>
              <div class="flex flex-col items-end">
                 <AlertTriangle class="text-amber-500" :size="16" />
                 <span class="text-[8px] font-bold text-slate-400 uppercase mt-1">Restock!</span>
              </div>
            </div>
          </div>
          <div class="p-4 bg-slate-50/50 border-t border-slate-100">
             <button class="w-full py-2.5 bg-white border border-slate-200 rounded-xl text-[10px] font-bold text-slate-500 uppercase tracking-widest hover:bg-slate-100 transition-colors shadow-sm">Kelola Seluruh Stok</button>
          </div>
        </div>
      </div>

      <!-- Top Products -->
      <div class="glass-card p-0 overflow-hidden bg-white/40 animate-in slide-in-from-bottom-4 duration-700 delay-300">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-widest">Produk Unggulan</h2>
            <p class="text-[10px] text-slate-400 font-medium uppercase mt-1">Distribusi penjualan bulan berjalan</p>
          </div>
          <div class="w-10 h-10 bg-indigo-50 text-indigo-500 rounded-xl flex items-center justify-center border border-indigo-100 shadow-sm">
             <ShoppingCart :size="18" />
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-slate-50/50 text-slate-400 text-[10px] uppercase font-bold tracking-[0.2em] border-b border-slate-100">
                <th class="px-8 py-5 text-left font-bold">Informasi Produk</th>
                <th class="px-8 py-5 text-center font-bold">Volume Penjualan</th>
                <th class="px-8 py-5 text-right font-bold">Kontribusi Revenue</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="summary.top_products.length === 0">
                <td colspan="3" class="text-center py-20">
                   <p class="text-[10px] font-black text-slate-300 uppercase tracking-[0.4em]">No Live Market Data</p>
                </td>
              </tr>
              <tr v-for="p in summary.top_products" :key="p.name" class="hover:bg-white/60 transition-colors group cursor-pointer">
                <td class="px-8 py-6">
                  <div class="flex items-center gap-4">
                     <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-xs font-bold text-slate-400 border border-slate-200 group-hover:bg-blue-600 group-hover:text-white group-hover:border-blue-600 transition-all">
                        {{ p.name.charAt(0).toUpperCase() }}
                     </div>
                     <p class="text-sm font-bold text-slate-800">{{ p.name }}</p>
                  </div>
                </td>
                <td class="px-8 py-6 text-center">
                  <span class="px-4 py-1.5 bg-blue-50 text-blue-700 rounded-full text-[10px] font-black uppercase shadow-sm border border-blue-100">{{ p.qty }} unit</span>
                </td>
                <td class="px-8 py-6 text-right">
                  <p class="text-sm font-black text-blue-700 tracking-tight">{{ formatCurrency(p.revenue) }}</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Initial Preparing State -->
    <div v-else-if="!loading" class="flex flex-col items-center justify-center py-32 text-slate-400 animate-pulse">
      <div class="w-20 h-20 bg-slate-100 rounded-[2.5rem] flex items-center justify-center mb-8 border-4 border-slate-50 rotate-12">
        <Factory class="w-10 h-10 opacity-20" />
      </div>
      <h3 class="text-xl font-black text-slate-800 uppercase tracking-[0.3em]">Initializing...</h3>
      <p class="text-xs mt-4 max-w-xs text-center font-medium uppercase tracking-widest text-slate-400">Menyiapkan modul inteligensi produksi</p>
    </div>
  </div>
</template>
