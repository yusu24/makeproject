<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '@/core/api/api';
import { 
  TrendingUp, 
  TrendingDown,
  Info
} from 'lucide-vue-next';

const props = defineProps<{ range: string }>();
const isLoading = ref(true);
const data = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        data.value = await api.get(`/retail/reports/profit-loss?range=${props.range}`);
    } catch (error) {
        console.error('Failed to fetch profit-loss data:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);
watch(() => props.range, fetchData);

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const getMarginColor = (margin: number) => {
    if (margin > 30) return 'text-emerald-600';
    if (margin > 10) return 'text-indigo-600';
    return 'text-rose-600';
};
</script>

<template>
  <div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Statement -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-h-[500px]">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                   <h3 class="text-lg font-bold text-slate-800">Laporan Laba Rugi</h3>
                   <p class="text-xs text-slate-500 mt-1 uppercase tracking-widest font-bold">Income Statement</p>
                </div>
                <div v-if="data" :class="['px-4 py-2 rounded-xl border font-bold text-sm bg-slate-50', getMarginColor(data.margin_percentage)]">
                    Net Margin: {{ data.margin_percentage.toFixed(1) }}%
                </div>
            </div>

            <!-- Statement Content -->
            <div class="p-6 space-y-8">
                <!-- Pendapatan Section -->
                <section>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <h4 class="font-bold text-slate-900 flex items-center gap-2">
                             <div class="w-1.5 h-6 bg-indigo-500 rounded-full"></div>
                             PENDAPATAN
                        </h4>
                        <span class="text-xs text-slate-400 font-bold uppercase">Total</span>
                    </div>
                    <div class="mt-4 flex justify-between items-center px-4">
                        <span class="text-slate-600 text-sm">Total Penjualan</span>
                        <span class="font-bold text-slate-800">{{ formatCurrency(data?.revenue || 0) }}</span>
                    </div>
                    <div class="mt-2 flex justify-between items-center px-4 py-2 bg-slate-50 rounded-xl group hover:bg-indigo-50 transition-colors">
                        <span class="font-bold text-slate-800 text-sm">TOTAL PENDAPATAN</span>
                        <span class="font-black text-slate-900">{{ formatCurrency(data?.revenue || 0) }}</span>
                    </div>
                </section>

                <!-- HPP Section -->
                <section>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <h4 class="font-bold text-slate-900 flex items-center gap-2">
                             <div class="w-1.5 h-6 bg-rose-500 rounded-full"></div>
                             HARGA POKOK PENJUALAN (HPP)
                        </h4>
                    </div>
                    <div class="mt-4 flex justify-between items-center px-4">
                        <span class="text-slate-600 text-sm">Total HPP Barang Terjual</span>
                        <span class="font-bold text-rose-600">({{ formatCurrency(data?.cogs || 0) }})</span>
                    </div>
                    <div class="mt-4 flex justify-between items-center px-4 py-2 bg-amber-50 rounded-xl">
                        <span class="font-bold text-amber-800 text-sm">LABA KOTOR</span>
                        <span class="font-black text-amber-900">{{ formatCurrency(data?.gross_profit || 0) }}</span>
                    </div>
                </section>

                <!-- Biaya Section -->
                <section>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <h4 class="font-bold text-slate-900 flex items-center gap-2">
                             <div class="w-1.5 h-6 bg-slate-400 rounded-full"></div>
                             BIAYA OPERASIONAL
                        </h4>
                    </div>
                    <div class="mt-3 space-y-1">
                        <div v-for="expense in data?.expenses" :key="expense.category" class="flex justify-between items-center px-4 py-1.5 text-sm hover:bg-slate-50 rounded-lg">
                            <span class="text-slate-600">{{ expense.category }}</span>
                            <span class="font-medium text-slate-800 text-xs">{{ formatCurrency(expense.total) }}</span>
                        </div>
                        <div v-if="!data?.expenses?.length" class="px-4 py-2 text-slate-400 italic text-xs">
                            Tidak ada biaya tercatat di periode ini.
                        </div>
                    </div>
                    <div class="mt-4 flex justify-between items-center px-4 py-2 bg-slate-50 border border-slate-100 rounded-xl">
                        <span class="font-bold text-slate-800 text-sm">TOTAL BIAYA</span>
                        <span class="font-bold text-slate-900 text-sm">({{ formatCurrency(data?.total_expenses || 0) }})</span>
                    </div>
                </section>

                <!-- Final Net Profit -->
                <section class="pt-4 border-t-2 border-slate-200 border-dashed">
                    <div :class="['p-6 rounded-2xl flex flex-col md:flex-row items-center justify-between gap-4 transition-all', (data?.net_profit >= 0) ? 'bg-indigo-600 text-white shadow-xl shadow-indigo-200' : 'bg-rose-600 text-white shadow-xl shadow-rose-200']">
                        <div>
                            <h3 class="text-sm font-bold opacity-80 uppercase tracking-widest mb-1">LABA / RUGI BERSIH</h3>
                            <p class="text-3xl font-black">{{ formatCurrency(data?.net_profit || 0) }}</p>
                        </div>
                        <div class="flex items-center gap-3 bg-white/10 px-6 py-3 rounded-2xl backdrop-blur-md">
                            <span class="text-xs font-bold leading-tight">Insight Bisnis:</span>
                            <div class="flex items-center gap-2">
                                <TrendingUp v-if="data?.net_profit > 0" :size="20" />
                                <TrendingDown v-else :size="20" />
                                <span class="text-lg font-black">{{ (data?.net_profit >= 0) ? 'Sehat' : 'Defisit' }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Right Side: Tips & Info -->
        <div class="space-y-6">
            <div class="bg-indigo-50 p-6 rounded-2xl border border-indigo-100">
                <h4 class="font-bold text-indigo-900 mb-3 flex items-center gap-2">
                     <Info :size="18" /> Tips Profitabilitas
                </h4>
                <p class="text-sm text-indigo-700 leading-relaxed">
                    HPP Anda mencakup harga beli produk dari supplier. Jika margin terlalu tipis, pertimbangkan untuk menaikkan harga jual atau mencari supplier lebih murah.
                </p>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h4 class="font-bold text-slate-800 mb-4 tracking-tight">Edukasi Keuangan</h4>
                <div class="space-y-4">
                    <div class="flex gap-3">
                        <div class="w-2 h-2 mt-1.5 bg-indigo-500 rounded-full shrink-0"></div>
                        <div class="text-xs text-slate-600">
                           <p class="font-bold text-slate-800 mb-1">Laba Kotor</p>
                           Selisih antara hasil penjualan dengan biaya pembuatan atau pembelian barang.
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <div class="w-2 h-2 mt-1.5 bg-indigo-500 rounded-full shrink-0"></div>
                        <div class="text-xs text-slate-600">
                           <p class="font-bold text-slate-800 mb-1">HPP (COGS)</p>
                           Total biaya langsung yang digunakan untuk memproduksi barang yang terjual.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
</template>
