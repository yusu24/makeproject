<template>
  <div class="space-y-6 animate-in">

    <!-- Welcome Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <p class="text-xs font-medium mb-0.5" style="color:#94a3b8;">{{ currentDate }}</p>
        <h1 class="text-xl font-bold" style="color:#0f172a;">Selamat datang, {{ userName }} 👋</h1>
      </div>
      <div class="flex gap-2.5 flex-wrap">
        <button @click="navigateTo('/retail/inventory')" class="retail-btn-secondary">
          <Package :size="15" />
          Stok masuk
        </button>
        <button @click="navigateTo('/retail/pos')" class="retail-btn-primary">
          <ShoppingCart :size="15" />
          Buka POS
        </button>
      </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <!-- Omset -->
      <div class="retail-kpi-card">
        <div class="flex items-center justify-between mb-4">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:#eef2ff;">
            <TrendingUp :size="18" style="color:#6366f1;" />
          </div>
          <span v-if="s0.change" class="retail-badge" :class="s0.isPositive ? 'retail-badge-green' : 'retail-badge-red'">
            {{ s0.change }}
          </span>
        </div>
        <p class="text-[11px] font-semibold uppercase tracking-wider mb-1" style="color:#94a3b8;">Omset hari ini</p>
        <p class="text-2xl font-bold" style="color:#0f172a;">
          <span class="text-sm font-semibold mr-0.5" style="color:#64748b;">Rp</span>{{ new Intl.NumberFormat('id-ID').format(s0.value) }}
        </p>
        <p class="text-[11px] mt-2" style="color:#94a3b8;">Dibanding kemarin</p>
      </div>

      <!-- Pesanan -->
      <div class="retail-kpi-card">
        <div class="flex items-center justify-between mb-4">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:#fdf2f8;">
            <ShoppingBag :size="18" style="color:#ec4899;" />
          </div>
          <span v-if="s1.change" class="retail-badge" :class="s1.isPositive ? 'retail-badge-green' : 'retail-badge-red'">
            {{ s1.change }}
          </span>
        </div>
        <p class="text-[11px] font-semibold uppercase tracking-wider mb-1" style="color:#94a3b8;">Pesanan hari ini</p>
        <p class="text-2xl font-bold" style="color:#0f172a;">{{ s1.value }}</p>
        <p class="text-[11px] mt-2" style="color:#94a3b8;">Transaksi masuk</p>
      </div>

      <!-- Pelanggan Baru -->
      <div class="retail-kpi-card">
        <div class="flex items-center justify-between mb-4">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center" style="background:#f0fdf4;">
            <Users :size="18" style="color:#10b981;" />
          </div>
          <span v-if="s2.change" class="retail-badge" :class="s2.isPositive ? 'retail-badge-green' : 'retail-badge-red'">
            {{ s2.change }}
          </span>
        </div>
        <p class="text-[11px] font-semibold uppercase tracking-wider mb-1" style="color:#94a3b8;">Pelanggan baru</p>
        <p class="text-2xl font-bold" style="color:#0f172a;">{{ s2.value }}</p>
        <p class="text-[11px] mt-2" style="color:#94a3b8;">Terdaftar hari ini</p>
      </div>

      <!-- Stok Menipis -->
      <div class="retail-kpi-card" :style="s3.value > 0 ? 'border-color:#fde68a;' : ''">
        <div class="flex items-center justify-between mb-4">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center" :style="s3.value > 0 ? 'background:#fef9c3;' : 'background:#f8fafc;'">
            <AlertTriangle :size="18" :style="s3.value > 0 ? 'color:#ca8a04;' : 'color:#94a3b8;'" />
          </div>
          <span v-if="s3.value > 0" class="retail-badge retail-badge-amber">Perlu Restock</span>
        </div>
        <p class="text-[11px] font-semibold uppercase tracking-wider mb-1" style="color:#94a3b8;">Stok menipis</p>
        <p class="text-2xl font-bold" :style="s3.value > 0 ? 'color:#ca8a04;' : 'color:#0f172a;'">{{ s3.value }}</p>
        <button @click="navigateTo('/retail/inventory')" class="text-[11px] mt-2 font-semibold" :style="s3.value > 0 ? 'color:#6366f1;' : 'color:#94a3b8;'">
          {{ s3.value > 0 ? 'Lihat produk →' : 'Semua aman ✓' }}
        </button>
      </div>
    </div>

    <!-- Main Grid: Chart + Right Panel -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

      <!-- Left: Chart + Recent Transactions -->
      <div class="xl:col-span-2 space-y-5">

        <!-- Sales Chart -->
        <div class="retail-card p-5">
          <div class="flex items-center justify-between mb-5">
            <div>
              <h3 class="text-[14px] font-semibold" style="color:#0f172a;">Tren penjualan</h3>
              <p class="text-[12px] mt-0.5" style="color:#94a3b8;">7 hari terakhir</p>
            </div>
            <div class="flex items-center gap-2">
              <button @click="navigateTo('/retail/reports')" class="retail-btn-ghost">
                Lihat laporan
                <ArrowRight :size="13" />
              </button>
            </div>
          </div>
          <!-- Chart -->
          <div class="h-56">
            <Bar v-if="(chartData as any).datasets[0]?.data?.length" :data="(chartData as any)" :options="chartOptions" />
            <div v-else class="h-full flex flex-col items-center justify-center gap-2" style="color:#e2e8f0;">
              <TrendingUp :size="40" />
              <p class="text-xs" style="color:#94a3b8;">Data grafik belum tersedia</p>
            </div>
          </div>
        </div>

        <!-- Recent Transactions -->
        <div class="retail-card overflow-hidden">
          <div class="px-5 py-4 flex items-center justify-between border-b" style="border-color:#f1f5f9;">
            <div>
              <h3 class="text-[14px] font-semibold" style="color:#0f172a;">Transaksi terakhir</h3>
              <p class="text-[12px] mt-0.5" style="color:#94a3b8;">Penjualan hari ini</p>
            </div>
            <button @click="navigateTo('/retail/reports')" class="retail-btn-ghost">
              Semua →
            </button>
          </div>

          <!-- Empty state -->
          <div v-if="recentOrders.length === 0" class="py-14 flex flex-col items-center gap-2" style="color:#e2e8f0;">
            <ShoppingCart :size="36" />
            <p class="text-[12px]" style="color:#94a3b8;">Belum ada transaksi hari ini</p>
          </div>

          <div v-else class="retail-table-container" style="border:none; border-radius:0;">
            <table class="retail-table">
              <thead>
                <tr>
                  <th>Pelanggan</th>
                  <th>Waktu</th>
                  <th class="text-right">Total</th>
                  <th class="text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="order in recentOrders" :key="order.id">
                  <td>
                    <div class="flex items-center gap-2.5">
                      <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold text-white flex-shrink-0" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                        {{ (order.customer || 'T').charAt(0).toUpperCase() }}
                      </div>
                      <div>
                        <p class="font-semibold text-[13px]" style="color:#0f172a;">{{ order.customer }}</p>
                        <p class="text-[10px]" style="color:#94a3b8;">{{ order.id }}</p>
                      </div>
                    </div>
                  </td>
                  <td>
                    <div class="flex items-center gap-1.5 text-[12.5px]" style="color:#64748b;">
                      <Clock :size="12" />
                      {{ order.time }}
                    </div>
                  </td>
                  <td class="text-right">
                    <span class="font-bold text-[13px]" style="color:#6366f1;">{{ formatCurrency(order.total) }}</span>
                  </td>
                  <td class="text-center">
                    <span class="retail-badge" :class="order.status === 'Completed' ? 'retail-badge-green' : 'retail-badge-indigo'">
                      {{ order.status === 'Completed' ? 'Selesai' : 'Proses' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Panel -->
      <div class="space-y-5">

        <!-- Low Stock Alert -->
        <div class="retail-card overflow-hidden">
          <div class="px-5 py-4 flex items-center justify-between border-b" style="border-color:#f1f5f9;">
            <div class="flex items-center gap-2">
              <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background:#fef9c3;">
                <AlertTriangle :size="14" style="color:#ca8a04;" />
              </div>
              <h3 class="text-[13.5px] font-semibold" style="color:#0f172a;">Stok menipis</h3>
            </div>
            <span v-if="lowStockItems.length > 0" class="retail-badge retail-badge-amber">{{ lowStockItems.length }} item</span>
          </div>

          <div class="p-4">
            <div v-if="lowStockItems.length === 0" class="py-8 text-center">
              <Package :size="28" class="mx-auto mb-2" style="color:#e2e8f0;" />
              <p class="text-[12px]" style="color:#94a3b8;">Semua stok aman ✓</p>
            </div>

            <div v-else class="space-y-2.5">
              <div
                v-for="(item, i) in lowStockItems.slice(0, 5)"
                :key="i"
                class="flex items-center justify-between p-3 rounded-xl"
                style="background:#f8fafc; border:1px solid #f1f5f9;"
              >
                <div class="min-w-0">
                  <p class="text-[12.5px] font-semibold truncate" style="color:#0f172a;">{{ item.name }}</p>
                  <p class="text-[11px] mt-0.5" :style="item.stock === 0 ? 'color:#ef4444;' : 'color:#ca8a04;'">
                    {{ item.stock === 0 ? 'Habis' : `Sisa ${item.stock} unit` }}
                  </p>
                </div>
                <button @click="navigateTo('/retail/purchases')" class="w-7 h-7 rounded-lg flex items-center justify-center transition-colors flex-shrink-0 ml-2" style="background:#fff;border:1px solid #e2e8f0;color:#94a3b8;">
                  <Plus :size="14" />
                </button>
              </div>
            </div>

            <button @click="navigateTo('/retail/inventory')" class="retail-btn-secondary w-full mt-3 justify-center text-[12px]">
              Kelola inventori
            </button>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="retail-card p-4">
          <h3 class="text-[13.5px] font-semibold mb-3" style="color:#0f172a;">Akses cepat</h3>
          <div class="grid grid-cols-2 gap-2.5">
            <button
              v-for="q in quickActions" :key="q.label"
              @click="navigateTo(q.path)"
              class="flex flex-col items-center gap-2 p-3.5 rounded-xl border transition-all"
              style="border-color:#e2e8f0; background:#f8fafc;"
              @mouseenter="($event.currentTarget as HTMLElement).style.borderColor='#6366f1'; ($event.currentTarget as HTMLElement).style.background='#eef2ff';"
              @mouseleave="($event.currentTarget as HTMLElement).style.borderColor='#e2e8f0'; ($event.currentTarget as HTMLElement).style.background='#f8fafc';"
            >
              <div class="w-8 h-8 rounded-lg flex items-center justify-center" :style="`background:${q.bg};`">
                <component :is="q.icon" :size="16" :style="`color:${q.color};`" />
              </div>
              <span class="text-[11px] font-semibold text-center leading-tight" style="color:#475569;">{{ q.label }}</span>
            </button>
          </div>
        </div>

        <!-- Performance Tip -->
        <div class="rounded-2xl p-5 text-white relative overflow-hidden" style="background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 100%);">
          <div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full opacity-20" style="background:white;"></div>
          <TrendingUp :size="20" class="mb-3 opacity-80" />
          <h3 class="text-[14px] font-bold mb-1.5">Tingkatkan omset! 🚀</h3>
          <p class="text-[12px] opacity-80 leading-relaxed mb-4">Aktifkan diskon bundling untuk meningkatkan nilai rata-rata transaksi pelanggan.</p>
          <button @click="navigateTo('/retail/discounts')" class="text-[11px] font-bold px-4 py-2 rounded-lg transition-colors" style="background:rgba(255,255,255,0.2);">
            Buat Diskon →
          </button>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import api from '@/core/api/api';
import { useRouter } from 'vue-router';
import {
  TrendingUp,
  ShoppingBag,
  ShoppingCart,
  Users,
  AlertTriangle,
  ArrowRight,
  Clock,
  Package,
  Plus,
  Tags,
  FileBarChart,
  UserCheck,
  Truck,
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
const userName = computed(() => userData.value.name?.split(' ')?.[0] || 'Admin');
const currentDate = new Date().toLocaleDateString('id-ID', {
  weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
});

interface StatItem {
  title: string;
  value: number;
  change?: string;
  isPositive?: boolean;
  icon: any;
}

const stats = ref<StatItem[]>([
  { title: 'Omset hari ini', value: 0, change: '+12%', isPositive: true, icon: TrendingUp },
  { title: 'Pesanan hari ini', value: 0, change: '+5%', isPositive: true, icon: ShoppingBag },
  { title: 'Pelanggan baru', value: 0, change: '+3', isPositive: true, icon: Users },
  { title: 'Stok menipis', value: 0, icon: AlertTriangle },
]);

// Safe named accessors to avoid 'possibly undefined' in template
const s0 = computed(() => stats.value[0] ?? { value: 0, change: undefined, isPositive: true, icon: null, title: '' });
const s1 = computed(() => stats.value[1] ?? { value: 0, change: undefined, isPositive: true, icon: null, title: '' });
const s2 = computed(() => stats.value[2] ?? { value: 0, change: undefined, isPositive: true, icon: null, title: '' });
const s3 = computed(() => stats.value[3] ?? { value: 0, change: undefined, isPositive: false, icon: null, title: '' });

const quickActions = [
  { label: 'Produk', path: '/retail/products', icon: Package, bg: '#eef2ff', color: '#6366f1' },
  { label: 'Pelanggan', path: '/retail/customers', icon: Users, bg: '#f0fdf4', color: '#10b981' },
  { label: 'Supplier', path: '/retail/suppliers', icon: Truck, bg: '#fff7ed', color: '#f97316' },
  { label: 'Laporan', path: '/retail/reports', icon: FileBarChart, bg: '#fdf4ff', color: '#a855f7' },
  { label: 'Diskon', path: '/retail/discounts', icon: Tags, bg: '#fff1f2', color: '#f43f5e' },
  { label: 'Staff', path: '/retail/staff', icon: UserCheck, bg: '#fafafa', color: '#64748b' },
];

const recentOrders = ref<any[]>([]);
const lowStockItems = ref<any[]>([]);

const chartData = ref({
  labels: [] as string[],
  datasets: [{
    label: 'Omset',
    backgroundColor: 'rgba(99,102,241,0.85)',
    borderRadius: 8,
    hoverBackgroundColor: '#4f46e5',
    data: [] as number[]
  }]
}) as any;

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: '#0f172a',
      padding: 12,
      titleFont: { size: 12, weight: 'bold' as const, family: 'Inter' },
      bodyFont: { size: 12, family: 'Inter' },
      cornerRadius: 10,
      displayColors: false,
      callbacks: {
        label: (ctx: any) => ' Rp ' + new Intl.NumberFormat('id-ID').format(ctx.raw)
      }
    }
  },
  scales: {
    y: {
      grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false },
      border: { display: false },
      ticks: {
        color: '#94a3b8',
        font: { size: 11, weight: 500, family: 'Inter' },
        callback: (v: any) => v >= 1000000 ? (v / 1000000) + 'jt' : v >= 1000 ? (v / 1000) + 'k' : v
      }
    },
    x: {
      grid: { display: false },
      border: { display: false },
      ticks: { color: '#94a3b8', font: { size: 11, weight: 500, family: 'Inter' } }
    }
  }
};

const fetchDashboardData = async () => {
  try {
    const [summaryRes, chartRes, recentRes, lowStockRes] = await Promise.allSettled([
      api.get('/retail/reports/summary?range=today'),
      api.get('/retail/reports/sales-chart?range=7days'),
      api.get('/retail/sales/recent'),
      api.get('/retail/products/low-stock'),
    ]);

    if (summaryRes.status === 'fulfilled') {
      const d = (summaryRes.value as any).data;
      if (stats.value[0]) stats.value[0].value = d?.total_revenue ?? 0;
      if (stats.value[1]) stats.value[1].value = d?.total_orders ?? 0;
    }

    if (chartRes.status === 'fulfilled') {
      const d = (chartRes.value as any).data;
      chartData.value = {
        labels: d?.labels ?? [],
        datasets: [{
          label: 'Omset',
          backgroundColor: 'rgba(99,102,241,0.85)',
          borderRadius: 8,
          hoverBackgroundColor: '#4f46e5',
          data: d?.data ?? []
        }]
      } as any;
    }

    if (recentRes.status === 'fulfilled') {
      const data = (recentRes.value as any).data || (recentRes.value as any);
      recentOrders.value = (Array.isArray(data) ? data : []).slice(0, 8).map((sale: any) => ({
        id: sale.invoice_number,
        customer: sale.customer?.name || 'Tamu',
        total: sale.total,
        status: sale.status === 'Completed' ? 'Completed' : 'Pending',
        time: new Date(sale.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
      }));
    }

    if (lowStockRes.status === 'fulfilled') {
      const data = (lowStockRes.value as any).data || (lowStockRes.value as any);
      lowStockItems.value = (Array.isArray(data) ? data : []).slice(0, 5).map((p: any) => ({
        name: p.name,
        stock: p.stock,
      }));
      if (stats.value[3]) stats.value[3].value = lowStockItems.value.length;
    }
  } catch (err) {
    console.error('Dashboard fetch error:', err);
  }
};

onMounted(fetchDashboardData);

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0
  }).format(value ?? 0);
};

const navigateTo = (path: string) => router.push(path);
</script>
