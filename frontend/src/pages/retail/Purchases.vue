<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../core/api/api';
import PurchaseDetailModal from './PurchaseDetailModal.vue';
import { 
  Search, 
  Plus, 
  Filter, 
  FileText, 
  Calendar,
  User,
  CheckCircle,
  Clock,
  XCircle,
  Eye,
  Printer,
  PackageCheck
} from 'lucide-vue-next';

const router = useRouter();
const purchases = ref<any[]>([]);
const isLoading = ref(true);
const selectedPurchase = ref<any>(null);
const isModalOpen = ref(false);

const fetchPurchases = async () => {
  isLoading.value = true;
  try {
    const response: any = await api.get('/retail/purchases');
    purchases.value = response.data?.data || response.data || response;
  } catch (error) {
    console.error('Failed to fetch purchases:', error);
  } finally {
    isLoading.value = false;
  }
};

const viewPurchase = (purchase: any) => {
    selectedPurchase.value = purchase;
    isModalOpen.value = true;
};

onMounted(() => {
  fetchPurchases();
});

const searchQuery = ref('');
const statusFilter = ref('All');

const filteredPurchases = computed(() => {
  return purchases.value.filter(po => {
    const status = po.status?.toLowerCase() || '';
    const filter = statusFilter.value.toLowerCase();
    
    const matchesSearch = (po.invoice_number?.toLowerCase().includes(searchQuery.value.toLowerCase())) || 
                          (po.supplier?.name?.toLowerCase().includes(searchQuery.value.toLowerCase()));
    
    const matchesStatus = statusFilter.value === 'All' || status === filter;
    return matchesSearch && matchesStatus;
  });
});

const getStatusClass = (status: string) => {
    const s = status?.toLowerCase();
    switch (s) {
        case 'received': return 'bg-emerald-50 text-emerald-600 border-emerald-100';
        case 'pending': return 'bg-amber-50 text-amber-600 border-amber-100';
        case 'cancelled': return 'bg-rose-50 text-rose-600 border-rose-100';
        default: return 'bg-slate-50 text-slate-600 border-slate-100';
    }
};

const getStatusIcon = (status: string) => {
    const s = status?.toLowerCase();
    switch (s) {
        case 'received': return CheckCircle;
        case 'pending': return Clock;
        case 'cancelled': return XCircle;
        default: return FileText;
    }
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="router.push('/retail/purchases/create')" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        <span class="hidden md:inline">Buat Pembelian Baru</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari No. PO atau Supplier..." 
          class="input-field w-full pl-10"
        />
      </div>
      <div class="flex items-center gap-2">
         <select v-model="statusFilter" class="input-field cursor-pointer">
             <option value="All">Semua Status</option>
             <option value="Received">Diterima</option>
             <option value="Pending">Pending</option>
             <option value="Cancelled">Dibatalkan</option>
         </select>
          <button class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 transition-colors flex items-center gap-2">
            <Filter :size="16" />
         </button>
      </div>
    </div>

    <!-- Table -->
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">No. PO</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden sm:table-cell">Supplier</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Tanggal</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Total</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-if="isLoading">
                        <td colspan="6" class="p-12 text-center">
                            <div class="w-10 h-10 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin mx-auto mb-4"></div>
                            <p class="text-slate-500 animate-pulse">Memuat data pembelian...</p>
                        </td>
                    </tr>
                    <tr v-else-if="filteredPurchases.length === 0">
                        <td colspan="6" class="p-12 text-center">
                            <p class="text-slate-400 italic">Tidak ada data pembelian ditemukan.</p>
                        </td>
                    </tr>
                    <tr v-for="po in filteredPurchases" :key="po.id" class="hover:bg-slate-50 transition-colors group">
                        <td class="p-4">
                            <span class="font-mono font-medium text-indigo-600 group-hover:underline cursor-pointer" @click="viewPurchase(po)">
                                {{ po.invoice_number }}
                            </span>
                            <p class="text-[10px] text-slate-400 mt-1 uppercase font-bold sm:hidden">{{ po.supplier?.name }}</p>
                            <p class="text-[10px] text-slate-400 mt-1 uppercase font-bold hidden sm:block md:hidden">{{ new Date(po.created_at).toLocaleDateString() }}</p>
                        </td>
                        <td class="p-4 hidden sm:table-cell">
                            <div class="flex items-center gap-2">
                                <User :size="16" class="text-slate-400" />
                                <span class="text-slate-700 font-bold">{{ po.supplier?.name || 'Unknown' }}</span>
                            </div>
                        </td>
                        <td class="p-4 hidden md:table-cell">
                            <div class="flex items-center gap-2 text-slate-600 text-sm font-medium">
                                <Calendar :size="16" class="text-slate-400" />
                                {{ new Date(po.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}
                            </div>
                        </td>
                        <td class="p-4 font-bold text-slate-800 text-sm sm:text-base">{{ formatCurrency(po.total) }}</td>
                        <td class="p-4">
                            <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold border flex items-center gap-1 w-fit uppercase tracking-wider', getStatusClass(po.status)]">
                                <component :is="getStatusIcon(po.status)" :size="12" />
                                {{ po.status }}
                            </span>
                        </td>
                        <td class="p-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button 
                                    @click="viewPurchase(po)"
                                    class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all" 
                                    title="Lihat Detail"
                                >
                                    <Eye :size="18" />
                                </button>
                                <button 
                                    v-if="po.status?.toLowerCase() === 'pending'"
                                    @click="router.push(`/retail/receiving/${po.id}`)"
                                    class="p-2 text-emerald-500 hover:bg-emerald-50 rounded-xl transition-all" 
                                    title="Terima Barang"
                                >
                                    <PackageCheck :size="18" />
                                </button>
                                <button class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-all" title="Cetak PO">
                                    <Printer :size="18" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100 flex items-center justify-between bg-slate-50/50">
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">
                Showing {{ filteredPurchases.length }} records
            </p>
             <div class="flex gap-2">
                <button class="px-4 py-1.5 border border-slate-200 rounded-xl text-xs font-medium text-slate-500 hover:bg-white transition-all disabled:opacity-50" disabled>PREV</button>
                <button class="px-4 py-1.5 border border-slate-200 rounded-xl text-xs font-medium text-slate-500 hover:bg-white transition-all">NEXT</button>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <PurchaseDetailModal 
        v-if="selectedPurchase"
        :purchase="selectedPurchase"
        :is-open="isModalOpen"
        @close="isModalOpen = false"
    />
  </div>
</template>
