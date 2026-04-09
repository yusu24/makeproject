<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { BarChart3, TrendingUp, PieChart, Loader2 } from 'lucide-vue-next';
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

const fetchData = async () => {
    isLoading.value = true;
    try {
        const res = await api.get('/admin/stats');
        stats.value = res.data;
    } catch (e) {
        console.error('Fetch analytics error:', e);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);

// Chart Options
const chartOptions: any = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { 
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 20,
                font: { size: 10, weight: '600' },
                color: '#94a3b8'
            }
        },
        tooltip: {
            backgroundColor: '#1e293b',
            padding: 12,
            titleFont: { size: 12, weight: 'bold' },
            bodyFont: { size: 12 },
            cornerRadius: 8,
            displayColors: false,
        },
    },
};

// Revenue Doughnut Data
const revenueChartData = computed(() => {
    if (!stats.value || !stats.value.revenue_by_category) return null;
    
    const categories = stats.value.revenue_by_category.map((c: any) => c.category.charAt(0).toUpperCase() + c.category.slice(1));
    const totals = stats.value.revenue_by_category.map((c: any) => c.total_revenue);

    return {
        labels: categories.length > 0 ? categories : ['Belum ada data'],
        datasets: [{
            data: totals.length > 0 ? totals : [1],
            backgroundColor: totals.length > 0 ? ['#b66dff', '#047edf', '#fe7096', '#07cdae'] : ['#f1f5f9'],
            hoverOffset: 10,
            borderWidth: 0,
            cutout: '70%'
        }]
    };
});

// Growth Bar Data
const growthChartData = computed(() => {
    if (!stats.value || !stats.value.growth_data) return null;

    return {
        labels: stats.value.growth_data.map((g: any) => g.month),
        datasets: [
            {
                label: 'Tenant baru',
                backgroundColor: '#b66dff',
                borderRadius: 5,
                data: stats.value.growth_data.map((g: any) => g.tenants),
            },
            {
                label: 'Pendapatan (jt)',
                backgroundColor: '#047edf',
                borderRadius: 5,
                data: stats.value.growth_data.map((g: any) => (g.revenue || 0) / 1000000),
            }
        ]
    };
});

const barOptions = {
    ...chartOptions,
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

const formatCurrency = (v: any) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v);
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in mt-2">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <BarChart3 :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800 tracking-tight">Analisa kategori</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium">Distribusi omzet dan pertumbuhan per sektor bisnis</p>
        </div>
        <div class="ml-auto">
            <button @click="fetchData" class="btn-purple group">
                <Loader2 v-if="isLoading" :size="18" class="animate-spin" />
                <TrendingUp v-else :size="18" class="group-hover:scale-110 transition-transform" />
                <span>Sync data</span>
            </button>
        </div>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading && !stats" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div v-for="i in 2" :key="i" class="h-[450px] purple-card animate-pulse"></div>
    </div>

    <!-- Analytics Charts Grid -->
    <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Revenue Chart -->
      <div class="purple-card p-8 flex flex-col items-center">
        <div class="flex items-center justify-between w-full mb-10">
            <div>
                <h4 class="text-base font-bold text-gray-700 tracking-tight">Distribusi omzet</h4>
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Per kategori bisnis</p>
            </div>
            <div class="p-2 bg-purple-50 rounded-lg text-[#b66dff]">
                <PieChart :size="16" />
            </div>
        </div>
        
        <div class="h-[300px] w-full relative mb-10">
            <Doughnut v-if="revenueChartData" :data="revenueChartData" :options="chartOptions" />
            <!-- Summary overlay for doughnut -->
            <div v-if="stats" class="absolute inset-x-0 top-[40%] text-center pointer-events-none">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Total MRR</p>
                <p class="text-lg font-bold text-gray-800">{{ formatCurrency(stats.metrics.mrr) }}</p>
            </div>
        </div>

        <div v-if="stats" class="w-full grid grid-cols-2 gap-4">
            <div v-for="(item, idx) in stats.revenue_by_category" :key="idx" class="p-4 bg-gray-50/50 rounded-xl border border-gray-100/50">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">{{ item.category }}</p>
                <p class="text-sm font-bold text-gray-800">{{ formatCurrency(item.total_revenue) }}</p>
            </div>
        </div>
      </div>

      <!-- Growth Chart -->
      <div class="purple-card p-8">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h4 class="text-base font-bold text-gray-700 tracking-tight">Perkembangan tenant</h4>
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Estimasi 6 bulan terakhir</p>
            </div>
            <div class="p-2 bg-blue-50 rounded-lg text-blue-500">
                <TrendingUp :size="16" />
            </div>
        </div>
        
        <div class="h-[380px]">
            <Bar v-if="growthChartData" :data="growthChartData" :options="barOptions" />
        </div>
        
        <div v-if="stats" class="mt-8 flex items-center justify-between p-4 bg-purple-50/30 rounded-xl border border-purple-100/30">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-[#b66dff] shadow-sm">
                    <BarChart3 :size="14" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Total tenant</p>
                    <p class="text-sm font-bold text-gray-800">{{ stats.metrics.total_tenants }} Bisnis terdaftar</p>
                </div>
            </div>
            <div class="text-right">
                <span class="badge-soft badge-green text-[10px]">{{ stats.metrics.active_tenants }} Aktif</span>
            </div>
        </div>
      </div>
    </div>
  </div>
</template>
