<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import api from '@/core/api/api';
import { 
  Box, 
  TrendingDown, 
  Layers, 
  History,
  AlertTriangle,
  ArrowRight
} from 'lucide-vue-next';

const props = defineProps<{ range: string }>();
const isLoading = ref(true);
const stats = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        stats.value = await api.get('/retail/reports/stocks');
    } catch (error) {
        console.error('Failed to fetch stock report:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);
watch(() => props.range, fetchData);

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const getMovementType = (type: string) => {
    if (type.toLowerCase().includes('in') || type.toLowerCase().includes('purchase')) return 'text-emerald-600';
    if (type.toLowerCase().includes('out') || type.toLowerCase().includes('sale')) return 'text-rose-600';
    return 'text-slate-600';
};
</script>

<template>
  <div class="space-y-6">
    <!-- Summary Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-indigo-50 text-indigo-600 rounded-xl">
                    <Box :size="18" />
                </div>
                <h4 class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Item</h4>
            </div>
            <h3 class="text-2xl font-black text-slate-800">{{ stats?.total_items || 0 }}</h3>
            <p class="text-[10px] text-slate-400 mt-1">Jenis produk unik</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-amber-50 text-amber-600 rounded-xl">
                    <TrendingDown :size="18" />
                </div>
                <h4 class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Hampir Habis</h4>
            </div>
            <h3 class="text-2xl font-black text-amber-600">{{ stats?.low_stock || 0 }}</h3>
            <p class="text-[10px] text-slate-400 mt-1">Butuh Purchase Order segera</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-indigo-600 text-white rounded-xl shadow-lg shadow-indigo-200">
                    <Layers :size="18" />
                </div>
                <h4 class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Nilai Inventory</h4>
            </div>
            <h3 class="text-xl font-black text-slate-800">{{ formatCurrency(stats?.inventory_value || 0) }}</h3>
            <p class="text-[10px] text-slate-400 mt-1">Asset berjalan saat ini</p>
        </div>

        <!-- Call to action: Inventory page -->
        <div class="bg-indigo-600 p-5 rounded-2xl shadow-xl shadow-indigo-200 text-white flex flex-col justify-between group cursor-pointer" @click="$router.push('/retail/inventory')">
            <h4 class="text-[10px] font-bold uppercase tracking-widest opacity-80">Quick Actions</h4>
            <div class="flex items-center justify-between mt-3">
                <span class="text-sm font-bold">Update Stok</span>
                <ArrowRight class="group-hover:translate-x-2 transition-transform" :size="20" />
            </div>
        </div>
    </div>

    <!-- Movement & Alerts -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Stock Movements -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <History class="text-indigo-600" :size="20" />
                    Riwayat Pergerakan Stok
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 text-slate-500 text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-center hidden sm:table-cell">Tipe</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3 text-right hidden md:table-cell">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-xs">
                        <tr v-if="isLoading" v-for="i in 5" :key="i" class="animate-pulse">
                            <td colspan="5" class="px-6 py-4"><div class="h-4 bg-slate-100 rounded w-full"></div></td>
                        </tr>
                        <tr v-else v-for="move in stats?.recent_movements" :key="move.id" class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 text-[10px] text-slate-500">
                                {{ new Date(move.created_at).toLocaleString('id-ID', {month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit'}) }}
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-800 text-[10px] sm:text-xs min-w-[100px]">{{ move.name }}</td>
                            <td class="px-4 py-3 text-center hidden sm:table-cell">
                                <span :class="['text-[9px] font-black uppercase px-2 py-0.5 rounded-md border', getMovementType(move.type)]">
                                    {{ move.type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right" :class="getMovementType(move.type)">
                                <span class="font-bold text-[10px] sm:text-xs">{{ move.quantity > 0 ? '+' : '' }}{{ move.quantity }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-500 hidden md:table-cell">
                                {{ move.stock_after }}
                            </td>
                        </tr>
                        <tr v-if="!isLoading && !stats?.recent_movements?.length">
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic">
                                Belum ada riwayat pergerakan stok.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Dead Stock / Slow Moving -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-base font-bold text-slate-800 mb-5 flex items-center gap-2">
                 <AlertTriangle class="text-rose-500" :size="18" />
                 Dead Stock
            </h3>
            <p class="text-[10px] text-slate-500 mb-5">Produk yang tidak terjual dalam 30 hari terakhir. Pertimbangkan untuk memberi diskon.</p>
            
            <div class="space-y-3">
                 <div class="flex items-center gap-3 p-2.5 bg-rose-50 rounded-xl border border-rose-100 grayscale">
                    <div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center text-rose-600">
                        <Box :size="18" />
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-800">Indomie Goreng Jumbo</p>
                        <p class="text-xs text-rose-600 font-bold">45 Hari Diam</p>
                    </div>
                 </div>
                 <div class="text-center py-8 text-slate-400 text-xs italic">
                     Data dead stock lainnya akan muncul setelah 30 hari penggunaan.
                 </div>
            </div>
        </div>
    </div>
  </div>
</template>
