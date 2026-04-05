<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '@/core/api/api';
import { 
  Filter, 
  ChevronLeft, 
  ChevronRight,
  TrendingUp,
  ShoppingBag,
  RotateCcw,
  Search,
  CreditCard
} from 'lucide-vue-next';
import ReturnModal from '../ReturnModal.vue';

const props = defineProps<{ range: string }>();
const isLoading = ref(true);
const salesData = ref<any[]>([]);
const summary = ref<any>(null);
const pagination = ref<any>(null);
const currentPage = ref(1);

const fetchData = async (page = 1) => {
    isLoading.value = true;
    currentPage.value = page;
    try {
        const res = (await api.get(`/retail/reports/sales?range=${props.range}&page=${page}`)) as any;
        salesData.value = res.reports.data;
        summary.value = res.summary;
        pagination.value = {
            current: res.reports.current_page,
            last: res.reports.last_page,
            total: res.reports.total
        };
    } catch (error) {
        console.error('Failed to fetch sales report:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchData(1));
watch(() => props.range, () => fetchData(1));

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const getStatusClass = (status: string) => {
    const s = status.toLowerCase();
    if (s === 'completed') return 'bg-emerald-50 text-emerald-600 border-emerald-100';
    if (s === 'pending') return 'bg-amber-50 text-amber-600 border-amber-100';
    if (s === 'returned' || s === 'full_return') return 'bg-rose-50 text-rose-600 border-rose-100';
    if (s === 'partially returned' || s === 'partial_return') return 'bg-orange-50 text-orange-600 border-orange-100';
    return 'bg-slate-50 text-slate-600 border-slate-100';
};

// Return Modal State
const isReturnOpen = ref(false);
const selectedSale = ref<any>(null);

const openReturn = (sale: any) => {
    selectedSale.value = sale;
    isReturnOpen.value = true;
};

const onReturnSuccess = () => {
    fetchData(currentPage.value);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Summary Row -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                <TrendingUp :size="20" />
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Total Omzet</p>
                <h3 class="text-xl font-bold text-slate-800">{{ formatCurrency(summary?.total_revenue || 0) }}</h3>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                <ShoppingBag :size="20" />
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Total Transaksi</p>
                <h3 class="text-xl font-bold text-slate-800">{{ summary?.total_orders || 0 }}</h3>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                <CreditCard :size="20" />
            </div>
            <div>
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Rata-rata Struk</p>
                <h3 class="text-xl font-bold text-slate-800">
                    {{ formatCurrency(summary?.total_orders > 0 ? summary.total_revenue / summary.total_orders : 0) }}
                </h3>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-h-[400px]">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative flex-1 max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                <input type="text" placeholder="Cari invoice atau pelanggan..." class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all" />
            </div>
            <div class="flex gap-2">
                <button class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-xl text-sm font-bold flex items-center gap-2 hover:bg-slate-50 transition-all">
                    <Filter :size="16" /> Filter Lanjut
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/50 text-slate-500 text-xs font-bold uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-4">Invoice</th>
                        <th class="px-6 py-4 text-center hidden sm:table-cell">Waktu</th>
                        <th class="px-6 py-4">Pelanggan</th>
                        <th class="px-6 py-4 text-center hidden md:table-cell">Metode</th>
                        <th class="px-6 py-4 text-right">Total</th>
                        <th class="px-6 py-4 text-center hidden lg:table-cell">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 text-sm">
                    <tr v-if="isLoading" v-for="i in 5" :key="i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-100 rounded w-24"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-100 rounded w-20 mx-auto"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-100 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-100 rounded w-16 mx-auto"></div></td>
                        <td class="px-6 py-4 text-right"><div class="h-4 bg-slate-100 rounded w-24 ml-auto"></div></td>
                        <td class="px-6 py-4 text-center"><div class="h-6 bg-slate-100 rounded-full w-20 mx-auto"></div></td>
                    </tr>
                    <tr v-else v-for="sale in salesData" :key="sale.id" class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-800 text-xs sm:text-sm">{{ sale.invoice_number }}</td>
                        <td class="px-6 py-4 text-center text-slate-500 hidden sm:table-cell">
                             <div class="flex flex-col">
                                <span>{{ new Date(sale.created_at).toLocaleDateString('id-ID') }}</span>
                                <span class="text-[10px] text-slate-400">{{ new Date(sale.created_at).toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'}) }}</span>
                             </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-700 text-xs sm:text-sm">{{ sale.customer?.name || 'Guest' }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center hidden md:table-cell">
                            <span class="text-xs font-bold text-slate-500 px-2.5 py-1 bg-slate-100 rounded-lg">
                                {{ sale.payment_method || 'Cash' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-slate-900 text-xs sm:text-sm">{{ formatCurrency(sale.total) }}</td>
                        <td class="px-6 py-4 text-center hidden lg:table-cell">
                            <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold border uppercase', getStatusClass(sale.status)]">
                                {{ sale.status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button 
                                v-if="sale.status === 'Completed' || sale.status === 'completed'"
                                @click="openReturn(sale)"
                                class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition-colors group relative"
                                title="Retur Barang"
                            >
                                <RotateCcw :size="16" />
                                <span class="absolute bottom-full right-0 mb-2 px-2 py-1 bg-slate-800 text-white text-[10px] rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">Retur Barang</span>
                            </button>
                            <span v-else class="text-xs text-slate-400 italic">No Action</span>
                        </td>
                    </tr>
                    <tr v-if="!isLoading && salesData.length === 0">
                        <td colspan="6" class="px-6 py-12 text-center text-slate-400 italic">
                            Belum ada transaksi di periode ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination && pagination.last > 1" class="p-4 border-t border-slate-100 flex items-center justify-between bg-white">
            <p class="text-xs text-slate-500">Menampilkan {{ salesData.length }} dari {{ pagination.total }} transaksi</p>
            <div class="flex gap-2">
                <button 
                    @click="fetchData(currentPage - 1)" 
                    :disabled="currentPage === 1"
                    class="p-2 border border-slate-200 rounded-lg text-slate-400 hover:text-indigo-600 disabled:opacity-50 transition-all shadow-sm"
                >
                    <ChevronLeft :size="16" />
                </button>
                <div class="flex gap-1">
                    <button 
                        v-for="p in pagination.last" :key="p"
                        @click="fetchData(p)"
                        :class="['w-8 h-8 text-xs font-bold rounded-lg transition-all', currentPage === p ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-500 hover:bg-slate-100']"
                    >
                        {{ p }}
                    </button>
                </div>
                <button 
                    @click="fetchData(currentPage + 1)" 
                    :disabled="currentPage === pagination.last"
                    class="p-2 border border-slate-200 rounded-lg text-slate-400 hover:text-indigo-600 disabled:opacity-50 transition-all shadow-sm"
                >
                    <ChevronRight :size="16" />
                </button>
            </div>
        </div>
    </div>

    <!-- Return Modal -->
    <ReturnModal 
        :is-open="isReturnOpen"
        :sale="selectedSale"
        @close="isReturnOpen = false"
        @success="onReturnSuccess"
    />
  </div>
</template>
