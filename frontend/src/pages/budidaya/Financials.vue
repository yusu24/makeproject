<script setup lang="ts">
import { ref, onMounted, watch, computed } from 'vue';
import { 
  DollarSign, 
  Plus, 
  TrendingDown, 
  TrendingUp,
  Calendar, 
  Receipt,
  ChevronDown,
  Loader2,
  Trash2,
  ShoppingBag,
  ArrowUpRight
} from 'lucide-vue-next';
import api from '../../core/api/api';

const activeTab = ref('costs');
const isLoading = ref(false);
const allCycles = ref<any[]>([]);
const selectedCycleId = ref('');
const costLogs = ref<any[]>([]);
const harvestLogs = ref<any[]>([]);

// Modal state
const showModal = ref(false);
const modalType = ref<'cost' | 'harvest'>('cost');

const costForm = ref({
    cycle_id: '',
    date: new Date().toISOString().split('T')[0],
    category: 'Feeding',
    amount: 0,
    notes: ''
});

const harvestForm = ref({
    cycle_id: '',
    date: new Date().toISOString().split('T')[0],
    quantity: 0,
    weight: 0,
    amount: 0,
    buyer: '',
    notes: ''
});

const fetchInitialData = async () => {
    try {
        const res: any = await api.get('/budidaya/cycles');
        allCycles.value = res.data.data || res.data;
        if (allCycles.value.length > 0) {
            selectedCycleId.value = allCycles.value[0].id;
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
};

const fetchLogs = async () => {
    if (!selectedCycleId.value) return;
    isLoading.value = true;
    try {
        if (activeTab.value === 'costs') {
            const res: any = await api.get('/budidaya/costs', { params: { cycle_id: selectedCycleId.value } });
            costLogs.value = res.data.data || res.data;
        } else {
            const res: any = await api.get('/budidaya/harvests', { params: { cycle_id: selectedCycleId.value } });
            harvestLogs.value = res.data.data || res.data;
        }
    } catch (error) {
        console.error('Fetch logs error:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchInitialData);
watch([selectedCycleId, activeTab], fetchLogs);

const handleOpenModal = (type: 'cost' | 'harvest') => {
    modalType.value = type;
    if (type === 'cost') {
        costForm.value = {
            cycle_id: selectedCycleId.value,
            date: new Date().toISOString().split('T')[0],
            category: 'Feeding',
            amount: 0,
            notes: ''
        };
    } else {
        harvestForm.value = {
            cycle_id: selectedCycleId.value,
            date: new Date().toISOString().split('T')[0],
            quantity: 0,
            weight: 0,
            amount: 0,
            buyer: '',
            notes: ''
        };
    }
    showModal.value = true;
};

const handleSave = async () => {
    if (!selectedCycleId.value) return;
    try {
        if (modalType.value === 'cost') {
            const payload = { 
                ...costForm.value, 
                description: costForm.value.notes 
            };
            await api.post('/budidaya/costs', payload);
        } else {
            const pricePerKg = harvestForm.value.weight > 0 
                ? harvestForm.value.amount / harvestForm.value.weight 
                : 0;
            
            const payload = {
                cycle_id: harvestForm.value.cycle_id,
                date: harvestForm.value.date,
                quantity: harvestForm.value.quantity,
                weight: harvestForm.value.weight,
                price_per_kg: pricePerKg,
                total_revenue: harvestForm.value.amount,
                buyer_name: harvestForm.value.buyer,
                notes: harvestForm.value.notes
            };
            await api.post('/budidaya/harvests', payload);
        }
        showModal.value = false;
        fetchLogs();
    } catch (error: any) {
        console.error('Save error:', error);
        const errorMsg = error.response?.data?.message || 'Gagal menyimpan data keuangan.';
        const validationDetail = error.response?.data?.errors ? '\n' + Object.values(error.response.data.errors).flat().join('\n') : '';
        alert(`${errorMsg}${validationDetail}`);
    }
};

const handleDeleteLog = async (id: string) => {
    if (!confirm('Hapus log ini?')) return;
    try {
        const endpoint = activeTab.value === 'costs' ? '/budidaya/costs' : '/budidaya/harvests';
        await api.delete(`${endpoint}/${id}`);
        fetchLogs();
    } catch (error) {
        alert('Gagal menghapus log');
    }
};

const selectedCycleName = computed(() => {
    return allCycles.value.find(c => c.id === selectedCycleId.value)?.name || 'Pilih siklus';
});

const formatCurrency = (amount: any) => {
    const value = Number(amount);
    if (isNaN(value)) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('id-ID', { 
        day: '2-digit', month: 'short', year: 'numeric' 
    });
};

const totalCosts = computed(() => costLogs.value.reduce((sum, log) => sum + Number(log.amount), 0));
const totalRevenue = computed(() => harvestLogs.value.reduce((sum, log) => sum + Number(log.total_revenue), 0));
const estimatedProfit = computed(() => totalRevenue.value - totalCosts.value);

const getCategoryLabel = (cat: string) => {
    const map: Record<string, string> = {
        'Feeding': 'Pakan',
        'Seed': 'Bibit/benih',
        'Medicine': 'Obat & vitamin',
        'Labor': 'Tenaga kerja',
        'Electricity': 'Listrik & air',
        'Maintenance': 'Pemeliharaan alat',
        'Other': 'Lain-lain',
    };
    return map[cat] || cat;
};

const getStatusLabel = (status: string) => {
    const map: Record<string, string> = {
        'active': 'Aktif',
        'completed': 'Selesai',
    };
    return map[status?.toLowerCase()] || status;
};

</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-end gap-4">
      <div class="flex gap-3">
        <button @click="handleOpenModal('cost')" class="h-10 px-5 bg-slate-800 text-white rounded-lg font-medium text-sm flex items-center gap-2 hover:bg-slate-900 transition-colors shadow-sm">
          <Plus :size="16" />
          Catat biaya
        </button>
        <button @click="handleOpenModal('harvest')" class="h-10 px-5 bg-emerald-600 text-white rounded-lg font-medium text-sm flex items-center gap-2 hover:bg-emerald-700 transition-colors shadow-sm">
          <ShoppingBag :size="16" />
          Catat panen
        </button>
      </div>
    </div>

    <!-- Stats Summary Row -->
    <div v-if="selectedCycleId" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-rose-50 text-rose-500 rounded-xl flex items-center justify-center shrink-0">
                <TrendingDown :size="22" />
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500">Total biaya</p>
                <p class="text-lg font-semibold text-slate-800 tracking-tight tabular-nums">{{ formatCurrency(totalCosts) }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-500 rounded-xl flex items-center justify-center shrink-0">
                <TrendingUp :size="22" />
            </div>
            <div>
                <p class="text-sm font-medium text-slate-500">Total pendapatan</p>
                <p class="text-lg font-semibold text-slate-800 tracking-tight tabular-nums">{{ formatCurrency(totalRevenue) }}</p>
            </div>
        </div>
        <div :class="['p-5 rounded-2xl border shadow-sm flex items-center gap-4', estimatedProfit >= 0 ? 'bg-emerald-600 border-emerald-500' : 'bg-rose-600 border-rose-500']">
            <div class="w-12 h-12 bg-white/20 text-white rounded-xl flex items-center justify-center shrink-0">
                <ArrowUpRight :size="22" />
            </div>
            <div>
                <p class="text-sm font-medium text-white/70">Estimasi laba</p>
                <p class="text-lg font-semibold text-white tracking-tight tabular-nums">{{ formatCurrency(estimatedProfit) }}</p>
            </div>
        </div>
    </div>

    <!-- Cycle Selector & Tabs -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex gap-1 p-1 bg-slate-100 rounded-xl w-fit border border-slate-200">
            <button 
                @click="activeTab = 'costs'"
                :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'costs' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
            >
                <Receipt :size="16" />
                Biaya operasional
            </button>
            <button 
                @click="activeTab = 'harvests'"
                :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'harvests' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
            >
                <ShoppingBag :size="16" />
                Penjualan panen
            </button>
        </div>

        <div class="relative w-full md:w-64">
            <select v-model="selectedCycleId" class="w-full appearance-none px-4 py-2.5 bg-white border border-emerald-200 rounded-lg text-sm font-medium text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all cursor-pointer">
                <option value="" disabled>Pilih siklus</option>
                <option v-for="c in allCycles" :key="c.id" :value="c.id">
                  {{ c.name }} ({{ getStatusLabel(c.status) }})
                </option>
            </select>
            <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-emerald-400 pointer-events-none" :size="16" />
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden min-h-[400px] flex flex-col relative">
        <!-- Loading overlay -->
        <div v-if="isLoading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
            <Loader2 class="text-emerald-500 animate-spin mb-3" :size="36" />
            <p class="font-medium text-slate-400 text-sm">Menghitung neraca...</p>
        </div>

        <!-- Empty: pilih siklus -->
        <div v-if="!selectedCycleId" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4">
                <DollarSign :size="28" class="text-slate-200" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Pilih siklus</h3>
            <p class="text-slate-400 mt-1.5 text-sm max-w-xs">Pilih siklus untuk melihat rincian pengeluaran dan pendapatan.</p>
        </div>

        <!-- Empty: belum ada biaya -->
        <div v-else-if="activeTab === 'costs' && costLogs.length === 0 && !isLoading" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4 text-slate-200">
                <Receipt :size="28" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Belum ada pengeluaran</h3>
            <p class="text-slate-400 mt-1.5 text-sm max-w-xs">Seluruh biaya mulai dari pakan hingga listrik dicatat di sini.</p>
            <button @click="handleOpenModal('cost')" class="mt-4 h-9 px-4 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-sm font-medium transition-colors">
              Catat biaya pertama
            </button>
        </div>

        <!-- Empty: belum ada panen -->
        <div v-else-if="activeTab === 'harvests' && harvestLogs.length === 0 && !isLoading" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4 text-slate-200">
                <ShoppingBag :size="28" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Belum ada hasil panen</h3>
            <p class="text-slate-400 mt-1.5 text-sm max-w-xs">Catat hasil penjualan panen Anda untuk melihat keuntungan.</p>
            <button @click="handleOpenModal('harvest')" class="mt-4 h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors">
              Catat panen pertama
            </button>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-5 py-3 text-sm font-medium text-slate-500">Tanggal</th>
                        
                        <template v-if="activeTab === 'costs'">
                            <th class="px-5 py-3 text-sm font-medium text-slate-500">Kategori</th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500">Keterangan</th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Jumlah</th>
                        </template>

                        <template v-else>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Volume <span class="text-slate-400 font-normal">(kg)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Qty <span class="text-slate-400 font-normal">(ekor)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500">Pembeli</th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Nilai jual</th>
                        </template>

                        <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr 
                        v-for="log in (activeTab === 'costs' ? costLogs : harvestLogs)" 
                        :key="log.id"
                        class="group hover:bg-slate-50/70 transition-colors"
                    >
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <Calendar :size="13" class="text-slate-300 shrink-0" />
                                <span class="text-sm font-medium text-slate-700">{{ formatDate(log.date) }}</span>
                            </div>
                        </td>

                        <template v-if="activeTab === 'costs'">
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-md text-xs font-medium border border-slate-200">
                                    {{ getCategoryLabel(log.category) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-sm text-slate-500 max-w-xs truncate">{{ log.notes || '—' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-rose-600 text-sm tabular-nums">
                              − {{ formatCurrency(log.amount) }}
                            </td>
                        </template>

                        <template v-else>
                            <td class="px-5 py-3 text-right text-sm font-medium text-slate-700 tabular-nums">{{ Number(log.weight).toFixed(2) }}</td>
                            <td class="px-5 py-3 text-right text-sm font-medium text-slate-600 tabular-nums">{{ log.quantity }}</td>
                            <td class="px-5 py-3 text-sm text-emerald-700 font-medium">{{ log.buyer || '—' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-600 text-sm tabular-nums">
                              + {{ formatCurrency(log.total_revenue) }}
                            </td>
                        </template>

                        <td class="px-5 py-3 text-right">
                            <button @click="handleDeleteLog(log.id)" class="p-2 text-slate-300 hover:text-rose-500 hover:bg-rose-50 rounded-lg transition-all opacity-0 group-hover:opacity-100">
                                <Trash2 :size="14" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-300">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div :class="['w-10 h-10 rounded-xl flex items-center justify-center', modalType === 'cost' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600']">
                        <Receipt v-if="modalType === 'cost'" :size="20" />
                        <ShoppingBag v-else :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                          {{ modalType === 'cost' ? 'Pengeluaran baru' : 'Penjualan panen' }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Siklus: {{ selectedCycleName }}</p>
                    </div>
                </div>
                <button @click="showModal = false" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">✕</button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-6 space-y-4">
                <!-- Tanggal -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Tanggal transaksi</label>
                    <input v-model="(modalType === 'cost' ? costForm : harvestForm).date" type="date" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" />
                </div>

                <!-- Cost Form -->
                <template v-if="modalType === 'cost'">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Kategori biaya</label>
                            <select v-model="costForm.category" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm">
                                <option value="Feeding">Pakan</option>
                                <option value="Seed">Bibit/benih</option>
                                <option value="Medicine">Obat & vitamin</option>
                                <option value="Labor">Tenaga kerja</option>
                                <option value="Electricity">Listrik & air</option>
                                <option value="Maintenance">Pemeliharaan alat</option>
                                <option value="Other">Lain-lain</option>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Jumlah nominal <span class="text-slate-400 font-normal">(IDR)</span></label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-400">Rp</span>
                                <input v-model="costForm.amount" type="number" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0" />
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Keterangan biaya <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <textarea v-model="costForm.notes" rows="2" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm placeholder:text-slate-300 resize-none" placeholder="Contoh: Pembelian pakan 10 sak merk hi-pro..."></textarea>
                    </div>
                </template>

                <!-- Harvest Form -->
                <template v-else>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Berat total <span class="text-slate-400 font-normal">(kg)</span></label>
                            <input v-model="harvestForm.weight" type="number" step="0.01" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0,00" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Qty total <span class="text-slate-400 font-normal">(ekor)</span></label>
                            <input v-model="harvestForm.quantity" type="number" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0" />
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Hasil penjualan <span class="text-slate-400 font-normal">(IDR)</span></label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-400">Rp</span>
                                <input v-model="harvestForm.amount" type="number" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0" />
                            </div>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Nama pembeli / broker <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <input v-model="harvestForm.buyer" type="text" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="Nama tengkulak atau perorangan..." />
                        </div>
                    </div>
                </template>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button @click="showModal = false" class="h-10 px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center">
                  Batal
                </button>
                <button 
                    @click="handleSave" 
                    class="h-10 px-6 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all shadow-sm flex items-center justify-center gap-2 disabled:opacity-70"
                >
                    <span>Simpan transaksi</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
