<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '../../core/api/api';
import { 
  BarChart2, 
  TrendingUp, 
  DollarSign, 
  ShoppingBag, 
  Calendar,
  Download
} from 'lucide-vue-next';
import { Bar, Doughnut } from 'vue-chartjs';
import { 
  Chart as ChartJS, 
  Title, 
  Tooltip, 
  Legend, 
  BarElement, 
  CategoryScale, 
  LinearScale, 
  ArcElement 
} from 'chart.js';

// Register ChartJS components
ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement);

const dateRange = ref('7days');
const isLoading = ref(true);

// Summary Stats
const stats = ref([
  { title: 'Total Pendapatan', value: 0, change: '+0%', icon: DollarSign, color: 'text-emerald-600 bg-emerald-50' },
  { title: 'Total Keuntungan', value: 0, change: '+0%', icon: TrendingUp, color: 'text-indigo-600 bg-indigo-50' },
  { title: 'Total Pesanan', value: 0, change: '+0%', icon: ShoppingBag, color: 'text-blue-600 bg-blue-50' },
  { title: 'Rata-rata Keranjang', value: 0, change: '+0%', icon: BarChart2, color: 'text-amber-600 bg-amber-50' },
]);

// Top Products
const topProducts = ref<any[]>([]);

// Chart Data - Sales (Bar)
const salesChartData = ref({
  labels: [],
  datasets: [
    {
      label: 'Pendapatan (Rp)',
      backgroundColor: '#4f46e5',
      borderRadius: 6,
      data: []
    }
  ]
});

const salesChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: { 
        backgroundColor: '#1e293b',
        padding: 12,
        cornerRadius: 8,
        displayColors: false,
        callbacks: {
            label: (context: any) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(context.raw)
        }
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: { color: '#f1f5f9' },
      ticks: { callback: (value: any) => new Intl.NumberFormat('id-ID').format(value / 1000) + 'k' }
    },
    x: {
      grid: { display: false }
    }
  }
};

// Chart Data - Categories (Doughnut)
const categoryChartData = ref({
  labels: [],
  datasets: [
    {
      backgroundColor: ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#64748b'],
      data: []
    }
  ]
});

const categoryChartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'bottom' as const, labels: { usePointStyle: true, padding: 20 } }
  }
};

const fetchReportData = async () => {
  isLoading.value = true;
  try {
    const rangeParam = getRangeParam(dateRange.value);
    
    // Fetch summary
    const summaryRes: any = await api.get(`/retail/reports/summary?range=${rangeParam}`);
    stats.value[0]!.value = summaryRes.data.total_revenue || 0;
    stats.value[1]!.value = summaryRes.data.total_profit || 0;
    stats.value[2]!.value = summaryRes.data.total_orders || 0;
    stats.value[3]!.value = summaryRes.data.avg_cart || 0;
    
    // Fetch sales chart
    const salesRes: any = await api.get(`/retail/reports/sales-chart?range=${rangeParam}`);
    salesChartData.value.labels = salesRes.data.labels || [];
    salesChartData.value.datasets[0]!.data = salesRes.data.data || [];
    
    // Fetch top products
    const productsRes: any = await api.get(`/retail/reports/top-products?range=${rangeParam}`);
    topProducts.value = productsRes.data || [];
    
    // Fetch category distribution
    const categoryRes: any = await api.get(`/retail/reports/category-distribution?range=${rangeParam}`);
    const categories = categoryRes.data || [];
    categoryChartData.value.labels = categories.map((c: any) => c.name);
    categoryChartData.value.datasets[0]!.data = categories.map((c: any) => c.total_quantity);
    
  } catch (error) {
    console.error('Failed to fetch report data:', error);
  } finally {
    isLoading.value = false;
  }
};

const getRangeParam = (range: string) => {
  const mapping: any = {
    'today': 'today',
    '7days': '7days',
    '30days': '30days',
    'month': 'month'
  };
  return mapping[range] || '7days';
};

onMounted(() => {
  fetchReportData();
});

watch(dateRange, () => {
  fetchReportData();
});

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end gap-2">
       <div class="relative">
           <select v-model="dateRange" class="h-10 appearance-none bg-white border border-slate-200 text-slate-700 py-2 pl-4 pr-10 rounded-lg hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-all cursor-pointer font-medium text-sm">
               <option value="today">Hari Ini</option>
               <option value="7days">7 Hari Terakhir</option>
               <option value="30days">30 Hari Terakhir</option>
               <option value="month">Bulan Ini</option>
           </select>
           <Calendar :size="16" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
       </div>
      <button class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
          <Download :size="18" />
          Export
      </button>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="(stat, index) in stats" :key="index" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div :class="['w-10 h-10 rounded-xl flex items-center justify-center', stat.color]">
                    <component :is="stat.icon" :size="20" />
                </div>
                <span :class="['text-xs font-bold px-2 py-1 rounded-full', stat.change.startsWith('+') ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600']">
                    {{ stat.change }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mb-1">{{ stat.title }}</p>
            <h3 class="text-2xl font-bold text-slate-800">
                <span v-if="index < 2">Rp</span>
                {{ index < 2 ? new Intl.NumberFormat('id-ID').format(stat.value) : new Intl.NumberFormat('id-ID').format(stat.value) }}
            </h3>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sales Chart -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-lg font-bold text-slate-800 mb-6">Grafik Penjualan</h3>
            <div class="h-80">
                <Bar :data="salesChartData" :options="salesChartOptions" />
            </div>
        </div>

        <!-- Category Chart -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col">
            <h3 class="text-lg font-bold text-slate-800 mb-6">Kategori Terlaris</h3>
            <div class="h-64 flex-1 flex items-center justify-center">
                <Doughnut :data="categoryChartData" :options="categoryChartOptions" />
            </div>
        </div>
    </div>

    <!-- Top Products Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-800">Produk Terlaris</h3>
            <button class="text-sm text-indigo-600 font-medium hover:underline">Lihat Semua</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                        <th class="p-4 font-semibold">Produk</th>
                        <th class="p-4 font-semibold text-center">Terjual</th>
                        <th class="p-4 font-semibold text-right">Pendapatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-if="topProducts.length === 0">
                        <td colspan="3" class="p-8 text-center text-slate-400">
                            Belum ada data penjualan
                        </td>
                    </tr>
                    <tr v-for="(product, index) in topProducts" :key="index" class="hover:bg-slate-50 transition-colors">
                        <td class="p-4 flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 text-xs flex items-center justify-center font-bold">
                                {{ index + 1 }}
                            </span>
                            <span class="font-medium text-slate-800">{{ product.name }}</span>
                        </td>
                        <td class="p-4 text-center text-slate-600">{{ product.total_sold }}</td>
                        <td class="p-4 text-right font-bold text-slate-800">{{ formatCurrency(product.total_revenue) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
  </div>
</template>
