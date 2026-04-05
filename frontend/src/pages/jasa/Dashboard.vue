<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import {
  TrendingUp, TrendingDown, DollarSign, CalendarDays,
  Users, Wrench, AlertCircle, ArrowUpRight, ArrowDownRight,
  Clock, CheckCircle2, XCircle, Loader2, Sparkles, Zap, ShieldCheck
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
  violet: 'from-violet-500 to-indigo-600',
  blue: 'from-blue-500 to-cyan-600',
  emerald: 'from-emerald-500 to-teal-600',
  amber: 'from-amber-500 to-orange-600',
  rose: 'from-rose-500 to-pink-600',
  indigo: 'from-indigo-500 to-purple-600',
};

const bookingStatusLabel: Record<string, string> = {
  pending: 'Menunggu',
  confirmed: 'Dikonfirmasi',
  on_process: 'Diproses',
  completed: 'Selesai',
  canceled: 'Dibatalkan',
};

const bookingStatusColor: Record<string, string> = {
  pending: 'text-amber-600 bg-amber-50',
  confirmed: 'text-blue-600 bg-blue-50',
  on_process: 'text-indigo-600 bg-indigo-50',
  completed: 'text-emerald-600 bg-emerald-50',
  canceled: 'text-rose-600 bg-rose-50',
};

const maxRevenue = computed(() => {
    if (!stats.value.revenue_chart?.length) return 1;
    return Math.max(...stats.value.revenue_chart.map((r: any) => r.revenue), 1);
});
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700">
    <!-- Premium Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="premium-title flex items-center gap-2">
          Dashboard <Sparkles class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Sistem manajemen performa cerdas JasaPro</p>
      </div>
      
      <div class="flex items-center gap-3">
        <div class="hidden lg:flex flex-col text-right mr-4 border-r border-slate-200 pr-4">
            <p class="caption">Status sistem</p>
            <p class="text-xs font-medium text-emerald-500 mt-1 flex items-center gap-1 justify-end">
                <ShieldCheck :size="12" /> Terproteksi
            </p>
        </div>
        <button 
          @click="fetchDashboard" 
          class="btn-primary"
        >
          <Loader2 v-if="loading" :size="16" class="animate-spin" />
          <RefreshCw v-else :size="16" />
          <span>Perbarui</span>
        </button>
      </div>
    </div>

    <!-- Error State -->
    <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-2xl p-6 flex items-center gap-4 text-rose-700 shadow-sm animate-bounce">
      <div class="w-12 h-12 rounded-full bg-rose-100 flex items-center justify-center shrink-0">
        <AlertCircle :size="24" />
      </div>
      <div>
        <p class="font-medium text-lg">Pemberitahuan sistem</p>
        <p class="text-sm opacity-80">{{ error }}</p>
      </div>
    </div>

    <!-- KPI Grid -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="i in 6" :key="i" class="bg-white rounded-[2rem] p-8 border border-slate-100 animate-pulse">
        <div class="w-12 h-12 bg-slate-50 rounded-2xl mb-6"></div>
        <div class="h-4 bg-slate-50 rounded w-1/3 mb-4"></div>
        <div class="h-8 bg-slate-50 rounded w-2/3"></div>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div
        v-for="card in kpiCards"
        :key="card.key"
        class="group relative bg-white rounded-2xl p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 hover:-translate-y-1 overflow-hidden"
      >
        <!-- Background Gradient Decor -->
        <div :class="['absolute -right-12 -top-12 w-32 h-32 rounded-full opacity-[0.03] group-hover:scale-150 transition-transform duration-700 bg-gradient-to-br', colorMap[card.color]]"></div>

        <div class="flex items-start justify-between relative z-10">
          <div :class="['w-14 h-14 rounded-2xl flex items-center justify-center bg-gradient-to-br shadow-lg shadow-current/10', colorMap[card.color]]">
            <component :is="card.icon" :size="24" class="text-white" />
          </div>
          
          <div v-if="card.growthKey && stats[card.growthKey] !== undefined"
            :class="['flex items-center gap-1 text-[10px] font-medium px-3 py-1.5 rounded-full tracking-tighter shadow-sm',
              stats[card.growthKey] >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600']">
            <component :is="stats[card.growthKey] >= 0 ? ArrowUpRight : ArrowDownRight" :size="10" />
            {{ Math.abs(stats[card.growthKey]) }}%
          </div>
        </div>

        <div class="mt-8 relative z-10">
          <p class="caption mb-1">{{ card.label }}</p>
          <p class="text-2xl font-medium text-slate-900 tracking-tight">
            {{ card.format === 'currency' ? formatCurrency(stats[card.key]) : formatNumber(stats[card.key]) }}
          </p>
          <p class="text-[11px] text-slate-400 mt-2 font-normal">{{ card.description }}</p>
        </div>
      </div>
    </div>

    <!-- Analytics Section -->
    <div v-if="!loading" class="grid grid-cols-1 xl:grid-cols-3 gap-8">
      
      <!-- Revenue Trend Chart -->
      <div class="xl:col-span-2 bg-white rounded-2xl border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
        <div class="px-8 py-7 border-b border-slate-50 flex items-center justify-between">
          <div>
            <h3 class="font-medium text-slate-900 tracking-tight">Tren pendapatan visual</h3>
            <p class="caption">Analisis harian/bulanan JasaPro</p>
          </div>
          <select class="bg-slate-50 border-none rounded-xl text-xs font-medium px-4 py-2 text-slate-600 focus:ring-2 ring-violet-500/20">
            <option>6 bulan terakhir</option>
            <option>30 hari terakhir</option>
          </select>
        </div>
        
        <div class="p-8">
          <div v-if="!stats.revenue_chart?.length" class="flex flex-col items-center justify-center py-20 opacity-30">
            <TrendingUp :size="48" class="text-slate-300" />
            <p class="text-sm font-medium text-slate-400 mt-4">Belum ada visualisasi data</p>
          </div>
          
          <div v-else class="relative h-[300px] flex items-end justify-between gap-2 px-2">
            <!-- Background Lines -->
            <div class="absolute inset-x-0 bottom-0 flex flex-col justify-between h-[260px] opacity-5 pointer-events-none">
                <div v-for="i in 5" :key="i" class="w-full border-t border-slate-900"></div>
            </div>

            <div
              v-for="(item, idx) in stats.revenue_chart"
              :key="idx"
              class="group relative flex-1 flex flex-col items-center gap-4"
            >
              <!-- Info Tooltip -->
              <div class="absolute -top-12 left-1/2 -translate-x-1/2 bg-slate-900 text-white px-3 py-1.5 rounded-lg text-xs font-medium opacity-0 group-hover:opacity-100 transition-opacity z-20 pointer-events-none whitespace-nowrap">
                {{ formatCurrency(item.revenue) }}
              </div>

              <!-- Bar -->
              <div class="w-full max-w-[40px] relative z-10 flex flex-col justify-end h-[240px]">
                <!-- Expense part (subtle background) -->
                <div 
                   class="absolute bottom-0 w-full bg-slate-900/5 rounded-t-lg"
                   :style="{ height: `${(item.expenses / maxRevenue) * 100}%` }"
                ></div>
                <!-- Revenue part -->
                <div
                  class="w-full bg-indigo-500 rounded-t-lg group-hover:bg-indigo-400 transition-all duration-700"
                  :style="{ height: `${(item.revenue / maxRevenue) * 100}%` }"
                ></div>
              </div>
              
              <span class="text-[10px] font-medium text-slate-400 tracking-tight">{{ item.month }}</span>
            </div>
          </div>
          
          <div class="mt-8 pt-6 border-t border-slate-50 flex items-center gap-6 justify-center">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded bg-indigo-500"></div>
                <span class="caption">Pendapatan kotor</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded bg-slate-200"></div>
                <span class="caption">Estimasi biaya</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column -->
      <div class="space-y-8">
        <!-- Top Services -->
        <div class="bg-white rounded-2xl border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <h3 class="font-medium text-slate-900 tracking-tight">Layanan terbaik</h3>
                    <div class="w-10 h-10 rounded-xl bg-violet-50 flex items-center justify-center text-violet-600">
                        <TrendingUp :size="20" />
                    </div>
                </div>

                <div v-if="!stats.top_services?.length" class="text-center py-10 opacity-40">
                    <p class="caption uppercase leading-relaxed">Belum ada data</p>
                </div>

                <div class="space-y-6">
                    <div v-for="(service, idx) in stats.top_services" :key="idx" class="flex items-center gap-4 group">
                        <div class="w-10 h-10 rounded-xl bg-slate-50 group-hover:bg-violet-50 flex items-center justify-center text-xs font-medium text-slate-400 group-hover:text-violet-600 transition-colors">
                            0{{ idx + 1 }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ service.name }}</p>
                            <div class="w-full bg-slate-100 rounded-full h-1 mt-2 overflow-hidden">
                                <div 
                                    class="h-full bg-indigo-500 rounded-full" 
                                    :style="{ width: `${(service.count / (stats.top_services[0]?.count || 1)) * 100}%` }"
                                ></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-medium text-slate-800 tracking-tight">{{ formatCurrency(service.revenue) }}</p>
                            <p class="text-[9px] font-normal text-slate-400 uppercase text-right">{{ service.count }} Ops</p>
                        </div>
                    </div>
                </div>
                
                <button class="w-full mt-8 py-3 bg-slate-50 rounded-xl text-[10px] font-medium text-slate-500 hover:text-violet-600 hover:bg-violet-50 transition-all">
                    Lihat semua laporan
                </button>
            </div>
        </div>

        <!-- Booking Distribution -->
        <div class="bg-slate-900 rounded-2xl p-8 text-white relative overflow-hidden">
           <!-- Decor -->
           <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-violet-500 rounded-full blur-[60px] opacity-40"></div>
           
           <h3 class="font-medium tracking-tight mb-6">Status booking</h3>
           
           <div v-if="!stats.booking_stats || !Object.keys(stats.booking_stats ?? {}).length" class="opacity-40 text-xs font-normal py-4">
              Belum ada monitoring status.
           </div>
           
           <div class="space-y-4">
              <div 
                v-for="(count, status) in stats.booking_stats" 
                :key="status"
                class="flex items-center justify-between p-4 bg-white/5 border border-white/10 rounded-xl hover:bg-white/10 transition-colors"
              >
                 <div class="flex items-center gap-3">
                    <div :class="['w-2 h-2 rounded-full', 
                        status === 'completed' ? 'bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.5)]' : 
                        status === 'canceled' ? 'bg-rose-400' : 'bg-amber-400 shadow-[0_0_8px_rgba(251,191,36,0.5)]'
                    ]"></div>
                    <span class="text-xs font-medium uppercase tracking-normal opacity-80">{{ bookingStatusLabel[status as string] ?? status }}</span>
                 </div>
                 <span class="text-lg font-medium">{{ count }}</span>
              </div>
           </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.tracking-widest { letter-spacing: 0.1em; }
.tracking-tighter { letter-spacing: -0.02em; }

/* Custom transitions */
.animate-in {
  animation: fadeIn 0.5s ease-out forwards;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(5px); }
  to { opacity: 1; transform: translateY(0); }
}

::-webkit-scrollbar {
  width: 4px;
}
::-webkit-scrollbar-track {
  background: transparent;
}
::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 20px;
}
</style>
