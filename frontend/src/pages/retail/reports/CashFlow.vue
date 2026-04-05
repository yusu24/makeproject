<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '@/core/api/api';
import { 
  ArrowDownLeft, 
  ArrowUpRight, 
  Wallet,
  Coins,
  CreditCard,
  ShoppingBag
} from 'lucide-vue-next';

const props = defineProps<{ range: string }>();
const isLoading = ref(true);
const data = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        data.value = await api.get(`/retail/reports/cash-flow?range=${props.range}`);
    } catch (error) {
        console.error('Failed to fetch cash flow data:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);
watch(() => props.range, fetchData);

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Cash Flow Summary -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="bg-emerald-600 p-5 rounded-2xl shadow-xl shadow-emerald-200 text-white relative overflow-hidden group">
            <div class="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-110 transition-transform">
                <ArrowDownLeft :size="100" />
            </div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-50 mb-1">Kas Masuk (Inflow)</p>
            <h3 class="text-2xl font-black mb-3 text-white">{{ formatCurrency(data?.cash_in || 0) }}</h3>
            <div class="flex items-center gap-2 bg-white px-2 py-0.5 rounded-lg w-fit shadow-md">
                <span class="text-[10px] font-black uppercase" style="color: #059669;">Pemasukan</span>
            </div>
        </div>

        <div 
            class="bg-red-600 p-5 rounded-2xl shadow-xl shadow-red-200 text-white relative overflow-hidden group"
            style="background-color: #dc2626;"
        >
            <div class="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-110 transition-transform text-white">
                <ArrowUpRight :size="100" />
            </div>
            <p class="text-[10px] font-black uppercase tracking-widest text-white/90 mb-1">Kas Keluar (Outflow)</p>
            <h3 class="text-2xl font-black mb-3 text-white drop-shadow-sm">{{ formatCurrency(data?.cash_out || 0) }}</h3>
            <div class="flex items-center gap-2 bg-white px-2 py-0.5 rounded-lg w-fit shadow-md">
                <span class="text-[10px] font-black uppercase" style="color: #dc2626;">Pengeluaran</span>
            </div>
        </div>

        <div class="bg-slate-900 p-5 rounded-2xl shadow-xl shadow-slate-200 text-white relative overflow-hidden flex flex-col justify-center">
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-1">Net Cash Flow</p>
            <h3 class="text-2xl font-black" :class="data?.net_cash_flow >= 0 ? 'text-emerald-400' : 'text-rose-400'">
                {{ formatCurrency(data?.net_cash_flow || 0) }}
            </h3>
            <p class="text-[10px] text-slate-400 mt-2">Pergerakan kas bersih periode ini.</p>
        </div>
    </div>

    <!-- Details -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kas Masuk Details -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h4 class="text-sm font-bold text-slate-800 mb-5 flex items-center gap-2">
                <Wallet class="text-emerald-600" :size="18" />
                Rincian Kas Masuk
            </h4>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3.5 bg-slate-50 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white rounded-lg border border-slate-100 flex items-center justify-center text-emerald-600 shadow-sm">
                            <Coins :size="20" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Penjualan Tunai (POS)</p>
                            <p class="text-xs text-slate-500">Omzet langsung masuk ke kas.</p>
                        </div>
                    </div>
                    <span class="font-bold text-emerald-600">{{ formatCurrency(data?.cash_in || 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-4 border border-slate-100 rounded-xl opacity-50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-slate-50 rounded-lg flex items-center justify-center text-slate-400">
                             <CreditCard :size="20" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-400">Penerimaan Piutang</p>
                            <p class="text-xs text-slate-400">Belum ada data penagihan.</p>
                        </div>
                    </div>
                    <span class="font-bold text-slate-400">Rp 0</span>
                </div>
            </div>
        </div>

        <!-- Kas Keluar Details -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h4 class="text-sm font-bold text-slate-800 mb-5 flex items-center gap-2">
                <ArrowUpRight class="text-rose-600" :size="18" />
                Rincian Kas Keluar
            </h4>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3.5 bg-slate-50 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 bg-white rounded-lg border border-slate-100 flex items-center justify-center text-rose-600 shadow-sm">
                             <ShoppingBag :size="18" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Pembelian Stok</p>
                            <p class="text-[10px] text-slate-500">Pembayaran tunai ke supplier.</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-rose-600">{{ formatCurrency(data?.breakdown_out?.purchases || 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-3.5 bg-slate-50 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 bg-white rounded-lg border border-slate-100 flex items-center justify-center text-amber-600 shadow-sm">
                             <Wallet :size="18" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Biaya Operasional</p>
                            <p class="text-[10px] text-slate-500">Gaji, Listrik, Sewa, dsb.</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-rose-600">{{ formatCurrency(data?.breakdown_out?.expenses || 0) }}</span>
                </div>
            </div>
        </div>
    </div>
  </div>
</template>
