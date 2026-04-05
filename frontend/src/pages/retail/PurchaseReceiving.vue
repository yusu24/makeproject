<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../core/api/api';
import { 
  Search, 
  Filter, 
  Calendar,
  User,
  ArrowRight,
  PackageCheck,
  Plus,
  X,
  FileText
} from 'lucide-vue-next';

const router = useRouter();
const purchases = ref<any[]>([]);
const isLoading = ref(true);

// Modal state
const showModal = ref(false);
const allPendingPOs = ref<any[]>([]);
const modalSearch = ref('');
const isLoadingModal = ref(false);

const fetchIncomingPurchases = async () => {
  isLoading.value = true;
  try {
    const response: any = await api.get('/retail/purchases');
    const allPurchases = response.data?.data || response.data || response;
    purchases.value = allPurchases.filter((p: any) => p.status?.toLowerCase() === 'pending');
  } catch (error) {
    console.error('Failed to fetch incoming purchases:', error);
  } finally {
    isLoading.value = false;
  }
};

const openModal = async () => {
  showModal.value = true;
  modalSearch.value = '';
  isLoadingModal.value = true;
  try {
    const response: any = await api.get('/retail/purchases');
    const all = response.data?.data || response.data || response;
    allPendingPOs.value = all.filter((p: any) => p.status?.toLowerCase() === 'pending');
  } catch (error) {
    console.error('Failed to fetch POs:', error);
  } finally {
    isLoadingModal.value = false;
  }
};

const filteredModalPOs = computed(() => {
  const q = modalSearch.value.toLowerCase();
  return allPendingPOs.value.filter(po =>
    po.invoice_number?.toLowerCase().includes(q) ||
    po.supplier?.name?.toLowerCase().includes(q)
  );
});

const selectPO = (id: string) => {
  showModal.value = false;
  router.push(`/retail/receiving/${id}`);
};

const processReceive = (id: string) => {
  router.push(`/retail/receiving/${id}`);
};

onMounted(() => {
  fetchIncomingPurchases();
});

const searchQuery = ref('');

const filteredPurchases = computed(() => {
  return purchases.value.filter(po => {
    return (po.invoice_number?.toLowerCase().includes(searchQuery.value.toLowerCase())) || 
           (po.supplier?.name?.toLowerCase().includes(searchQuery.value.toLowerCase()));
  });
});

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div class="space-y-6">

    <!-- Header -->
    <div class="flex justify-end">
      <button @click="openModal" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        <span class="hidden md:inline">Tambah Penerimaan</span>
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
      <button class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 transition-colors">
        <Filter :size="16" />
      </button>
    </div>

    <!-- Table -->
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">No. PO</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Supplier</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Pesan</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pesanan</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-if="isLoading">
                        <td colspan="5" class="p-12 text-center">
                            <div class="w-10 h-10 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin mx-auto mb-4"></div>
                            <p class="text-slate-500 animate-pulse">Memuat data pesanan...</p>
                        </td>
                    </tr>
                    <tr v-else-if="filteredPurchases.length === 0">
                        <td colspan="5" class="p-12 text-center">
                            <div class="max-w-xs mx-auto text-center space-y-2">
                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto text-slate-300">
                                    <PackageCheck :size="32" />
                                </div>
                                <p class="text-slate-500 font-medium">Tidak ada pesanan yang menunggu penerimaan.</p>
                                <p class="text-xs text-slate-400">Semua pesanan Anda sudah diproses atau dibatalkan.</p>
                            </div>
                        </td>
                    </tr>
                    <tr v-for="po in filteredPurchases" :key="po.id" class="hover:bg-slate-50 transition-colors group">
                        <td class="p-4">
                            <span class="font-mono font-bold text-slate-800">{{ po.invoice_number }}</span>
                            <p class="text-[10px] text-slate-400 mt-1 uppercase font-bold">{{ po.items?.length || 0 }} SKU</p>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2">
                                <User :size="16" class="text-slate-400" />
                                <span class="text-slate-700 font-bold">{{ po.supplier?.name || 'Unknown' }}</span>
                            </div>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2 text-slate-600 text-sm font-medium">
                                <Calendar :size="16" class="text-slate-400" />
                                {{ new Date(po.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}
                            </div>
                        </td>
                        <td class="p-4 font-bold text-indigo-600">{{ formatCurrency(po.total) }}</td>
                        <td class="p-4 text-right">
                            <button 
                                @click="processReceive(po.id)"
                                class="px-4 py-2 bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white rounded-xl transition-all flex items-center gap-2 text-xs font-medium ml-auto active:scale-95"
                            >
                                Proses Terima
                                <ArrowRight :size="14" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Pilih PO -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
      <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl animate-in fade-in zoom-in duration-200">
        <!-- Modal Header -->
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="font-bold text-slate-800">Pilih Pesanan Pembelian</h3>
            <p class="text-xs text-slate-400 mt-0.5">Pilih PO yang barangnya sudah tiba untuk dikonfirmasi</p>
          </div>
          <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
            <X :size="18" />
          </button>
        </div>

        <!-- Modal Search -->
        <div class="p-4 border-b border-slate-100">
          <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="16" />
            <input 
              v-model="modalSearch"
              type="text"
              placeholder="Cari No. PO atau nama supplier..."
              class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-400 focus:bg-white transition-all"
            />
          </div>
        </div>

        <!-- Modal List -->
        <div class="max-h-80 overflow-y-auto">
          <div v-if="isLoadingModal" class="py-12 text-center">
            <div class="w-8 h-8 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin mx-auto mb-3"></div>
            <p class="text-sm text-slate-400">Memuat daftar pesanan...</p>
          </div>
          <div v-else-if="filteredModalPOs.length === 0" class="py-12 text-center">
            <PackageCheck :size="32" class="mx-auto text-slate-200 mb-3" />
            <p class="text-sm text-slate-400 font-medium">Tidak ada PO pending ditemukan</p>
          </div>
          <div
            v-for="po in filteredModalPOs"
            :key="po.id"
            @click="selectPO(po.id)"
            class="p-4 flex items-center gap-4 hover:bg-indigo-50 cursor-pointer border-b border-slate-50 transition-colors group"
          >
            <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors shrink-0">
              <FileText :size="18" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="font-bold text-slate-800 text-sm font-mono">{{ po.invoice_number }}</p>
              <p class="text-xs text-slate-400 truncate">{{ po.supplier?.name }} · {{ po.items?.length || 0 }} item</p>
            </div>
            <div class="text-right shrink-0">
              <p class="text-sm font-bold text-indigo-600">{{ formatCurrency(po.total) }}</p>
              <p class="text-[10px] text-slate-400">{{ new Date(po.created_at).toLocaleDateString('id-ID') }}</p>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-4 bg-slate-50 border-t border-slate-100">
          <button @click="showModal = false" class="h-10 w-full px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-all">Batal</button>
        </div>
      </div>
    </div>

  </div>
</template>
