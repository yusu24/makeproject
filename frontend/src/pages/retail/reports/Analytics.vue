<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '@/core/api/api';
import { 
  TrendingUp, 
  ShoppingBag, 
  DollarSign, 
  BarChart3,
  AlertTriangle,
  ArrowUpRight,
  ArrowDownRight
} from 'lucide-vue-next';
import { Line } from 'vue-chartjs';
import { 
  Chart as ChartJS, 
  Title, Tooltip, Legend, 
  LineElement, LinearScale, PointElement, CategoryScale,
  BarElement, ArcElement
} from 'chart.js';

ChartJS.register(
  Title, Tooltip, Legend, 
  LineElement, LinearScale, PointElement, CategoryScale,
  BarElement, ArcElement
);

const props = defineProps<{ range: string }>();
const isLoading = ref(true);
const stats = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        stats.value = await api.get(`/retail/reports/dashboard?range=${props.range}`);
        
        // Update charts
        updateRevenueChart();
    } catch (error) {
        console.error('Failed to fetch dashboard data:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);
watch(() => props.range, fetchData);

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

// Line Chart: Penjualan vs Laba
const revenueChartData = ref<any>({
    labels: [],
    datasets: []
});

const updateRevenueChart = () => {
    if (!stats.value) return;
    revenueChartData.value = {
        labels: stats.value.charts.labels,
        datasets: [
            {
                label: 'Penjualan',
                data: stats.value.charts.revenue,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: 'Laba Bersih',
                data: stats.value.charts.profit,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointHoverRadius: 6
            }
        ]
    };
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom' as any },
        tooltip: {
            mode: 'index' as const,
            intersect: false,
            padding: 12,
            backgroundColor: 'rgba(15, 23, 42, 0.9)',
            titleFont: { size: 13, weight: 'bold' as const }
        }
    },
    scales: {
        y: { 
            beginAtZero: true, 
            grid: { color: '#f1f5f9' },
            ticks: { font: { size: 11 }, callback: (v: any) => v >= 1000000 ? (v/1000000) + 'jt' : (v/1000) + 'k' }
        },
        x: { grid: { display: false }, ticks: { font: { size: 11 } } }
    }
};
</script>

<template>
  <div class="space-y-6">
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Revenue Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm transition-all hover:shadow-md">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                    <TrendingUp :size="20" />
                </div>
                <!-- Mock Trend -->
                <div class="flex items-center gap-1 text-emerald-600 text-xs font-bold bg-emerald-50 px-2 py-1 rounded-full">
                    <ArrowUpRight :size="12" /> +12.5%
                </div>
            </div>
            <p class="text-slate-500 text-sm font-medium mb-1">Total Penjualan</p>
            <h3 class="text-2xl font-bold text-slate-800 tracking-tight">
                {{ formatCurrency(stats?.kpis?.total_revenue || 0) }}
            </h3>
        </div>

        <!-- Profit Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm transition-all hover:shadow-md">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <DollarSign :size="20" />
                </div>
                <div class="flex items-center gap-1 text-emerald-600 text-xs font-bold bg-emerald-50 px-2 py-1 rounded-full">
                    <ArrowUpRight :size="12" /> +8.2%
                </div>
            </div>
            <p class="text-slate-500 text-sm font-medium mb-1">Laba Bersih</p>
            <h3 class="text-2xl font-bold text-slate-800 tracking-tight">
                {{ formatCurrency(stats?.kpis?.net_profit || 0) }}
            </h3>
        </div>

        <!-- Orders Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm transition-all hover:shadow-md">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                    <ShoppingBag :size="20" />
                </div>
                <div class="flex items-center gap-1 text-rose-600 text-xs font-bold bg-rose-50 px-2 py-1 rounded-full">
                    <ArrowDownRight :size="12" /> -2.4%
                </div>
            </div>
            <p class="text-slate-500 text-sm font-medium mb-1">Total Transaksi</p>
            <h3 class="text-2xl font-bold text-slate-800 tracking-tight">
                {{ stats?.kpis?.total_orders || 0 }}
            </h3>
        </div>

        <!-- average order value -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm transition-all hover:shadow-md">
            <div class="flex justify-between items-start mb-4">
                <div class="p-3 bg-amber-50 text-amber-600 rounded-xl">
                    <BarChart3 :size="20" />
                </div>
            </div>
            <p class="text-slate-500 text-sm font-medium mb-1">Rata-rata Penjualan</p>
            <h3 class="text-2xl font-bold text-slate-800 tracking-tight">
                {{ formatCurrency(stats?.kpis?.avg_order_value || 0) }}
            </h3>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Line Chart -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-8">
                <div>
                   <h3 class="text-lg font-bold text-slate-800">Tren Penjualan & Laba</h3>
                   <p class="text-sm text-slate-500">Visualisasi pertumbuhan harian bisnis Anda.</p>
                </div>
                <div class="flex gap-4">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                        <span class="w-2.5 h-2.5 bg-indigo-500 rounded-full"></span> Penjualan
                    </div>
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                        <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span> Laba
                    </div>
                </div>
            </div>
            <div class="h-[320px]">
                <Line v-if="!isLoading" :data="revenueChartData" :options="chartOptions" />
                <div v-else class="h-full flex items-center justify-center">
                    <div class="w-8 h-8 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
            </div>
        </div>

        <!-- Sidebar List: Recap -->
        <div class="space-y-6">
            <!-- Top Products -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h3 class="text-lg font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <TrendingUp class="text-indigo-600" :size="20" />
                    Produk Terlaris
                </h3>
                <div class="space-y-4">
                    <div v-for="(product, i) in stats?.top_products" :key="i" class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center text-xs font-bold text-slate-500">
                            {{ (i as number) + 1 }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-800 truncate">{{ product.name }}</p>
                            <p class="text-xs text-slate-500">{{ product.total_sold }} terjual</p>
                        </div>
                        <div class="text-right">
                             <p class="text-sm font-bold text-slate-800">{{ formatCurrency(product.revenue) }}</p>
                        </div>
                    </div>
                    <div v-if="!stats?.top_products?.length && !isLoading" class="text-center py-4 text-slate-400 text-sm italic">
                        Belum ada data penjualan.
                    </div>
                </div>
                <button class="w-full mt-6 py-2.5 text-sm font-bold text-indigo-600 border border-indigo-50 rounded-xl hover:bg-indigo-50 transition-colors">
                    Semua Produk
                </button>
            </div>

            <!-- Stock Alert -->
            <div class="bg-slate-900 p-6 rounded-2xl shadow-xl shadow-slate-900/20 text-white relative overflow-hidden">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-white/5 rounded-full blur-2xl"></div>
                <h3 class="text-lg font-bold mb-4 flex items-center gap-2 relative z-10">
                    <AlertTriangle class="text-amber-400" :size="20" />
                    Peringatan Stok
                </h3>
                <div class="space-y-3 relative z-10">
                    <div v-for="item in stats?.stock_alerts" :key="item.id" class="flex items-center justify-between text-sm">
                        <span class="text-slate-400 truncate max-w-[150px]">{{ item.name }}</span>
                        <span class="font-bold text-rose-400">{{ item.stock }} item</span>
                    </div>
                    <div v-if="!stats?.stock_alerts?.length && !isLoading" class="text-slate-500 text-sm italic">
                        Semua stok dalam keadaan baik.
                    </div>
                </div>
                <button class="w-full mt-6 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold transition-all backdrop-blur-md">
                    Kelola Inventori
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
