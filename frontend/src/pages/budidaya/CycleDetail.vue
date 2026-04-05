<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { 
  RefreshCw, 
  ArrowLeft, 
  MapPin, 
  TrendingUp,
  Loader2,
  AlertCircle,
  AlertTriangle
} from 'lucide-vue-next';
import { Chart as ChartJS, Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement, Filler } from 'chart.js';
import { Line } from 'vue-chartjs';
import api from '../../core/api/api';

ChartJS.register(Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement, Filler);

const route = useRoute();
const router = useRouter();
const cycleId = route.params.id;
const isLoading = ref(true);
const cycleData = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        const res: any = await api.get(`/budidaya/cycles/${cycleId}`);
        cycleData.value = res.data;
    } catch (error) {
        console.error('Fetch cycle detail error:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);

const weightChartData = computed(() => {
    if (!cycleData.value?.cycle?.monitorings) return { labels: [], datasets: [] };
    
    const sortedLogs = [...cycleData.value.cycle.monitorings].sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime());
    
    return {
        labels: sortedLogs.map(l => new Date(l.date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' })),
        datasets: [
            {
                label: 'Rata-rata berat (gr)',
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.08)',
                fill: true,
                data: sortedLogs.map(l => l.average_weight_sampling ? parseFloat(Number(l.average_weight_sampling).toFixed(2)) : 0),
                tension: 0.4,
                pointBackgroundColor: '#10b981',
                pointRadius: 4,
                pointHoverRadius: 6,
            }
        ]
    };
});

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { 
        legend: { display: false },
        tooltip: {
            padding: 10,
            backgroundColor: '#1e293b',
            titleFont: { size: 12, weight: 'bold' as const },
            bodyFont: { size: 12 },
            callbacks: {
                label: (ctx: any) => ` ${ctx.parsed.y} gr`
            }
        }
    },
    scales: {
        y: { 
            beginAtZero: true, 
            grid: { color: '#f1f5f9' }, 
            ticks: { 
                font: { size: 11 },
                color: '#94a3b8',
                callback: (val: any) => val + ' gr'
            } 
        },
        x: { 
            grid: { display: false }, 
            ticks: { font: { size: 11 }, color: '#94a3b8' } 
        }
    }
};

const getDaysElapsed = (startDate: string) => {
    const start = new Date(startDate);
    const today = new Date();
    const diff = today.getTime() - start.getTime();
    return Math.floor(diff / (1000 * 60 * 60 * 24));
};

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

const getStatusLabel = (status: string) => {
    const map: Record<string, string> = {
        'active': 'Aktif',
        'completed': 'Selesai',
        'pending': 'Menunggu',
    };
    return map[status?.toLowerCase()] || status;
};

const goBack = () => router.push('/budidaya/cycles');

const handleFinishCycle = async () => {
    if (!confirm('Apakah Anda yakin ingin menyelesaikan siklus ini? Status akan diubah menjadi Selesai.')) return;
    try {
        await api.put(`/budidaya/cycles/${cycleId}`, { status: 'completed' });
        fetchData();
        alert('Siklus berhasil diselesaikan!');
    } catch (error) {
        console.error('Finish cycle error:', error);
        alert('Gagal menyelesaikan siklus');
    }
};

const mortalityRate = computed(() => cycleData.value?.cycle?.mortality_rate || 0);
const isMortalityHigh = computed(() => mortalityRate.value > 5);

</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Back Header -->
    <div class="flex items-center justify-between">
      <button @click="goBack" class="flex items-center gap-2 text-slate-400 hover:text-emerald-600 text-sm font-medium transition-all group">
        <div class="p-1.5 bg-white border border-slate-100 rounded-lg group-hover:bg-emerald-50 group-hover:border-emerald-100 transition-all">
            <ArrowLeft :size="14" />
        </div>
        Kembali ke daftar
      </button>
      <div v-if="cycleData?.cycle" class="flex gap-2">
         <span :class="['px-2.5 py-1 rounded-md text-xs font-medium border', cycleData.cycle.status?.toLowerCase() === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200']">
            {{ getStatusLabel(cycleData.cycle.status) }}
         </span>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="py-16 flex flex-col items-center justify-center">
        <Loader2 class="text-emerald-500 animate-spin mb-3" :size="40" />
        <p class="font-medium text-slate-400 text-sm">Memuat data siklus...</p>
    </div>

    <!-- Not Found -->
    <div v-else-if="!cycleData?.cycle" class="py-16 text-center flex flex-col items-center">
        <AlertCircle :size="40" class="text-rose-400 mb-4" />
        <h3 class="text-lg font-semibold text-slate-700">Siklus tidak ditemukan</h3>
        <p class="text-slate-400 mt-1.5 text-sm">Data yang Anda cari tidak tersedia atau sudah dihapus.</p>
    </div>

    <div v-else class="space-y-6 pb-12">
        <!-- Alert mortalitas tinggi -->
        <div v-if="isMortalityHigh" class="p-4 bg-rose-50 border border-rose-200 rounded-xl flex items-center gap-3">
            <AlertTriangle class="text-rose-500 shrink-0" :size="18" />
            <div>
                <p class="text-sm font-semibold text-rose-700">Peringatan: Mortalitas tinggi</p>
                <p class="text-xs text-rose-600 mt-0.5">
                  Siklus ini memiliki tingkat mortalitas <b>{{ mortalityRate }}%</b> — melebihi ambang batas 5%. Segera periksa kondisi kolam.
                </p>
            </div>
        </div>

        <!-- Main Info Card -->
        <div class="bg-white p-7 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-emerald-600 text-white rounded-xl flex items-center justify-center shadow-sm">
                        <RefreshCw :size="26" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-slate-800 tracking-tight">{{ cycleData.cycle.name }}</h1>
                        <p class="text-slate-400 text-sm mt-1 flex items-center gap-1.5">
                            <MapPin :size="12" /> {{ cycleData.cycle.location?.name }} • {{ cycleData.cycle.type?.name }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                    <div>
                        <p class="text-xs font-medium text-slate-400 mb-1">Hari berjalan</p>
                        <p class="text-xl font-semibold text-slate-800">{{ getDaysElapsed(cycleData.cycle.start_date) }} <span class="text-sm font-normal text-slate-400">hari</span></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-400 mb-1">Total pakan</p>
                        <p class="text-xl font-semibold text-slate-800">{{ cycleData.cycle.total_feed || 0 }} <span class="text-sm font-normal text-slate-400">kg</span></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-400 mb-1">Tingkat hidup</p>
                        <p :class="['text-xl font-semibold', isMortalityHigh ? 'text-rose-600' : 'text-emerald-600']">
                          {{ (100 - mortalityRate).toFixed(1) }}%
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-400 mb-1">Estimasi FCR</p>
                        <p class="text-xl font-semibold text-indigo-600">{{ cycleData.cycle.fcr || '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
             <!-- Left: Charts & History -->
             <div class="lg:col-span-2 space-y-6">
                 <!-- Growth Chart -->
                 <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-base font-semibold text-slate-800 flex items-center gap-2">
                                <TrendingUp class="text-emerald-500" :size="18" />
                                Kurva pertumbuhan
                            </h2>
                            <p class="text-xs text-slate-400 mt-0.5">Rata-rata berat sampling (gr)</p>
                        </div>
                    </div>
                    <div class="h-64">
                        <Line :data="weightChartData" :options="chartOptions" />
                    </div>
                 </div>

                 <!-- Recent Monitoring Table -->
                 <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-800">Log monitoring terakhir</h2>
                        <button @click="router.push('/budidaya/monitoring')" class="text-xs font-medium text-emerald-600 hover:text-emerald-700 transition-colors">
                          Input harian
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-5 py-3 text-sm font-medium text-slate-500">Tanggal</th>
                                    <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Pakan <span class="text-slate-400 font-normal">(kg)</span></th>
                                    <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Mati <span class="text-slate-400 font-normal">(ekor)</span></th>
                                    <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Rata-rata berat <span class="text-slate-400 font-normal">(gr)</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="log in cycleData.cycle.monitorings?.slice(-5).reverse()" :key="log.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3 text-sm text-slate-600">{{ formatDate(log.date) }}</td>
                                    <td class="px-5 py-3 text-sm font-medium text-slate-700 text-right tabular-nums">{{ Number(log.feed_quantity).toFixed(1) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <span v-if="log.mortality_count > 0" :class="['text-xs font-medium', log.mortality_count > 5 ? 'text-rose-600' : 'text-amber-600']">
                                          {{ log.mortality_count }}
                                        </span>
                                        <span v-else class="text-slate-300 text-sm">—</span>
                                    </td>
                                    <td class="px-5 py-3 text-sm font-medium text-slate-700 text-right tabular-nums">
                                      {{ log.average_weight_sampling ? Number(log.average_weight_sampling).toFixed(2) : '—' }}
                                    </td>
                                </tr>
                                <tr v-if="!cycleData.cycle.monitorings?.length">
                                    <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-300">Belum ada data monitoring</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                 </div>
             </div>

             <!-- Right: Financial & Actions -->
             <div class="space-y-6">
                 <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-xl text-white">
                    <h2 class="text-base font-semibold mb-5">Ringkasan biaya</h2>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-white/10">
                            <span class="text-sm text-slate-400">Biaya pakan</span>
                            <span class="text-sm font-semibold text-white">
                              {{ formatCurrency(cycleData.cycle.costs?.filter((c: any) => c.category === 'Feeding').reduce((s: number, c: any) => s + Number(c.amount), 0)) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pb-3 border-b border-white/10">
                            <span class="text-sm text-slate-400">Biaya bibit & lain</span>
                            <span class="text-sm font-semibold text-white">
                              {{ formatCurrency(cycleData.cycle.costs?.filter((c: any) => c.category !== 'Feeding').reduce((s: number, c: any) => s + Number(c.amount), 0)) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center pt-1">
                            <span class="text-sm font-semibold text-white">Total terpakai</span>
                            <span class="text-xl font-semibold text-emerald-400">
                              {{ formatCurrency(cycleData.cycle.costs?.reduce((s: number, c: any) => s + Number(c.amount), 0)) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-8 space-y-3">
                        <button @click="router.push('/budidaya/financials')" class="w-full h-9 bg-white text-slate-800 rounded-lg text-sm font-medium hover:bg-emerald-500 hover:text-white transition-all">
                            Input biaya / panen
                        </button>
                        <button 
                          v-if="cycleData.cycle.status?.toLowerCase() === 'active'" 
                          @click="handleFinishCycle" 
                          class="w-full h-9 bg-emerald-600/20 border border-emerald-600/30 text-emerald-400 rounded-lg text-sm font-medium hover:bg-emerald-600 hover:text-white transition-all"
                        >
                           Selesaikan siklus
                        </button>
                    </div>
                 </div>

                 <!-- Water Conditions Card -->
                 <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                     <h2 class="text-base font-semibold text-slate-800 mb-4">Kualitas air terakhir</h2>
                     <div v-if="cycleData.cycle.water_qualities?.length > 0" class="space-y-3">
                         <div class="grid grid-cols-2 gap-3">
                             <div class="p-3 bg-blue-50 rounded-xl border border-blue-100 text-center">
                                 <p class="text-xs font-medium text-blue-500 mb-1">pH</p>
                                 <p class="text-lg font-semibold text-blue-700">
                                   {{ Number(cycleData.cycle.water_qualities[cycleData.cycle.water_qualities.length-1].ph).toFixed(2) }}
                                 </p>
                             </div>
                             <div class="p-3 bg-amber-50 rounded-xl border border-amber-100 text-center">
                                 <p class="text-xs font-medium text-amber-500 mb-1">Suhu</p>
                                 <p class="text-lg font-semibold text-amber-700">
                                   {{ Number(cycleData.cycle.water_qualities[cycleData.cycle.water_qualities.length-1].temperature).toFixed(1) }}°C
                                 </p>
                             </div>
                         </div>
                         <p class="text-xs text-slate-400 text-center">
                           Diperbarui: {{ formatDate(cycleData.cycle.water_qualities[cycleData.cycle.water_qualities.length-1].date) }}
                         </p>
                     </div>
                     <div v-else class="text-center py-5">
                        <p class="text-sm text-slate-300">Belum ada data kualitas air</p>
                     </div>
                 </div>
             </div>
        </div>
    </div>
  </div>
</template>

<style scoped>
canvas {
    width: 100% !important;
    height: 100% !important;
}
</style>
