<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '../../../core/api/api';
import { 
  FileText, 
  UserPlus, 
  ArrowUpRight, 
  ArrowDownLeft,
  Clock,
  AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    range: {
        type: String,
        default: '7days'
    }
});

const data = ref<any>(null);
const isLoading = ref(true);
const showReceivablesModal = ref(false);
const showPayablesModal = ref(false);
const showSettlementModal = ref(false);
const transactions = ref<any[]>([]);
const isFetchingTransactions = ref(false);
const selectedTransaction = ref<any>(null);
const settlementAmount = ref<number>(0);
const settlementMethod = ref<'Cash' | 'Bank'>('Cash');
const isProcessingSettlement = ref(false);
const settlementType = ref<'receivable' | 'payable'>('receivable');
const recentPayments = ref<any[]>([]);

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const fetchData = async () => {
    isLoading.value = true;
    try {
        const [reportRes, paymentRes]: any = await Promise.all([
            api.get('/retail/reports/payables-receivables', { params: { range: props.range } }),
            api.get('/retail/reports/recent-payments')
        ]);
        data.value = reportRes.data;
        recentPayments.value = paymentRes.data;
    } catch (error) {
        console.error('Failed to fetch data:', error);
    } finally {
        isLoading.value = false;
    }
};

const openReceivablesModal = async () => {
    showReceivablesModal.value = true;
    isFetchingTransactions.value = true;
    try {
        const response: any = await api.get('/retail/reports/receivables-transactions');
        transactions.value = response.data;
    } catch (error) {
        console.error('Failed to fetch receivables:', error);
    } finally {
        isFetchingTransactions.value = false;
    }
};

const openPayablesModal = async () => {
    showPayablesModal.value = true;
    isFetchingTransactions.value = true;
    try {
        const response: any = await api.get('/retail/reports/payables-transactions');
        transactions.value = response.data;
    } catch (error) {
        console.error('Failed to fetch payables:', error);
    } finally {
        isFetchingTransactions.value = false;
    }
};

const openSettlementModal = (item: any, type: 'receivable' | 'payable') => {
    selectedTransaction.value = item;
    settlementType.value = type;
    settlementAmount.value = item.total - item.amount_paid;
    showSettlementModal.value = true;
};

const submitSettlement = async () => {
    if (!selectedTransaction.value || settlementAmount.value <= 0) return;
    
    isProcessingSettlement.value = true;
    try {
        const url = settlementType.value === 'receivable' 
            ? `/retail/sales/${selectedTransaction.value.id}/payment`
            : `/retail/purchases/${selectedTransaction.value.id}/payment`;
            
        await api.post(url, { 
            amount: settlementAmount.value,
            payment_method: settlementMethod.value
        });
        
        showSettlementModal.value = false;
        // Refresh data
        fetchData();
        if (showReceivablesModal.value) openReceivablesModal();
        if (showPayablesModal.value) openPayablesModal();
    } catch (error) {
        console.error('Failed to submit settlement:', error);
        alert('Gagal mencatat pelunasan.');
    } finally {
        isProcessingSettlement.value = false;
    }
};

onMounted(fetchData);

watch(() => props.range, fetchData);
</script>

<template>
  <div class="space-y-8">
    <!-- KPI Header -->
    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 gap-6 animate-pulse">
        <div v-for="i in 2" :key="i" class="h-28 bg-slate-100 rounded-2xl"></div>
    </div>
    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group">
            <div class="flex items-center gap-4 mb-4 relative z-10">
                <div class="p-2.5 bg-rose-50 text-rose-600 rounded-xl">
                    <ArrowUpRight :size="20" />
                </div>
                <div>
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Hutang Supplier</h4>
                    <p class="text-2xl font-black text-slate-800">{{ formatCurrency(data?.payables?.total || 0) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-rose-600 font-bold text-[10px] relative z-10">
                <AlertCircle :size="12" /> {{ data?.payables?.count || 0 }} Tagihan menunggu pembayaran
            </div>
            <FileText class="absolute -right-4 -bottom-4 text-slate-50 opacity-10 group-hover:scale-110 transition-transform" :size="120" />
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group">
            <div class="flex items-center gap-4 mb-4 relative z-10">
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl">
                    <ArrowDownLeft :size="20" />
                </div>
                <div>
                    <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Total Piutang Pelanggan</h4>
                    <p class="text-2xl font-black text-slate-800">{{ formatCurrency(data?.receivables?.total || 0) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-emerald-600 font-bold text-[10px] relative z-10">
                <Clock :size="12" /> {{ data?.receivables?.count || 0 }} Transaksi belum lunas
            </div>
            <FileText class="absolute -right-4 -bottom-4 text-slate-50 opacity-10 group-hover:scale-110 transition-transform" :size="120" />
        </div>
    </div>

    <!-- Lists -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Payables -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 tracking-tight">Daftar Hutang Terbesar</h3>
                <button @click="openPayablesModal" class="text-xs font-bold text-indigo-600 hover:underline">Lihat Semua</button>
            </div>
            <div v-if="isLoading" class="p-12 text-center text-slate-400">Memuat data...</div>
            <div v-else-if="!data?.payables?.list?.length" class="p-12 text-center text-slate-400">Tidak ada hutang aktif.</div>
            <div v-else class="divide-y divide-slate-50">
                <div v-for="(p, i) in data.payables.list" :key="i" class="p-4 hover:bg-slate-50/50 transition-colors flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-9 h-9 bg-rose-50 rounded-full flex items-center justify-center font-bold text-rose-500 text-[10px]">
                            SUP
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ p.name }}</p>
                            <p class="text-[10px] text-slate-400 font-medium tracking-tight">Terakhir transaksi: {{ p.latest_date }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-black text-slate-900">{{ formatCurrency(p.balance) }}</p>
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase bg-rose-50 text-rose-600 italic">Unpaid</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Receivables -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 tracking-tight">Daftar Piutang Terbesar</h3>
                <button @click="openReceivablesModal" class="text-xs font-bold text-indigo-600 hover:underline">Lihat Semua</button>
            </div>
            <div v-if="isLoading" class="p-12 text-center text-slate-400">Memuat data...</div>
            <div v-else-if="!data?.receivables?.list?.length" class="p-12 text-center text-slate-400">Tidak ada piutang aktif.</div>
            <div v-else class="divide-y divide-slate-50">
                <div v-for="(r, i) in data.receivables.list" :key="i" class="p-4 hover:bg-slate-50/50 transition-colors flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-9 h-9 bg-emerald-50 rounded-full flex items-center justify-center font-bold text-emerald-500">
                             <UserPlus :size="16" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">{{ r.name }}</p>
                            <p class="text-[10px] text-slate-400 font-medium tracking-tight">Terakhir belanja: {{ r.latest_date }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-black text-slate-900">{{ formatCurrency(r.balance) }}</p>
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full uppercase bg-emerald-50 text-emerald-600 italic">Arrears</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Payments History -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mt-8">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="font-bold text-slate-800 tracking-tight">Riwayat Pembayaran Terbaru</h3>
                <p class="text-[10px] text-slate-400 font-medium uppercase tracking-wider mt-0.5">Log uang masuk & keluar (Cicilan/Pelunasan)</p>
            </div>
            <Clock :size="18" class="text-slate-400" />
        </div>
        <div v-if="isLoading" class="p-12 text-center text-slate-400">Memuat riwayat...</div>
        <div v-else-if="!recentPayments.length" class="p-12 text-center text-slate-400">Belum ada catatan pembayaran.</div>
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-3">Tanggal</th>
                        <th class="px-6 py-3 hidden sm:table-cell">Invoice</th>
                        <th class="px-6 py-3">Subjek</th>
                        <th class="px-6 py-3 hidden md:table-cell">Metode</th>
                        <th class="px-6 py-3 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 text-xs text-slate-600">
                    <tr v-for="p in recentPayments" :key="p.id" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap text-[10px] sm:text-xs text-slate-500">{{ new Date(p.date).toLocaleDateString('id-ID') }}</td>
                        <td class="px-6 py-4 font-bold text-indigo-600 hidden sm:table-cell">{{ p.invoice }}</td>
                        <td class="px-6 py-4">
                            <span class="font-bold text-slate-700 block truncate max-w-[100px] sm:max-w-none">{{ p.entity }}</span>
                            <span :class="p.type === 'Receivable' ? 'text-emerald-500' : 'text-rose-500'" class="text-[9px] font-bold uppercase tracking-tighter">
                                {{ p.type === 'Receivable' ? 'Piutang' : 'Hutang' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 hidden md:table-cell">
                            <div class="flex items-center gap-1.5 font-medium">
                                <component :is="p.method === 'Bank' ? ArrowUpRight : ArrowDownLeft" :size="12" class="text-slate-400" />
                                {{ p.method === 'Bank' ? 'Transfer' : 'Tunai' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right font-black" :class="p.type === 'Receivable' ? 'text-emerald-600' : 'text-rose-600'">
                            <span class="text-[10px] sm:text-xs">
                                {{ p.type === 'Receivable' ? '+' : '-' }} {{ formatCurrency(p.amount) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modals -->
    <Teleport to="body">
        <!-- List Modal (Receivables or Payables) -->
        <div v-if="showReceivablesModal || showPayablesModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showReceivablesModal = false; showPayablesModal = false"></div>
            <div class="relative bg-white w-full max-w-4xl rounded-[2rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-slate-800">
                        {{ showReceivablesModal ? 'Semua Piutang Pelanggan' : 'Semua Hutang ke Supplier' }}
                    </h3>
                    <button @click="showReceivablesModal = false; showPayablesModal = false" class="p-2 hover:bg-slate-100 rounded-full text-slate-400">
                        <AlertCircle :size="20" />
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-4">
                    <div v-if="isFetchingTransactions" class="py-20 text-center text-slate-400">Memuat transaksi...</div>
                    <table v-else class="w-full text-left">
                        <thead class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Invoice</th>
                                <th class="px-4 py-3">{{ showReceivablesModal ? 'Pelanggan' : 'Supplier' }}</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Dibayar</th>
                                <th class="px-4 py-3 text-right">Sisa</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 text-xs">
                            <tr v-for="t in transactions" :key="t.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-4 text-slate-500">{{ new Date(t.created_at).toLocaleDateString('id-ID') }}</td>
                                <td class="px-4 py-4 font-bold text-indigo-600">{{ t.invoice_number }}</td>
                                <td class="px-4 py-4 font-bold text-slate-700">
                                    {{ showReceivablesModal ? (t.customer?.name || 'Walk-in') : (t.supplier?.name || 'Unknown') }}
                                </td>
                                <td class="px-4 py-4 text-right font-medium text-slate-500">{{ formatCurrency(t.total) }}</td>
                                <td class="px-4 py-4 text-right font-medium text-emerald-600">{{ formatCurrency(t.amount_paid) }}</td>
                                <td class="px-4 py-4 text-right font-black text-rose-600">{{ formatCurrency(t.total - t.amount_paid) }}</td>
                                <td class="px-4 py-4 text-center">
                                    <button 
                                        @click="openSettlementModal(t, showReceivablesModal ? 'receivable' : 'payable')"
                                        class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg font-bold text-[10px] hover:bg-indigo-700 transition-colors"
                                    >
                                        LUNASKAN
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Settlement Modal -->
        <div v-if="showSettlementModal" class="fixed inset-0 z-[110] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/80 backdrop-blur-md" @click="showSettlementModal = false"></div>
            <div class="relative bg-white w-full max-w-md rounded-[2.5rem] shadow-2xl overflow-hidden p-8">
                <h3 class="text-2xl font-black text-slate-800 mb-2">Pencatatan Pelunasan</h3>
                <p class="text-sm text-slate-500 mb-6">Mencatat pembayaran tambahan untuk invoice <b>{{ selectedTransaction?.invoice_number }}</b></p>
                
                <div class="space-y-6">
                    <div class="p-4 bg-slate-50 rounded-2xl space-y-2">
                        <div class="flex justify-between text-xs text-slate-500 font-bold uppercase tracking-widest">
                            <span>Sisa Tagihan</span>
                            <span class="text-rose-600">{{ formatCurrency(selectedTransaction?.total - selectedTransaction?.amount_paid) }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Jumlah Pembayaran</label>
                        <input 
                            v-model="settlementAmount"
                            type="number"
                            class="w-full bg-slate-50 border-2 border-transparent rounded-2xl px-6 py-4 text-xl font-bold text-slate-800 focus:outline-none focus:bg-white focus:border-indigo-500 transition-all"
                            placeholder="0"
                        />
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Metode Pembayaran</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button 
                                v-for="method in ['Cash', 'Bank']" 
                                :key="method"
                                @click="settlementMethod = method as 'Cash' | 'Bank'"
                                class="py-3 px-4 rounded-xl border-2 text-xs font-bold transition-all flex flex-col items-center justify-center gap-2"
                                :class="settlementMethod === method 
                                    ? 'bg-indigo-600 border-indigo-600 text-white shadow-lg shadow-indigo-200' 
                                    : 'bg-slate-50 border-transparent text-slate-500 hover:bg-slate-100'"
                            >
                                <ArrowUpRight v-if="method === 'Bank'" class="w-4 h-4" />
                                <ArrowDownLeft v-else class="w-4 h-4" />
                                {{ method === 'Cash' ? 'TUNAI (KAS)' : 'BANK / TRANSFER' }}
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <button 
                            @click="showSettlementModal = false"
                            class="flex-1 py-4 border-2 border-slate-100 rounded-2xl font-bold text-slate-400 hover:bg-slate-50 transition-all"
                        >
                            BATAL
                        </button>
                        <button 
                            @click="submitSettlement"
                            :disabled="isProcessingSettlement || settlementAmount <= 0"
                            class="flex-[1.5] py-4 bg-indigo-600 text-white rounded-2xl font-bold hover:bg-indigo-700 transition-all shadow-xl shadow-indigo-200 disabled:opacity-50"
                        >
                            {{ isProcessingSettlement ? 'MEMPROSES...' : 'KONFIRMASI' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
  </div>
</template>
