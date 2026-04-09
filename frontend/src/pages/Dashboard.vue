<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { 
  UserPlus, 
  DollarSign,
  TrendingUp,
  ShoppingCart,
  Globe,
  CircleDot,
  LayoutDashboard,
  Package,
  Loader2,
  AlertCircle
} from 'lucide-vue-next';
import api from '../core/api/api';
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  ArcElement
} from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  ArcElement
);

const isLoading = ref(true);
const stats = ref<any>(null);

const counters = ref({
  owners: 0,
  suspended: 0,
  revenue: 0,
  users: 0
});

const fetchData = async () => {
  isLoading.value = true;
  try {
    const res = await api.get('/admin/stats');
    stats.value = res;
    
    // Animate counters from zero to real values
    animateCounters({
      owners: stats.value.metrics.total_tenants,
      suspended: stats.value.metrics.suspended_tenants,
      revenue: stats.value.metrics.mrr,
      users: stats.value.metrics.total_users
    });
  } catch (e) {
    console.error('Fetch dashboard stats error:', e);
  } finally {
    isLoading.value = false;
  }
};

const animateCounters = (targets: any) => {
  const duration = 1500;
  const start = performance.now();

  const animate = (time: number) => {
    const elapsed = time - start;
    const progress = Math.min(elapsed / duration, 1);
    const easeProgress = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);

    counters.value.owners = Math.floor(targets.owners * easeProgress);
    counters.value.suspended = Math.floor(targets.suspended * easeProgress);
    counters.value.revenue = Math.floor(targets.revenue * easeProgress);
    counters.value.users = Math.floor(targets.users * easeProgress);

    if (progress < 1) requestAnimationFrame(animate);
  };
  requestAnimationFrame(animate);
};

onMounted(fetchData);

// Growth Bar Chart Data
const growthChartData = computed(() => {
  if (!stats.value || !stats.value.growth_data) return null;
  return {
    labels: stats.value.growth_data.map((g: any) => g.month),
    datasets: [
      {
        label: 'Pendapatan',
        data: stats.value.growth_data.map((g: any) => (g.revenue || 0) / 1000000),
        backgroundColor: '#b66dff',
        borderRadius: 5,
      },
      {
        label: 'Tenant baru',
        data: stats.value.growth_data.map((g: any) => g.tenants),
        backgroundColor: '#047edf',
        borderRadius: 5,
      }
    ]
  };
});

// Status Distribution Doughnut Data
const statusData = computed(() => {
  if (!stats.value) return null;
  const m = stats.value.metrics;
  return {
    labels: ['Aktif', 'Expired', 'Suspended'],
    datasets: [{
      data: [m.active_tenants, m.expired_tenants, m.suspended_tenants],
      backgroundColor: ['#1bcfb4', '#fe7096', '#ffc107'],
      borderWidth: 0,
      cutout: '75%'
    }]
  };
});

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { 
    legend: { display: false },
    tooltip: {
        backgroundColor: '#1e293b',
        padding: 12,
        cornerRadius: 8,
    }
  },
  scales: {
    y: { 
        grid: { color: 'rgba(0,0,0,0.02)', drawBorder: false }, 
        ticks: { color: '#94a3b8', font: { size: 10 } } 
    },
    x: { 
        grid: { display: false }, 
        ticks: { color: '#94a3b8', font: { size: 10 } } 
    }
  }
};

const doughnutOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
};

const formatCurrency = (v: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v);
};
</script>

<template>
  <div class="space-y-8 animate-in pb-10 mt-2">
    <!-- Page Header -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <LayoutDashboard :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800 tracking-tight">Dashboard admin</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium italic">Statistik operasional platform SaaS</p>
        </div>
        <div class="ml-auto">
            <button @click="fetchData" class="btn-purple group">
                <Loader2 v-if="isLoading" :size="18" class="animate-spin" />
                <TrendingUp v-else :size="18" class="group-hover:scale-110 transition-transform" />
                <span>Refresh stats</span>
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Total Revenue (MRR) -->
      <div class="card-gradient-pink p-7 group">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[10px] font-bold uppercase tracking-widest opacity-80">Estimasi MRR</span>
                <DollarSign :size="18" class="opacity-60" />
            </div>
            <h3 class="text-2xl font-bold mb-6 transition-all group-hover:scale-105 origin-left">
                {{ formatCurrency(counters.revenue) }}
            </h3>
            <p class="text-[10px] font-bold opacity-70 mt-auto uppercase tracking-tighter italic">Total pendapatan bulanan</p>
        </div>
      </div>

      <!-- Total Tenants -->
      <div class="card-gradient-blue p-7 group">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[10px] font-bold uppercase tracking-widest opacity-80">Total bisnis</span>
                <Package :size="18" class="opacity-60" />
            </div>
            <h3 class="text-3xl font-bold mb-6 transition-all group-hover:scale-105 origin-left">
                {{ counters.owners.toLocaleString() }}
            </h3>
            <p class="text-[10px] font-bold opacity-70 mt-auto uppercase tracking-tighter italic">Tenant terdaftar di sistem</p>
        </div>
      </div>

      <!-- Suspended Tenants (Warning) -->
      <div :class="[counters.suspended > 0 ? 'card-gradient-orange' : 'card-gradient-green', 'p-7 group transition-colors duration-500']">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-[10px] font-bold uppercase tracking-widest opacity-80">{{ counters.suspended > 0 ? 'Bisnis kena suspend' : 'Bisnis aktif' }}</span>
                <component :is="counters.suspended > 0 ? AlertCircle : Globe" :size="18" :class="counters.suspended > 0 ? 'text-white' : 'opacity-60'" />
            </div>
            <h3 class="text-3xl font-bold mb-6 transition-all group-hover:scale-105 origin-left">
                {{ counters.suspended > 0 ? counters.suspended : counters.owners - counters.suspended }}
            </h3>
            <p class="text-[10px] font-bold opacity-70 mt-auto uppercase tracking-tighter italic">{{ counters.suspended > 0 ? 'Memerlukan review manual' : 'Semua berjalan lancar' }}</p>
        </div>
      </div>
    </div>

    <!-- Statistics Section -->
    <div v-if="!isLoading || stats" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Growth Chart -->
      <div class="lg:col-span-2 purple-card p-8">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h4 class="text-base font-bold text-gray-700 tracking-tight">Statistik pertumbuhan bulanan</h4>
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Tenant baru vs pendapatan (jt)</p>
            </div>
            <div class="flex gap-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#b66dff]"></span>
                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-tighter">Pendapatan</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#047edf]"></span>
                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-tighter">Tenant baru</span>
                </div>
            </div>
        </div>
        <div class="h-[300px]">
          <Bar v-if="growthChartData" :data="growthChartData" :options="chartOptions" />
        </div>
      </div>

      <!-- Traffic/Status Donut Chart -->
      <div class="purple-card p-8 flex flex-col">
        <h4 class="text-base font-bold text-gray-700 mb-2 tracking-tight">Status berlangganan</h4>
        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mb-10">Persentase kesehatan tenant</p>
        
        <div class="h-[220px] mb-8 relative">
          <Doughnut v-if="statusData" :data="statusData" :options="doughnutOptions" />
          <div v-if="stats" class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
             <span class="text-2xl font-bold text-gray-800">{{ Math.round((stats.metrics.active_tenants / stats.metrics.total_tenants) * 100) }}%</span>
             <span class="text-[8px] font-bold text-gray-400 uppercase">Health rate</span>
          </div>
        </div>
        
        <div v-if="stats" class="space-y-4">
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#1bcfb4] shadow-sm shadow-green-500/20"></span>
                    <span class="text-gray-500">Aktif</span>
                </div>
                <span class="text-gray-400">{{ stats.metrics.active_tenants }}</span>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#fe7096] shadow-sm shadow-pink-500/20"></span>
                    <span class="text-gray-500">Expired</span>
                </div>
                <span class="text-gray-400">{{ stats.metrics.expired_tenants }}</span>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#ffc107] shadow-sm shadow-amber-500/20"></span>
                    <span class="text-gray-500">Suspended</span>
                </div>
                <span class="text-gray-400">{{ stats.metrics.suspended_tenants }}</span>
            </div>
        </div>
      </div>
    </div>
    
    <div v-else class="h-64 flex items-center justify-center">
        <Loader2 class="animate-spin text-[#b66dff]" :size="32" />
    </div>

    <!-- Bottom Tables Section (Still placeholder logic for now, but synced with overall theme) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Recent Activity -->
      <div class="purple-card p-6 overflow-hidden">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-700 tracking-tight">Pembaruan sistem</h3>
            <button class="text-[10px] font-bold text-[#b66dff] uppercase tracking-widest hover:text-[#9a55ff] transition-colors">Lihat semua</button>
        </div>
        <div class="space-y-0 divide-y divide-gray-50">
            <div v-for="i in 4" :key="i" class="flex items-center gap-4 py-4 hover:bg-gray-50/50 transition-colors cursor-pointer">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-[#b66dff] flex items-center justify-center shadow-sm">
                    <UserPlus v-if="i % 2 === 0" :size="16" />
                    <ShoppingCart v-else :size="16" />
                </div>
                <div class="flex-1">
                    <p class="text-xs font-bold text-gray-700">Tenant baru mendaftar</p>
                    <p class="text-[9px] text-gray-400 font-bold uppercase tracking-wider italic mt-0.5">Sektor {{ ['Retail', 'Jasa', 'Budidaya', 'Manufaktur'][i-1] }} • 2 jam yang lalu</p>
                </div>
                <TrendingUp :size="14" class="text-green-400 opacity-50" />
            </div>
        </div>
      </div>

      <!-- Top Performing -->
      <div class="purple-card p-6 overflow-hidden">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-700 tracking-tight">Kesehatan infrastruktur</h3>
            <div class="flex items-center gap-1.5 px-2 py-1 bg-green-50 text-green-600 rounded-md text-[9px] font-bold tracking-widest uppercase">
                <CircleDot :size="10" class="animate-pulse" /> All systems up
            </div>
        </div>
        <div class="space-y-5 py-2">
            <div v-for="(cat, idx) in ['Retail', 'Jasa', 'Budidaya', 'Manufaktur']" :key="idx" class="group">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">{{ cat }} module</span>
                    <span class="text-[10px] font-bold text-gray-400 italic">99.{{ 8 + idx }}% Uptime</span>
                </div>
                <div class="w-full h-1.5 bg-gray-50 rounded-full overflow-hidden shadow-inner border border-gray-100/50">
                    <div class="h-full bg-gradient-to-r from-purple-400 to-[#b66dff] rounded-full transition-all duration-1000" :style="`width: ${95 + idx}%`"></div>
                </div>
            </div>
        </div>
        <button class="w-full mt-6 py-2.5 border border-dashed border-gray-200 rounded-xl text-[9px] font-bold text-gray-400 uppercase tracking-[0.2em] hover:border-[#b66dff]/30 hover:text-[#b66dff] transition-all">Download system logs</button>
      </div>
    </div>
  </div>
</template>
