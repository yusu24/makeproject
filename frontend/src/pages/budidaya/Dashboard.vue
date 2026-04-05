<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { 
  Plus,
  TrendingUp,
  Activity,
  AlertTriangle,
  Lightbulb,
  Fish,
  Waves,
  CalendarDays,
  ChevronRight,
  RefreshCw,
  Database
} from 'lucide-vue-next';
import { useRouter } from 'vue-router';
import api from '../../core/api/api';

// Chart.js Setup
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  PointElement,
  CategoryScale,
  LinearScale,
  Filler
} from 'chart.js';
import { Line } from 'vue-chartjs';

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  LineElement,
  PointElement,
  CategoryScale,
  LinearScale,
  Filler
);

const router = useRouter();
const isLoading = ref(true);

// State Data
const stats = ref<any>({
    activeCycles: 0,
    totalPopulation: 0,
    todayMortality: 0,
    feedUsed: 0,
});
const activeCyclesList = ref<any[]>([]);
const highMortalityCycles = ref<any[]>([]);

const fetchData = async () => {
    isLoading.value = true;
    try {
        const [cyclesRes]: any = await Promise.all([
            api.get('/budidaya/cycles'),
        ]);
        
        const cycles = cyclesRes.data.data || cyclesRes.data;
        const active = cycles.filter((c: any) => c.status?.toLowerCase() === 'active');
        
        activeCyclesList.value = active;
        stats.value.activeCycles = active.length;
        stats.value.totalPopulation = active.reduce((sum: number, c: any) => sum + (c.initial_quantity || 0), 0);
        
        // Deteksi mortalitas tinggi (> 5%) (Mockup logic)
        highMortalityCycles.value = active.filter((c: any) => (c.mortality_rate || 0) > 5);
        stats.value.todayMortality = active.length > 0
            ? (active.reduce((sum: number, c: any) => sum + (c.mortality_rate || 0), 0) / active.length).toFixed(1)
            : 0;
            
        // Mock feed used
        stats.value.feedUsed = activeCyclesList.value.length * 15.5; 

    } catch (error) {
        console.error('Fetch dashboard error:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);

// Chart Data (Mockup for SaaS Empty state / populated)
const chartData = computed(() => {
    const hasData = activeCyclesList.value.length > 0;
    return {
        labels: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
        datasets: [
            {
                label: 'Tingkat Kematian (Ekor)',
                backgroundColor: hasData ? 'rgba(244, 63, 94, 0.1)' : 'rgba(226, 232, 240, 0.5)',
                borderColor: hasData ? '#f43f5e' : '#cbd5e1',
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                data: hasData ? [2, 5, 3, 8, 4, 2, 1] : [0, 0, 0, 0, 0, 0, 0],
                pointRadius: hasData ? 3 : 0,
            },
        ],
    };
});

const chartOptions: any = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            mode: 'index',
            intersect: false,
        },
    },
    scales: {
        y: { 
            display: true, 
            beginAtZero: true,
            grid: { color: '#f1f5f9' },
            border: { display: false }
        },
        x: { 
            grid: { display: false },
            border: { display: false }
        }
    },
    interaction: { mode: 'nearest', axis: 'x', intersect: false },
};

// UI Helpers
const getProgress = (startDate: string, targetDate: string) => {
    if (!startDate || !targetDate) return 0;
    const start = new Date(startDate).getTime();
    const target = new Date(targetDate).getTime();
    const today = new Date().getTime();
    
    if (today >= target) return 100;
    if (today <= start) return 0;
    
    return Math.round(((today - start) / (target - start)) * 100);
};

const goToCycles = () => router.push('/budidaya/cycles');
const goToMonitoring = () => router.push('/budidaya/monitoring');

</script>

<template>
  <div class="space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-500 pb-10">
    
    <!-- 1. Top Header & Quick Actions -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 bg-white p-6 rounded-2xl shadow-[0_2px_12px_rgba(0,0,0,0.03)] border border-zinc-100">
      <div class="flex items-center gap-3">
          <div class="px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-full border border-emerald-100 flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
              Sistem Terkoneksi (Live)
          </div>
      </div>
      <div class="flex items-center gap-3">
        <button @click="goToCycles" class="h-10 px-4 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 rounded-lg text-sm font-medium transition-all flex items-center gap-2">
            Lihat Semua Siklus
        </button>
        <button @click="goToMonitoring" class="h-10 px-5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-all shadow-sm flex items-center gap-2">
            <Plus :size="18" />
            Input Data Harian
        </button>
      </div>
    </div>

    <!-- 2. AI Insight / Highlight Banner (SaaS Style) -->
    <div v-if="!isLoading" :class="[
        'p-5 rounded-2xl border flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm transition-colors',
        activeCyclesList.length === 0 ? 'bg-zinc-50 border-zinc-200' : 
        highMortalityCycles.length > 0 ? 'bg-rose-50 border-rose-200' : 'bg-gradient-to-r from-emerald-50 to-teal-50 border-emerald-100'
    ]">
        <div class="flex gap-4">
            <div :class="[
                'w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm border',
                activeCyclesList.length === 0 ? 'bg-white text-zinc-400 border-zinc-200' : 
                highMortalityCycles.length > 0 ? 'bg-white text-rose-500 border-rose-100' : 'bg-white text-emerald-500 border-emerald-100'
            ]">
                <Lightbulb v-if="activeCyclesList.length === 0 || highMortalityCycles.length === 0" :size="24" :class="activeCyclesList.length > 0 ? 'fill-emerald-100' : ''" />
                <AlertTriangle v-else :size="24" class="fill-rose-100" />
            </div>
            <div>
                <h3 :class="[
                    'text-base font-bold',
                    activeCyclesList.length === 0 ? 'text-zinc-700' : 
                    highMortalityCycles.length > 0 ? 'text-rose-800' : 'text-emerald-900'
                ]">
                    {{ activeCyclesList.length === 0 ? 'Sistem Siap Digunakan ✨' : 
                       highMortalityCycles.length > 0 ? 'Perhatian: Ada Lonjakan Kematian Terdeteksi' : 
                       'Kondisi Kolam Sangat Baik 🚀' }}
                </h3>
                <p :class="[
                    'text-sm mt-0.5 leading-relaxed',
                    activeCyclesList.length === 0 ? 'text-zinc-500' : 
                    highMortalityCycles.length > 0 ? 'text-rose-700' : 'text-emerald-700'
                ]">
                    {{ activeCyclesList.length === 0 ? 'Mari mulai perjalanan budidaya Anda dengan menambahkan siklus tebar benih pertama. Sistem akan secara otomatis menganalisa pertumbuhan dan konversi pakan harian Anda.' : 
                       highMortalityCycles.length > 0 ? `Siklus ${highMortalityCycles.map(c => c.name).join(', ')} mengalami tingkat kematian > 5% hari ini. Segera periksa kualitas air atau konsultasikan takaran pakan.` : 
                       'Semua siklus berjalan normal. Rasio pakan stabil dan prediksi masa panen masih sesuai jadwal. Teruskan pertahankan kualitas air ini!' }}
                </p>
                
                <button v-if="activeCyclesList.length === 0" @click="goToCycles" class="mt-3 text-sm font-semibold text-zinc-900 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-900 transition-all">
                    Mulai Tebar Benih Sekarang &rarr;
                </button>
            </div>
        </div>
    </div>
    
    <!-- Loading Skeletons for KPIs -->
    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        <div v-for="i in 4" :key="i" class="h-32 bg-white rounded-2xl border border-zinc-100 animate-pulse"></div>
    </div>

    <!-- 3. Bento Grid KPIs (No harsh borders, airy) -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        
        <!-- KPI 1: Active Cycles -->
        <div class="bg-white p-6 rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] relative overflow-hidden group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-sm font-medium text-zinc-500">Siklus Berjalan</span>
                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-lg group-hover:scale-110 transition-transform">
                    <RefreshCw :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 tracking-tight">{{ stats.activeCycles }}</span>
                <span class="text-sm font-medium text-zinc-400">kolam</span>
            </div>
            <p class="text-xs text-zinc-400 mt-2 flex items-center gap-1">
                <TrendingUp :size="12" class="text-emerald-500" /> Aktif berproduksi
            </p>
        </div>

        <!-- KPI 2: Live Population -->
        <div class="bg-white p-6 rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] relative overflow-hidden group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-sm font-medium text-zinc-500">Estimasi Populasi</span>
                <div class="p-2 bg-blue-50 text-blue-600 rounded-lg group-hover:scale-110 transition-transform">
                    <Fish :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 tracking-tight">{{ stats.totalPopulation.toLocaleString('id-ID') }}</span>
                <span class="text-sm font-medium text-zinc-400">ekor</span>
            </div>
            <p v-if="stats.activeCycles > 0" class="text-xs text-zinc-400 mt-2">Menunggu panen</p>
            <p v-else class="text-xs text-zinc-400 mt-2">Belum ada tebaran</p>
        </div>

        <!-- KPI 3: Total Feed -->
        <div class="bg-white p-6 rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] relative overflow-hidden group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-sm font-medium text-zinc-500">Pakan Terpakai</span>
                <div class="p-2 bg-amber-50 text-amber-600 rounded-lg group-hover:scale-110 transition-transform">
                    <Database :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 tracking-tight">{{ stats.feedUsed.toLocaleString('id-ID') }}</span>
                <span class="text-sm font-medium text-zinc-400">kg</span>
            </div>
            <p class="text-xs text-zinc-400 mt-2">Tercatat minggu ini</p>
        </div>

        <!-- KPI 4: Mortality Avg -->
        <div class="bg-white p-6 rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] relative overflow-hidden group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-sm font-medium text-zinc-500">Rata-rata Kematian</span>
                <div :class="['p-2 rounded-lg group-hover:scale-110 transition-transform', Number(stats.todayMortality) > 5 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600']">
                    <Activity :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 tracking-tight">{{ stats.todayMortality }}</span>
                <span class="text-sm font-medium text-zinc-400">%</span>
            </div>
            <p class="text-xs text-zinc-400 mt-2">Dari seluruh kolam aktif</p>
        </div>
    </div>

    <!-- 4. Main Workspace (Split Grid) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        
        <!-- Kiri: Chart & Data Visual -->
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] relative">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-zinc-800">Tren Kematian Ikan (7 Hari)</h2>
                        <p class="text-sm text-zinc-500">Grafik pergerakan jumlah ekor yang mati</p>
                    </div>
                </div>

                <!-- Empty State Overlay on Chart -->
                <div v-if="!isLoading && activeCyclesList.length === 0" class="absolute inset-x-0 bottom-0 top-20 flex flex-col items-center justify-center bg-white/60 backdrop-blur-[2px] z-10 rounded-b-2xl">
                    <div class="bg-white px-6 py-4 rounded-xl shadow-lg border border-zinc-100 flex flex-col items-center text-center">
                        <TrendingUp :size="28" class="text-zinc-300 mb-2" />
                        <h4 class="font-bold text-zinc-800">Grafik Belum Tersedia</h4>
                        <p class="text-sm text-zinc-500 mt-1 max-w-[250px]">Data tren akan muncul otomatis setelah Anda mencatat aktivitas harian pertama.</p>
                    </div>
                </div>

                <div class="h-[280px] w-full">
                    <Line :data="chartData" :options="chartOptions" />
                </div>
            </div>
        </div>

        <!-- Kanan: Progress Siklus & Active Tasks -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-zinc-100 shadow-[0_4px_20px_rgba(0,0,0,0.02)] overflow-hidden flex flex-col h-full max-h-[400px]">
                <div class="p-5 border-b border-zinc-100 flex items-center justify-between bg-zinc-50/50">
                    <h2 class="text-base font-bold text-zinc-800 flex items-center gap-2">
                        <Waves :size="18" class="text-blue-500" /> Tracking Siklus Aktif
                    </h2>
                </div>
                
                <div class="p-5 flex-1 overflow-y-auto">
                    <!-- Empty State: Cycle Progress -->
                    <div v-if="!isLoading && activeCyclesList.length === 0" class="h-full flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 bg-zinc-50 rounded-full flex items-center justify-center mb-4">
                            <CalendarDays :size="28" class="text-zinc-300" />
                        </div>
                        <h3 class="text-sm font-bold text-zinc-800">Belum Ada Siklus Aktif</h3>
                        <p class="text-xs text-zinc-500 mt-1 mb-5">Pantau progress dari bibit hingga panen di sini.</p>
                        <button @click="goToCycles" class="h-9 px-5 bg-zinc-900 border border-transparent hover:bg-zinc-800 text-white rounded-xl text-sm font-medium transition-all shadow-sm">
                            Mulai Siklus
                        </button>
                    </div>

                    <!-- Populated State: Cycle Progress Bars -->
                    <div v-else class="space-y-6">
                        <div v-for="cycle in activeCyclesList" :key="cycle.id" class="group relative">
                            <div class="flex justify-between items-end mb-2">
                                <div>
                                    <h4 class="text-sm font-bold text-zinc-800 cursor-pointer hover:text-emerald-600 transition-colors" @click="router.push(`/budidaya/cycles/${cycle.id}`)">{{ cycle.name }}</h4>
                                    <p class="text-xs text-zinc-500 mt-0.5">{{ cycle.initial_quantity?.toLocaleString('id-ID') }} ekor • {{ cycle.type?.name }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-md">
                                        {{ getProgress(cycle.start_date, cycle.target_harvest_date) }}%
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Progress Bar Minimalist -->
                            <div class="w-full h-2.5 bg-zinc-100 rounded-full overflow-hidden">
                                <div 
                                    class="h-full bg-emerald-500 rounded-full transition-all duration-1000 relative"
                                    :style="`width: ${getProgress(cycle.start_date, cycle.target_harvest_date)}%`"
                                >
                                    <div class="absolute inset-0 bg-white/20 w-full animate-[shimmer_2s_infinite]"></div>
                                </div>
                            </div>
                            
                            <!-- Target Hari -->
                            <div class="flex justify-between items-center mt-2.5">
                                <span class="text-[11px] font-medium text-zinc-400">Tebar: {{ new Date(cycle.start_date).toLocaleDateString('id-ID', { day:'numeric', month:'short' }) }}</span>
                                <span class="text-[11px] font-medium text-zinc-400">Panen: {{ cycle.target_harvest_date ? new Date(cycle.target_harvest_date).toLocaleDateString('id-ID', { day:'numeric', month:'short' }) : '?' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 border-t border-zinc-100 bg-zinc-50">
                     <button @click="goToCycles" class="w-full text-xs font-bold text-zinc-600 hover:text-zinc-900 flex justify-center items-center gap-1 transition-colors">
                        Kelola Semua Siklus <ChevronRight :size="14" />
                     </button>
                </div>
            </div>
        </div>
    </div>

  </div>
</template>

<style scoped>
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
</style>
