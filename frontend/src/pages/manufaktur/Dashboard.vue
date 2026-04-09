<template>
  <div class="space-y-8 animate-in mt-2 pb-10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-800 tracking-tight flex items-center gap-2">
          Dashboard produksi <Factory class="text-[#b66dff]" :size="22" />
        </h1>
        <p class="text-gray-400 text-sm font-medium mt-1">Ringkasan operasional manufaktur hari ini</p>
      </div>
      <div class="flex items-center gap-3">
         <button @click="fetchDashboard" class="btn-purple group">
            <Loader2 v-if="loading" :size="16" class="animate-spin" />
            <RefreshCw v-else :size="16" class="group-hover:rotate-180 transition-transform duration-500" />
            <span>Perbarui data</span>
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="i in 4" :key="i" class="h-32 purple-card animate-pulse"></div>
    </div>

    <template v-else-if="summary">
      <!-- KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <div class="purple-card p-6 border-l-4 border-[#b66dff] group relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-[#b66dff]/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Operasional aktif</p>
            <div class="w-10 h-10 bg-purple-50 text-[#b66dff] rounded-xl flex items-center justify-center group-hover:bg-[#b66dff] group-hover:text-white transition-all shadow-sm">
              <Factory :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold text-gray-800 tracking-tight">{{ summary.wo_active }}</p>
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Work order</span>
          </div>
          <div class="flex items-center gap-2 mt-4 relative z-10">
             <div class="flex -space-x-1.5 font-sans">
                <div v-for="i in 3" :key="i" class="w-5 h-5 rounded-full border-2 border-white bg-purple-50 flex items-center justify-center text-[8px] font-bold text-[#b66dff]">#</div>
             </div>
             <p class="text-[10px] text-gray-500 font-bold italic">{{ summary.wo_today }} WO baru hari ini</p>
          </div>
        </div>

        <div class="purple-card p-6 border-l-4 border-[#07cdae] group relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-[#07cdae]/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Produksi selesai</p>
            <div class="w-10 h-10 bg-green-50 text-[#07cdae] rounded-xl flex items-center justify-center group-hover:bg-[#07cdae] group-hover:text-white transition-all shadow-sm">
              <CheckCircle :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold text-gray-800 tracking-tight">{{ summary.wo_done_today }}</p>
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Batch</span>
          </div>
          <p class="text-[10px] text-[#07cdae] mt-4 font-bold flex items-center gap-1 uppercase tracking-widest">
             <TrendingUp :size="12" /> Performa stabil
          </p>
        </div>

        <div class="purple-card p-6 border-l-4 group relative overflow-hidden" :class="summary.low_stock_count > 0 ? 'border-[#fe7096]' : 'border-orange-400'">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-orange-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Inventori kritis</p>
            <div :class="['w-10 h-10 rounded-xl flex items-center justify-center group-hover:text-white transition-all shadow-sm', summary.low_stock_count > 0 ? 'bg-pink-50 text-[#fe7096] group-hover:bg-[#fe7096]' : 'bg-orange-50 text-orange-500 group-hover:bg-orange-500']">
              <AlertTriangle :size="18"/>
            </div>
          </div>
          <div class="flex items-baseline gap-2 relative z-10">
            <p class="text-3xl font-bold" :class="summary.low_stock_count > 0 ? 'text-[#fe7096]' : 'text-gray-800'">{{ summary.low_stock_count }}</p>
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">SKU</span>
          </div>
          <p class="text-[10px] mt-4 font-bold uppercase tracking-widest" :class="summary.low_stock_count > 0 ? 'text-[#fe7096] animate-pulse' : 'text-gray-400'">
             {{ summary.low_stock_count > 0 ? 'Restock diperlukan!' : 'Seluruh stok aman' }}
          </p>
        </div>

        <div class="purple-card p-6 border-l-4 border-[#047edf] group relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-500/5 rounded-full group-hover:scale-150 transition-transform duration-700"></div>
          <div class="flex items-center justify-between mb-4 relative z-10">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Estimasi omzet</p>
            <div class="w-10 h-10 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center group-hover:bg-blue-500 group-hover:text-white transition-all shadow-sm">
              <TrendingUp :size="18"/>
            </div>
          </div>
          <p class="text-2xl font-bold text-gray-800 tracking-tight relative z-10">{{ formatCurrency(summary.revenue_month) }}</p>
          <div class="flex items-center gap-1.5 mt-4 relative z-10">
            <div :class="['badge-soft text-[10px]', summary.revenue_growth >= 0 ? 'badge-green' : 'badge-pink']">
              <component :is="summary.revenue_growth >= 0 ? ArrowUpRight : ArrowDownRight" :size="12" />
              {{ Math.abs(summary.revenue_growth) }}%
            </div>
            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest italic ml-1">vs Bulan lalu</span>
          </div>
        </div>
      </div>

      <!-- Second row -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        <!-- Revenue vs Cost Visual Analysis (Custom Bar Style) -->
        <div class="xl:col-span-2 purple-card p-8">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div>
               <h2 class="text-lg font-bold text-gray-800 tracking-tight">Analisis performa finansial</h2>
               <p class="text-xs text-gray-400 mt-1 font-medium italic">Struktur omzet vs biaya produksi</p>
            </div>
            <div class="flex items-center gap-6 text-[10px] font-bold uppercase tracking-widest text-gray-500">
              <span class="flex items-center gap-2"><div class="w-3 h-3 bg-[#b66dff] rounded-md shadow-[0_0_8px_rgba(182,109,255,0.3)]"></div> Penjualan</span>
              <span class="flex items-center gap-2"><div class="w-3 h-3 bg-gray-200 rounded-md"></div> Biaya HPP</span>
            </div>
          </div>
          
          <div class="space-y-8 px-2">
            <div v-for="m in summary.chart" :key="m.month" class="group">
              <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-gray-700 tracking-widest uppercase">{{ m.month }}</span>
                <span class="text-sm font-bold text-[#b66dff]">{{ formatCurrency(m.revenue) }}</span>
              </div>
              <div class="relative h-2.5 bg-gray-50 rounded-full overflow-hidden shadow-inner border border-gray-100/50">
                <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-purple-400 to-[#b66dff] rounded-full transition-all duration-1000 group-hover:brightness-110 shadow-sm" :style="`width: ${summary.revenue_month > 0 ? (m.revenue / summary.revenue_month) * 100 : 0}%`"></div>
                <div class="absolute inset-y-0 left-0 bg-gray-200/50 rounded-full transition-all duration-1000 delay-100" :style="`width: ${summary.revenue_month > 0 ? (m.cost / summary.revenue_month) * 100 : 0}%`"></div>
              </div>
            </div>
            <div v-if="!summary.chart || summary.chart.length === 0" class="flex flex-col items-center justify-center py-20">
              <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mb-4 text-gray-200">
                <TrendingUp :size="48" />
              </div>
              <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Belum ada data analitik</p>
            </div>
          </div>
        </div>

        <!-- Inventory Control -->
        <div class="purple-card p-0 flex flex-col overflow-hidden">
          <div class="p-6 border-b border-gray-50 bg-gray-50/20">
             <h2 class="text-sm font-bold text-gray-800 tracking-tight uppercase tracking-widest">Kontrol inventori</h2>
             <p class="text-[10px] text-gray-400 font-bold uppercase mt-1">Bahan baku di bawah ambang batas</p>
          </div>
          <div class="flex-1 p-6 space-y-4 overflow-y-auto">
            <div v-if="summary.critical_stock.length === 0" class="flex flex-col items-center justify-center h-full text-center py-20 px-4">
              <div class="w-16 h-16 bg-white border border-green-100 text-[#07cdae] rounded-2xl flex items-center justify-center mb-4 shadow-xl shadow-green-500/10">
                <CheckCircle :size="32" />
              </div>
              <p class="text-xs font-bold uppercase tracking-widest text-green-500">Stok aman terkendali</p>
            </div>
            <div v-for="item in summary.critical_stock" :key="item.name" class="flex items-center justify-between p-4 bg-gray-50/50 border border-gray-100 rounded-2xl hover:border-[#fe7096]/30 hover:bg-pink-50 transition-all group cursor-pointer shadow-sm">
              <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-white text-orange-500 rounded-xl flex items-center justify-center border border-orange-100 group-hover:scale-110 transition-transform shadow-sm">
                  <Package :size="20" />
                </div>
                <div class="max-w-[120px]">
                  <p class="text-xs font-bold text-gray-800 truncate">{{ item.name }}</p>
                  <p class="text-[10px] text-[#fe7096] font-bold uppercase mt-1">{{ item.stock_qty }} {{ item.unit }} left</p>
                </div>
              </div>
              <div class="text-right">
                 <AlertTriangle class="text-[#fe7096] mb-1 ml-auto" :size="16" />
                 <span class="text-[8px] font-bold text-gray-400 uppercase block tracking-tighter">Restock!</span>
              </div>
            </div>
          </div>
          <div class="p-4 border-t border-gray-50 bg-gray-50/20">
             <button class="w-full btn-secondary border-none bg-white text-[10px] tracking-widest uppercase py-3 italic">
                Kelola seluruh stok
             </button>
          </div>
        </div>
      </div>

      <!-- Top Products Table -->
      <div class="purple-card p-0 overflow-hidden">
        <div class="p-8 border-b border-gray-50 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-bold text-gray-800 tracking-tight">Produk unggulan</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium">Distribusi penjualan bulan berjalan</p>
          </div>
          <div class="w-10 h-10 bg-purple-50 text-[#b66dff] rounded-xl flex items-center justify-center shadow-lg shadow-purple-500/10">
             <ShoppingCart :size="18" />
          </div>
        </div>
        <div class="purple-table-container">
          <table class="purple-table">
            <thead>
              <tr>
                <th class="px-8 font-bold">Produk</th>
                <th class="px-8 text-center font-bold">Volume penjualan</th>
                <th class="px-8 text-right font-bold">Kontribusi revenue</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="summary.top_products.length === 0">
                <td colspan="3" class="text-center py-20">
                   <p class="text-[10px] font-bold text-gray-300 uppercase tracking-widest">Belum ada data pasar</p>
                </td>
              </tr>
              <tr v-for="p in summary.top_products" :key="p.name" class="cursor-pointer">
                <td class="px-8 py-6">
                  <div class="flex items-center gap-4">
                     <div class="w-10 h-10 bg-purple-50 rounded-xl flex items-center justify-center text-xs font-bold text-[#b66dff] border border-purple-100 group-hover:bg-[#b66dff] group-hover:text-white transition-all shadow-sm">
                        {{ p.name.charAt(0).toUpperCase() }}
                     </div>
                     <span class="font-bold text-gray-800">{{ p.name }}</span>
                  </div>
                </td>
                <td class="px-8 py-6 text-center">
                  <span class="badge-soft badge-purple text-[10px]">{{ p.qty }} unit</span>
                </td>
                <td class="px-8 py-6 text-right">
                  <p class="text-sm font-bold text-[#b66dff] tracking-tight">{{ formatCurrency(p.revenue) }}</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Initial Preparing State -->
    <div v-else-if="!loading" class="flex flex-col items-center justify-center py-32 animate-in">
      <div class="w-24 h-24 bg-purple-50 border-4 border-white shadow-2xl shadow-purple-500/10 rounded-2xl flex items-center justify-center mb-8 rotate-12 group hover:rotate-0 transition-transform duration-700">
        <Factory class="w-10 h-10 text-[#b66dff] opacity-40 group-hover:opacity-100 transition-opacity" />
      </div>
      <h3 class="text-sm font-bold text-gray-800 uppercase tracking-widest">Initializing...</h3>
      <p class="text-[10px] mt-4 max-w-xs text-center font-bold uppercase tracking-widest text-gray-400 italic">Menyiapkan modul inteligensi produksi</p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { 
    Factory, 
    TrendingUp, 
    AlertTriangle, 
    ShoppingCart, 
    CheckCircle, 
    ArrowUpRight, 
    ArrowDownRight,
    Loader2,
    RefreshCw,
    Package
} from 'lucide-vue-next';

const summary = ref<any>(null);
const loading = ref(true);

const fetchDashboard = async () => {
    try {
        loading.value = true;
        const token = localStorage.getItem('token');
        const res = await axios.get('/api/manufaktur/dashboard', { headers: { Authorization: `Bearer ${token}` } });
        summary.value = res.data.data;
    } catch (e) { console.error(e); }
    finally { loading.value = false; }
};

onMounted(fetchDashboard);

const formatCurrency = (v: number) => 
    new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 })
    .format(v ?? 0).replace('Rp', 'Rp ');
</script>

<style scoped>
/* Redesigned to use Purple Admin Design System */
</style>

