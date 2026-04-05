<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Activity, Calendar, User, Package, ShoppingCart, TrendingUp, AlertCircle } from 'lucide-vue-next';
import api from '../../core/api/api';

interface ActivityLog {
  id: string;
  type: string;
  description: string;
  user_name: string;
  created_at: string;
  metadata?: any;
}

const activities = ref<ActivityLog[]>([]);
const isLoading = ref(false);
const filter = ref('all');

const fetchActivities = async () => {
  isLoading.value = true;
  try {
    const response: any = await api.get('/retail/activities');
    activities.value = response.data || [];
  } catch (error) {
    console.error('Failed to fetch activities:', error);
    activities.value = [];
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchActivities);

const getActivityIcon = (type: string) => {
  const icons: Record<string, any> = {
    sale: ShoppingCart,
    purchase: Package,
    product: Package,
    stock: TrendingUp,
    customer: User,
    default: Activity,
  };
  return icons[type] || icons.default;
};

const getActivityColor = (type: string) => {
  const colors: Record<string, string> = {
    sale: 'text-emerald-600 bg-emerald-50',
    purchase: 'text-blue-600 bg-blue-50',
    product: 'text-purple-600 bg-purple-50',
    stock: 'text-orange-600 bg-orange-50',
    customer: 'text-indigo-600 bg-indigo-50',
    default: 'text-slate-600 bg-slate-50',
  };
  return colors[type] || colors.default;
};

const formatDate = (dateStr: string) => {
  const date = new Date(dateStr);
  const now = new Date();
  const diff = now.getTime() - date.getTime();
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) return 'Baru saja';
  if (minutes < 60) return `${minutes} menit yang lalu`;
  if (hours < 24) return `${hours} jam yang lalu`;
  if (days < 7) return `${days} hari yang lalu`;
  
  return date.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

const filteredActivities = ref<ActivityLog[]>([]);

const applyFilter = () => {
  if (filter.value === 'all') {
    filteredActivities.value = activities.value;
  } else {
    filteredActivities.value = activities.value.filter(a => a.type === filter.value);
  }
};

// Watch for changes
const updateFilter = (newFilter: string) => {
  filter.value = newFilter;
  applyFilter();
};

// Initial filter
onMounted(() => {
  applyFilter();
});
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="mb-8">
      <div class="flex items-center gap-3 mb-2">
        <div class="p-3 bg-indigo-100 rounded-2xl">
          <Activity :size="28" class="text-indigo-600" />
        </div>
        <div>
          <h1 class="text-3xl font-black text-slate-800">Log Aktivitas</h1>
          <p class="text-sm text-slate-400 font-medium">Riwayat aktivitas sistem retail</p>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="mb-6 flex gap-2 flex-wrap">
      <button
        @click="updateFilter('all')"
        :class="[
          'px-4 py-2 rounded-xl text-sm font-bold transition-all',
          filter === 'all'
            ? 'bg-indigo-600 text-white shadow-lg'
            : 'bg-white text-slate-600 border border-slate-200 hover:border-indigo-300'
        ]"
      >
        Semua
      </button>
      <button
        @click="updateFilter('sale')"
        :class="[
          'px-4 py-2 rounded-xl text-sm font-bold transition-all',
          filter === 'sale'
            ? 'bg-emerald-600 text-white shadow-lg'
            : 'bg-white text-slate-600 border border-slate-200 hover:border-emerald-300'
        ]"
      >
        Penjualan
      </button>
      <button
        @click="updateFilter('purchase')"
        :class="[
          'px-4 py-2 rounded-xl text-sm font-bold transition-all',
          filter === 'purchase'
            ? 'bg-blue-600 text-white shadow-lg'
            : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300'
        ]"
      >
        Pembelian
      </button>
      <button
        @click="updateFilter('product')"
        :class="[
          'px-4 py-2 rounded-xl text-sm font-bold transition-all',
          filter === 'product'
            ? 'bg-purple-600 text-white shadow-lg'
            : 'bg-white text-slate-600 border border-slate-200 hover:border-purple-300'
        ]"
      >
        Produk
      </button>
      <button
        @click="updateFilter('stock')"
        :class="[
          'px-4 py-2 rounded-xl text-sm font-bold transition-all',
          filter === 'stock'
            ? 'bg-orange-600 text-white shadow-lg'
            : 'bg-white text-slate-600 border border-slate-200 hover:border-orange-300'
        ]"
      >
        Stok
      </button>
    </div>

    <!-- Activity Timeline -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
      <div v-if="isLoading" class="text-center py-12">
        <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-indigo-200 border-t-indigo-600"></div>
        <p class="mt-4 text-slate-400 font-medium">Memuat aktivitas...</p>
      </div>

      <div v-else-if="activities.length === 0" class="text-center py-12">
        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
          <AlertCircle :size="40" class="text-slate-300" />
        </div>
        <p class="text-slate-400 font-bold">Belum ada aktivitas</p>
        <p class="text-sm text-slate-300 mt-1">Aktivitas sistem akan muncul di sini</p>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="activity in filteredActivities"
          :key="activity.id"
          class="flex items-start gap-4 p-4 rounded-2xl hover:bg-slate-50 transition-colors"
        >
          <!-- Icon -->
          <div :class="['p-3 rounded-xl', getActivityColor(activity.type)]">
            <component :is="getActivityIcon(activity.type)" :size="20" />
          </div>

          <!-- Content -->
          <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-slate-800">{{ activity.description }}</p>
            <div class="flex items-center gap-3 mt-1">
              <span class="text-xs text-slate-400 font-medium flex items-center gap-1">
                <User :size="12" />
                {{ activity.user_name || 'System' }}
              </span>
              <span class="text-xs text-slate-300">•</span>
              <span class="text-xs text-slate-400 font-medium flex items-center gap-1">
                <Calendar :size="12" />
                {{ formatDate(activity.created_at) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
