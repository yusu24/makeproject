<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import api from '@/core/api/api';
import { useRouter } from 'vue-router';
import { 
  TrendingUp, 
  ShoppingBag, 
  Users, 
  AlertTriangle,
  ArrowRight,
  Clock,
  Package,
  Plus
} from 'lucide-vue-next';
import { Bar } from 'vue-chartjs';
import { 
  Chart as ChartJS, 
  Title, 
  Tooltip, 
  Legend, 
  BarElement, 
  CategoryScale, 
  LinearScale 
} from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const router = useRouter();
const userData = computed(() => {
    const json = localStorage.getItem('user');
    return json ? JSON.parse(json) : { name: 'Admin' };
});
const userName = computed(() => userData.value.name || 'Admin');
const currentDate = new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });


// Stats Data
const stats = ref([
  { title: 'Omset Hari Ini', value: 0, change: '', isPositive: true, icon: TrendingUp, color: 'text-indigo-600 bg-indigo-50' },
  { title: 'Pesanan Hari Ini', value: 0, change: '', isPositive: true, icon: ShoppingBag, color: 'text-emerald-600 bg-emerald-50' },
  { title: 'Pelanggan Baru', value: 0, change: '', isPositive: false, icon: Users, color: 'text-blue-600 bg-blue-50' },
  { title: 'Stok Menipis', value: 0, action: 'Lihat Item', icon: AlertTriangle, color: 'text-amber-600 bg-amber-50' },
]);

const fetchDashboardData = async () => {
    try {
        // 1. Summary Stats (Today) - Wrapped in .data
        const summaryRes: any = await api.get('/retail/reports/summary?range=today');
        stats.value[0]!.value = summaryRes.data.total_revenue;
        stats.value[1]!.value = summaryRes.data.total_orders;
        
        // 2. Sales Chart - Wrapped in .data
        const chartRes: any = await api.get('/retail/reports/sales-chart?range=7days');
        chartData.value = {
            labels: chartRes.data.labels,
            datasets: [
                {
                    label: 'Omset',
                    backgroundColor: '#4f46e5',
                    borderRadius: 6,
                    data: chartRes.data.data
                }
            ]
        };

        // 3. Recent Orders
        // 3. Recent Orders - SaleController uses BaseRetailController (WRAPPED in .data)
        const recentRes = await api.get('/retail/sales/recent');
        // Check if wrapped in data.data or just data
        const recentData = recentRes.data || recentRes; 
        recentOrders.value = recentData.map((sale: any) => ({
            id: sale.invoice_number, // Use invoice number if available, else ID
            customer: sale.customer ? sale.customer.name : 'Guest',
            total: sale.total,
            status: sale.status,
            time: new Date(sale.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        }));

        // 4. Low Stock
        // 4. Low Stock - ProductController uses BaseRetailController (WRAPPED in .data)
        const lowStockRes = await api.get('/retail/products/low-stock');
        const lowStockData = lowStockRes.data || lowStockRes;
        lowStockItems.value = lowStockData.map((product: any) => ({
            name: product.name,
            stock: product.stock,
            status: product.stock === 0 ? 'Out of Stock' : 'Low Stock'
        }));
        
        // Update "Stok Menipis" count in stats
        stats.value[3]!.value = lowStockItems.value.length;

    } catch (error) {
        console.error("Failed to fetch dashboard data:", error);
    }
};

onMounted(() => {
    fetchDashboardData();
});

// Recent Orders
const recentOrders = ref<any[]>([]);

// Low Stock
const lowStockItems = ref<any[]>([]);

// Chart Data
const chartData = ref({
  labels: [],
  datasets: [
    {
      label: 'Omset',
      backgroundColor: '#4f46e5',
      borderRadius: 6,
      data: []
    }
  ]
});

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    y: {
       grid: { color: '#f1f5f9' },
       ticks: { callback: (value: any) => value / 1000 + 'k' }
    },
    x: { grid: { display: false } }
  }
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

const navigateTo = (route: string) => {
    router.push(route);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Top Section: Welcome & Quick Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-800">Halo, {{ userName }}! 👋</h2>
        <p class="text-slate-500 mt-1">{{ currentDate }}</p>
      </div>
      <div class="flex gap-2">
         <button @click="navigateTo('/retail/inventory')" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 hover:text-indigo-600 hover:border-indigo-200 rounded-xl flex items-center gap-2 transition-all shadow-sm">
            <Package :size="18" />
            Stok Masuk
        </button>
        <button @click="navigateTo('/retail/pos')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-500/20 flex items-center gap-2 transition-all active:scale-95">
            <Plus :size="18" />
            Buat Pesanan
        </button>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="(stat, index) in stats" :key="index" class="glass-card p-5">
            <div class="flex justify-between items-start mb-4">
                <div :class="['p-3 rounded-xl', stat.color]">
                    <component :is="stat.icon" :size="20" />
                </div>
                 <span v-if="stat.change" :class="['text-xs font-bold px-2 py-1 rounded-full', stat.isPositive ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600']">
                    {{ stat.change }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mb-1 font-medium">{{ stat.title }}</p>
            <h3 class="text-2xl font-bold text-slate-800">
                <span v-if="index === 0">Rp</span>
                {{ index === 0 ? new Intl.NumberFormat('id-ID').format(stat.value) : stat.value }}
            </h3>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left Column: Chart & Recent Orders -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Sales Chart -->
            <div class="glass-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-slate-800">Tren Penjualan Mingguan</h3>
                     <button @click="navigateTo('/retail/reports')" class="text-sm text-indigo-600 font-medium hover:underline">Lihat Laporan</button>
                </div>
                <div class="h-64">
                    <Bar :data="chartData" :options="chartOptions" />
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="glass-card overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Transaksi Terakhir</h3>
                    <button @click="navigateTo('/retail/reports')" class="text-sm text-indigo-600 font-medium hover:underline flex items-center gap-1">
                        Semua Transaksi <ArrowRight :size="14" />
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                            <tr>
                                <th class="p-4">Pembeli</th>
                                <th class="p-4 text-center">Waktu</th>
                                <th class="p-4 text-right">Total</th>
                                <th class="p-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="order in recentOrders" :key="order.id" class="hover:bg-slate-50 transition-colors">
                                <td class="p-4 font-medium text-slate-800">
                                    {{ order.customer }}
                                    <p class="text-xs text-slate-400 font-normal">{{ order.id }}</p>
                                </td>
                                <td class="p-4 text-center text-slate-500 text-sm flex items-center justify-center gap-1">
                                    <Clock :size="12" /> {{ order.time }}
                                </td>
                                <td class="p-4 text-right font-bold text-slate-800">{{ formatCurrency(order.total) }}</td>
                                <td class="p-4 text-center">
                                    <span :class="['px-2 py-1 rounded-full text-xs font-bold', order.status === 'Completed' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600']">
                                        {{ order.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Quick Actions & Alerts -->
        <div class="space-y-6">
            <!-- Low Stock Alert -->
            <div class="glass-card p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <AlertTriangle class="text-amber-500" :size="20" />
                    Stok Menipis
                </h3>
                <div class="space-y-3">
                    <div v-for="(item, i) in lowStockItems" :key="i" class="flex items-center justify-between p-3 bg-amber-50/50 rounded-xl border border-amber-100">
                        <div>
                            <p class="font-bold text-slate-700 text-sm">{{ item.name }}</p>
                            <p class="text-xs text-amber-600 font-medium">{{ item.status }} ({{ item.stock }} left)</p>
                        </div>
                        <button @click="navigateTo('/retail/purchases')" class="text-xs bg-white border border-amber-200 text-amber-600 px-2 py-1 rounded-lg hover:bg-amber-100 transition-colors">
                            Restock
                        </button>
                    </div>
                </div>
                <button @click="navigateTo('/retail/inventory')" class="w-full mt-4 py-2 text-sm text-slate-500 hover:text-slate-800 font-medium border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors">
                    Lihat Semua Inventori
                </button>
            </div>

            <!-- Quick Tips / Promo (Placeholder for "Interesting") -->
            <div class="bg-gradient-to-br from-indigo-600 to-purple-600 p-6 rounded-2xl shadow-lg text-white relative overflow-hidden group">
                <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                    <TrendingUp :size="100" />
                </div>
                <h3 class="text-lg font-bold mb-2 relative z-10">Tingkatkan Penjualan! 🚀</h3>
                <p class="text-indigo-100 text-sm mb-4 relative z-10">
                    Produk "Chitato Sapi Panggang" sedang tren minggu ini. Pastikan stok tersedia!
                </p>
                <button @click="navigateTo('/retail/reports')" class="bg-white text-indigo-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-indigo-50 transition-colors relative z-10 shadow-sm">
                    Lihat Analisis
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
