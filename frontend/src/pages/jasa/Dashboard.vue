<template>
  <div class="space-y-8 animate-in mt-2">
    <!-- Premium Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-800 tracking-tight flex items-center gap-2">
          Dashboard <Sparkles class="text-[#b66dff]" :size="20" />
        </h1>
        <p class="text-gray-400 text-sm font-medium mt-1">Sistem manajemen performa cerdas JasaPro</p>
      </div>
      
      <div class="flex items-center gap-3">
        <div class="hidden lg:flex flex-col text-right mr-4 border-r border-gray-100 pr-4">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Status sistem</p>
            <p class="text-xs font-bold text-[#07cdae] mt-1.5 flex items-center gap-1 justify-end">
                <ShieldCheck :size="12" /> Terproteksi
            </p>
        </div>
        <button 
          @click="fetchDashboard" 
          class="btn-purple group"
        >
          <Loader2 v-if="loading" :size="16" class="animate-spin" />
          <RefreshCw v-else :size="16" class="group-hover:rotate-180 transition-transform duration-500" />
          <span>Perbarui</span>
        </button>
      </div>
    </div>

    <!-- Error State -->
    <div v-if="error" class="bg-pink-50 border border-pink-100 rounded-2xl p-6 flex items-center gap-4 text-pink-600 shadow-sm">
      <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center shrink-0 shadow-sm text-pink-500">
        <AlertCircle :size="24" />
      </div>
      <div>
        <p class="font-bold text-sm uppercase tracking-wider">Pemberitahuan sistem</p>
        <p class="text-xs font-medium opacity-80">{{ error }}</p>
      </div>
    </div>

    <!-- KPI Grid -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="i in 6" :key="i" class="purple-card p-8 animate-pulse">
        <div class="w-12 h-12 bg-gray-50 rounded-2xl mb-6"></div>
        <div class="h-4 bg-gray-50 rounded w-1/3 mb-4"></div>
        <div class="h-8 bg-gray-50 rounded w-2/3"></div>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div
        v-for="card in kpiCards"
        :key="card.key"
        class="purple-card p-8 group relative overflow-hidden"
      >
        <!-- Background Decor -->
        <div class="absolute -right-10 -top-10 w-32 h-32 bg-[#b66dff]/5 rounded-full group-hover:scale-125 transition-transform duration-700"></div>

        <div class="flex items-start justify-between relative z-10">
          <div :class="['w-14 h-14 rounded-2xl flex items-center justify-center shadow-lg transition-transform duration-300 group-hover:rotate-3 shadow-purple-500/10', colorMap[card.color]]">
            <component :is="card.icon" :size="24" class="text-white" />
          </div>
          
          <div v-if="card.growthKey && stats[card.growthKey] !== undefined"
            :class="['badge-soft', stats[card.growthKey] >= 0 ? 'badge-green' : 'badge-pink']">
            <component :is="stats[card.growthKey] >= 0 ? ArrowUpRight : ArrowDownRight" :size="10" />
            {{ Math.abs(stats[card.growthKey]) }}%
          </div>
        </div>

        <div class="mt-8 relative z-10">
          <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">{{ card.label }}</p>
          <p class="text-2xl font-bold text-gray-800 tracking-tight">
            {{ card.format === 'currency' ? formatCurrency(stats[card.key]) : formatNumber(stats[card.key]) }}
          </p>
          <p class="text-[10px] text-gray-400 mt-2 font-medium italic">{{ card.description }}</p>
        </div>
      </div>
    </div>

    <!-- Analytics Section -->
    <div v-if="!loading" class="grid grid-cols-1 xl:grid-cols-3 gap-8">
      
      <!-- Revenue Trend Chart -->
      <div class="xl:col-span-2 purple-card overflow-hidden">
        <div class="px-8 py-7 border-b border-gray-50 flex items-center justify-between">
          <div>
            <h3 class="text-lg font-bold text-gray-800 tracking-tight">Tren pendapatan visual</h3>
            <p class="text-xs text-gray-400 mt-1">Analisis harian/bulanan JasaPro</p>
          </div>
          <select class="bg-gray-50 border-none rounded-xl text-xs font-bold px-4 py-2 text-gray-500 focus:ring-2 ring-purple-500/20 outline-none">
            <option>6 bulan terakhir</option>
            <option>30 hari terakhir</option>
          </select>
        </div>
        
        <div class="p-8">
          <div v-if="!stats.revenue_chart?.length" class="flex flex-col items-center justify-center py-20 opacity-30">
            <TrendingUp :size="48" class="text-gray-300" />
            <p class="text-sm font-bold text-gray-400 mt-4">Belum ada visualisasi data</p>
          </div>
          
          <div v-else class="relative h-[300px] flex items-end justify-between gap-3 px-2">
            <!-- Background Lines -->
            <div class="absolute inset-x-0 bottom-0 flex flex-col justify-between h-[260px] opacity-[0.03] pointer-events-none">
                <div v-for="i in 5" :key="i" class="w-full border-t border-gray-900"></div>
            </div>

            <div
              v-for="(item, idx) in stats.revenue_chart"
              :key="idx"
              class="group relative flex-1 flex flex-col items-center gap-4 h-full justify-end"
            >
              <!-- Info Tooltip -->
              <div class="absolute -top-12 left-1/2 -translate-x-1/2 bg-gray-800 text-white px-3 py-1.5 rounded-lg text-xs font-bold opacity-0 group-hover:opacity-100 transition-opacity z-20 pointer-events-none whitespace-nowrap shadow-xl">
                {{ formatCurrency(item.revenue) }}
              </div>

              <!-- Bar -->
              <div class="w-full max-w-[44px] relative z-10 flex flex-col justify-end h-[240px]">
                <!-- Expense part -->
                <div 
                   class="absolute bottom-0 w-full bg-gray-100 rounded-t-xl opacity-30 group-hover:opacity-50 transition-opacity"
                   :style="{ height: `${(item.expenses / maxRevenue) * 100}%` }"
                ></div>
                <!-- Revenue part -->
                <div
                  class="w-full bg-[#b66dff] rounded-t-xl group-hover:bg-[#a346ff] transition-all duration-700 shadow-md transform origin-bottom hover:scale-y-105"
                  :style="{ height: `${(item.revenue / maxRevenue) * 100}%` }"
                ></div>
              </div>
              
              <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ item.month }}</span>
            </div>
          </div>
          
          <div class="mt-8 pt-6 border-t border-gray-50 flex items-center gap-8 justify-center">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded bg-[#b66dff] shadow-[0_0_8px_rgba(182,109,255,0.4)]"></div>
                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Pendapatan kotor</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded bg-gray-200"></div>
                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Estimasi biaya</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column -->
      <div class="space-y-8">
        <!-- Top Services -->
        <div class="purple-card overflow-hidden">
            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 tracking-tight">Layanan terbaik</h3>
                        <p class="text-xs text-gray-400 mt-1">Layanan paling sering dipesan</p>
                    </div>
                </div>

                <div v-if="!stats.top_services?.length" class="text-center py-10">
                    <TrendingUp class="mx-auto text-gray-100 mb-4" :size="40" />
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Belum ada data</p>
                </div>

                <div class="space-y-6">
                    <div v-for="(service, idx) in stats.top_services" :key="idx" class="flex items-center gap-4 group">
                        <div class="w-10 h-10 rounded-xl bg-purple-50 group-hover:bg-[#b66dff] flex items-center justify-center text-xs font-bold text-[#b66dff] group-hover:text-white transition-all duration-300 shadow-sm">
                            0{{ Number(idx) + 1 }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-700 truncate tracking-tight">{{ service.name }}</p>
                            <div class="w-full bg-gray-50 rounded-full h-1.5 mt-2 overflow-hidden shadow-inner">
                                <div 
                                    class="h-full bg-gradient-to-r from-purple-400 to-[#b66dff] rounded-full shadow-sm" 
                                    :style="{ width: `${(service.count / (stats.top_services[0]?.count || 1)) * 100}%` }"
                                ></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-bold text-gray-800 tracking-tight">{{ formatCurrency(service.revenue) }}</p>
                            <p class="text-[9px] font-bold text-purple-400 uppercase text-right">{{ service.count }} Ops</p>
                        </div>
                    </div>
                </div>
                
                <button class="w-full mt-8 btn-secondary border-none bg-gray-50 hover:bg-gray-100 text-[10px] tracking-widest uppercase py-3.5">
                    Lihat semua laporan
                </button>
            </div>
        </div>

        <!-- Booking Distribution -->
        <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-8 text-white relative shadow-2xl overflow-hidden group">
           <!-- Decor -->
           <div class="absolute -right-8 -bottom-8 w-40 h-40 bg-[#b66dff] rounded-full blur-[70px] opacity-20 group-hover:opacity-30 transition-opacity"></div>
           
           <h3 class="text-lg font-bold tracking-tight mb-8 relative z-10">Status booking</h3>
           
           <div v-if="!stats.booking_stats || !Object.keys(stats.booking_stats ?? {}).length" class="text-xs font-bold py-6 text-gray-500 uppercase tracking-widest text-center border-2 border-dashed border-gray-700 rounded-2xl">
              Belum ada monitoring status
           </div>
           
           <div class="space-y-4 relative z-10">
              <div 
                v-for="(count, status) in stats.booking_stats" 
                :key="status"
                class="flex items-center justify-between p-4 bg-white/5 border border-white/5 rounded-2xl hover:bg-white/10 hover:border-white/10 transition-all duration-300"
              >
                 <div class="flex items-center gap-4">
                    <div :class="['w-2.5 h-2.5 rounded-full shadow-lg', 
                        status === 'completed' ? 'bg-[#07cdae] shadow-[#07cdae]/30' : 
                        status === 'canceled' ? 'bg-pink-500 shadow-pink-500/30' : 'bg-orange-400 shadow-orange-400/30'
                    ]"></div>
                    <span class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ bookingStatusLabel[status as string] ?? status }}</span>
                 </div>
                 <span class="text-xl font-bold text-white">{{ count }}</span>
              </div>
           </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import {
  TrendingUp, DollarSign, CalendarDays,
  Wrench, AlertCircle, ArrowUpRight, ArrowDownRight,
  Loader2, Sparkles, Zap, ShieldCheck,
  RefreshCw
} from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';

const loading = ref(true);
const stats = ref<any>({});
const error = ref('');

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');

const formatNumber = (val: number) =>
  new Intl.NumberFormat('id-ID').format(val ?? 0);

const getAuthHeaders = () => ({
  headers: { Authorization: `Bearer ${localStorage.getItem('token')}` }
});

const fetchDashboard = async () => {
  try {
    loading.value = true;
    const res = await axios.get(`${API_BASE}/jasa/dashboard`, getAuthHeaders());
    stats.value = res.data.data;
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal memuat data dashboard';
  } finally {
    loading.value = false;
  }
};

onMounted(fetchDashboard);

const kpiCards = [
  {
    key: 'revenue_this_month',
    label: 'Pendapatan bulan ini',
    icon: DollarSign,
    color: 'violet',
    format: 'currency',
    growthKey: 'revenue_growth_percent',
    description: 'Total pendapatan bersih bulan ini'
  },
  {
    key: 'transactions_this_month',
    label: 'Total transaksi',
    icon: Zap,
    color: 'blue',
    format: 'number',
    description: 'Volume transaksi yang diproses'
  },
  {
    key: 'today_bookings',
    label: 'Booking hari ini',
    icon: CalendarDays,
    color: 'emerald',
    format: 'number',
    description: 'Jadwal layanan aktif hari ini'
  },
  {
    key: 'active_work_orders',
    label: 'Work order aktif',
    icon: Wrench,
    color: 'amber',
    format: 'number',
    description: 'Pekerjaan teknis dalam proses'
  },
  {
    key: 'receivables',
    label: 'Piutang berjalan',
    icon: AlertCircle,
    color: 'rose',
    format: 'currency',
    description: 'Total piutang belum tertagih'
  },
  {
    key: 'net_profit',
    label: 'Estimasi laba bersih',
    icon: Sparkles,
    color: 'indigo',
    format: 'currency',
    description: 'Pendapatan dikurangi pengeluaran'
  },
];

const colorMap: Record<string, string> = {
  violet: 'from-[#da8cff] to-[#9a55ff]',
  blue: 'from-[#90caf9] to-[#047edf]',
  emerald: 'from-[#84d9d2] to-[#07cdae]',
  amber: 'from-orange-300 to-orange-500',
  rose: 'from-[#ffbf96] to-[#fe7096]',
  indigo: 'from-purple-400 to-purple-600',
};

const bookingStatusLabel: Record<string, string> = {
  pending: 'Menunggu',
  confirmed: 'Dikonfirmasi',
  on_process: 'Diproses',
  completed: 'Selesai',
  canceled: 'Dibatalkan',
};

const maxRevenue = computed(() => {
    if (!stats.value.revenue_chart?.length) return 1;
    return Math.max(...stats.value.revenue_chart.map((r: any) => r.revenue), 1);
});
</script>

<style scoped>
/* Scoped overrides if necessary, but using index.css components primarily */
</style>

