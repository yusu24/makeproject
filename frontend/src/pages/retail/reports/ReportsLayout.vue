<script setup lang="ts">
import { ref, watch } from 'vue';
import { RouterView, useRouter, useRoute } from 'vue-router';
import { 
  BarChart3, 
  TrendingUp, 
  DollarSign, 
  ArrowLeftRight, 
  Box, 
  FileText,
  Calendar,
  Download,
  ChevronDown
} from 'lucide-vue-next';

const router = useRouter();
const route = useRoute();

const activeTab = ref(route.path);
watch(() => route.path, (newPath) => {
    activeTab.value = newPath;
});
const dateRange = ref('7days'); // 7days, 30days, month, custom

const menuItems = [
  { name: 'Analytics', path: '/retail/reports', icon: BarChart3 },
  { name: 'Penjualan', path: '/retail/reports/sales', icon: TrendingUp },
  { name: 'Laba Rugi', path: '/retail/reports/profit-loss', icon: DollarSign },
  { name: 'Arus Kas', path: '/retail/reports/cash-flow', icon: ArrowLeftRight },
  { name: 'Stok', path: '/retail/reports/stocks', icon: Box },
  { name: 'Hutang & Piutang', path: '/retail/reports/payables-receivables', icon: FileText },
];

const navigateTo = (path: string) => {
    activeTab.value = path;
    router.push(path);
};

const exportData = (_type: 'pdf' | 'excel') => {
    const baseUrl = import.meta.env.VITE_API_BASE_URL || '/api';
    let endpoint = '';
    
    if (route.path.includes('profit-loss')) {
        endpoint = '/retail/reports/export/profit-loss';
    } else {
        endpoint = '/retail/reports/export/sales';
    }
    
    window.open(`${baseUrl}${endpoint}?range=${dateRange.value}`, '_blank');
};
</script>

<template>
  <div class="space-y-6">
    <!-- Sticky Header & Filter Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <!-- Report Type Dropdown -->
            <div class="relative group min-w-[200px]">
                <BarChart3 class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-indigo-600 transition-colors" :size="18" />
                <select 
                    v-model="activeTab" 
                    @change="navigateTo(activeTab)"
                    class="w-full h-11 pl-10 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all appearance-none cursor-pointer"
                >
                    <option v-for="item in menuItems" :key="item.path" :value="item.path">
                        {{ item.name }}
                    </option>
                </select>
                <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                    <ChevronDown :size="16" />
                </div>
            </div>

            <!-- Date Range Dropdown -->
            <div class="relative group min-w-[160px]">
                <Calendar class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-indigo-600 transition-colors" :size="18" />
                <select 
                    v-model="dateRange"
                    class="w-full h-11 pl-10 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold text-slate-700 outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all appearance-none cursor-pointer"
                >
                    <option value="today">Hari Ini</option>
                    <option value="7days">1 Minggu Terakhir</option>
                    <option value="30days">1 Bulan Terakhir</option>
                    <option value="month">Bulan Ini</option>
                </select>
                <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                    <ChevronDown :size="16" />
                </div>
            </div>
        </div>

        <!-- Export Actions -->
        <div class="flex items-center gap-2">
            <button 
                @click="exportData('excel')" 
                class="hidden md:flex h-11 px-4 items-center gap-2 bg-white border border-slate-200 text-slate-600 hover:text-emerald-600 hover:border-emerald-100 hover:bg-emerald-50 rounded-xl transition-all shadow-sm font-bold text-xs group"
                title="Export Excel"
            >
                <Download :size="18" class="group-hover:scale-110 transition-transform" />
                <span>Excel</span>
            </button>

            <button 
                @click="exportData('pdf')" 
                class="h-11 px-6 flex items-center gap-2 bg-indigo-600 text-white hover:bg-indigo-700 rounded-xl transition-all shadow-lg shadow-indigo-100 font-bold text-xs group"
            >
                <FileText :size="18" class="group-hover:scale-110 transition-transform" />
                <span>Cetak Laporan</span>
            </button>
        </div>
    </div>

    <!-- Page Content Area -->
    <div class="relative min-h-[500px]">
        <router-view v-slot="{ Component }">
            <transition name="fade-slide" mode="out-in">
                <component :is="Component" :range="dateRange" />
            </transition>
        </router-view>
    </div>
  </div>
</template>

<style scoped>
.fade-slide-enter-active,
.fade-slide-leave-active {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.fade-slide-enter-from {
  opacity: 0;
  transform: translateY(10px);
}

.fade-slide-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
