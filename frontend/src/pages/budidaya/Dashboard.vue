<template>
  <div class="space-y-8 animate-in mt-2 pb-10">
    
    <!-- 1. Top Header & Quick Actions -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 purple-card p-6">
      <div class="flex items-center gap-3">
          <div class="badge-soft badge-green flex items-center gap-1.5">
              <span class="w-1.5 h-1.5 bg-[#07cdae] rounded-full animate-pulse"></span>
              Sistem terkoneksi (Live)
          </div>
      </div>
      <div class="flex items-center gap-3">
        <button @click="goToCycles" class="btn-outline-purple">
            <span>Lihat semua siklus</span>
        </button>
        <button @click="goToMonitoring" class="btn-purple group">
            <Plus :size="18" class="group-hover:rotate-90 transition-transform duration-300" />
            <span>Input data harian</span>
        </button>
      </div>
    </div>

    <!-- 2. AI Insight / Highlight Banner (SaaS Style) -->
    <div v-if="!isLoading" :class="[
        'p-6 rounded-2xl border flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm transition-all duration-500',
        activeCyclesList.length === 0 ? 'bg-gray-50 border-gray-100' : 
        highMortalityCycles.length > 0 ? 'bg-pink-50 border-pink-100 text-pink-700' : 'bg-purple-50 border-purple-100 text-[#b66dff]'
    ]">
        <div class="flex gap-4">
            <div :class="[
                'w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm border transition-transform duration-500 hover:rotate-6',
                activeCyclesList.length === 0 ? 'bg-white text-gray-400 border-gray-100' : 
                highMortalityCycles.length > 0 ? 'bg-white text-pink-500 border-pink-50' : 'bg-white text-[#b66dff] border-purple-50'
            ]">
                <Lightbulb v-if="activeCyclesList.length === 0 || highMortalityCycles.length === 0" :size="24" :class="activeCyclesList.length > 0 ? 'fill-purple-50' : ''" />
                <AlertTriangle v-else :size="24" class="fill-pink-50" />
            </div>
            <div>
                <h3 :class="[
                    'text-base font-bold tracking-tight',
                    activeCyclesList.length === 0 ? 'text-gray-700' : 
                    highMortalityCycles.length > 0 ? 'text-pink-800' : 'text-purple-900'
                ]">
                    {{ activeCyclesList.length === 0 ? 'Sistem siap digunakan ✨' : 
                       highMortalityCycles.length > 0 ? 'Perhatian: Ada lonjakan kematian terdeteksi' : 
                       'Kondisi kolam sangat baik 🚀' }}
                </h3>
                <p class="text-xs mt-1 leading-relaxed font-medium opacity-80">
                    {{ activeCyclesList.length === 0 ? 'Mari mulai perjalanan budidaya Anda dengan menambahkan siklus tebar benih pertama. Sistem akan secara otomatis menganalisa pertumbuhan dan konversi pakan harian Anda.' : 
                       highMortalityCycles.length > 0 ? `Siklus ${highMortalityCycles.map(c => c.name).join(', ')} mengalami tingkat kematian > 5% hari ini. Segera periksa kualitas air atau konsultasikan takaran pakan.` : 
                       'Semua siklus berjalan normal. Rasio pakan stabil dan prediksi masa panen masih sesuai jadwal. Teruskan pertahankan kualitas air ini!' }}
                </p>
                
                <button v-if="activeCyclesList.length === 0" @click="goToCycles" class="mt-3 text-[10px] font-bold uppercase tracking-widest text-[#b66dff] hover:text-[#9a55ff] transition-all">
                    Mulai tebar benih sekarang &rarr;
                </button>
            </div>
        </div>
    </div>
    
    <!-- Loading Skeletons for KPIs -->
    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="i in 4" :key="i" class="h-32 purple-card animate-pulse"></div>
    </div>

    <!-- 3. Bento Grid KPIs -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <!-- KPI 1: Active Cycles -->
        <div class="purple-card p-6 border-l-4 border-[#b66dff] group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Siklus berjalan</span>
                <div class="p-2 bg-purple-50 text-[#b66dff] rounded-lg group-hover:scale-110 transition-transform">
                    <RefreshCw :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-800 tracking-tight">{{ stats.activeCycles }}</span>
                <span class="text-xs font-bold text-gray-400 uppercase">kolam</span>
            </div>
            <p class="text-[10px] text-gray-400 mt-2 flex items-center gap-1 font-bold">
                <TrendingUp :size="12" class="text-[#07cdae]" /> Aktif berproduksi
            </p>
        </div>

        <!-- KPI 2: Live Population -->
        <div class="purple-card p-6 border-l-4 border-[#047edf] group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Estimasi populasi</span>
                <div class="p-2 bg-blue-50 text-blue-500 rounded-lg group-hover:scale-110 transition-transform">
                    <Fish :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-800 tracking-tight">{{ stats.totalPopulation.toLocaleString('id-ID') }}</span>
                <span class="text-xs font-bold text-gray-400 uppercase">ekor</span>
            </div>
            <p class="text-[10px] text-gray-400 mt-2 font-bold uppercase tracking-wider">{{ stats.activeCycles > 0 ? 'Menunggu panen' : 'Belum ada tebaran' }}</p>
        </div>

        <!-- KPI 3: Total Feed -->
        <div class="purple-card p-6 border-l-4 border-orange-400 group">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pakan terpakai</span>
                <div class="p-2 bg-orange-50 text-orange-500 rounded-lg group-hover:scale-110 transition-transform">
                    <Database :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-800 tracking-tight">{{ stats.feedUsed.toLocaleString('id-ID') }}</span>
                <span class="text-xs font-bold text-gray-400 uppercase">kg</span>
            </div>
            <p class="text-[10px] text-gray-400 mt-2 font-bold uppercase tracking-widest">Tercatat minggu ini</p>
        </div>

        <!-- KPI 4: Mortality Avg -->
        <div class="purple-card p-6 border-l-4 group" :style="{ borderColor: Number(stats.todayMortality) > 5 ? '#fe7096' : '#07cdae' }">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Rata-rata kematian</span>
                <div :class="['p-2 rounded-lg group-hover:scale-110 transition-transform', Number(stats.todayMortality) > 5 ? 'bg-pink-50 text-pink-500' : 'bg-green-50 text-[#07cdae]']">
                    <Activity :size="18" />
                </div>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-3xl font-bold text-gray-800 tracking-tight">{{ stats.todayMortality }}</span>
                <span class="text-xs font-bold text-gray-400 uppercase">%</span>
            </div>
            <p class="text-[10px] text-gray-400 mt-2 font-bold uppercase tracking-widest">Dari seluruh kolam aktif</p>
        </div>
    </div>

    <!-- 4. Main Workspace (Split Grid) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        
        <!-- Kiri: Chart & Data Visual -->
        <div class="xl:col-span-2 space-y-8">
            <div class="purple-card p-8 relative">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800 tracking-tight">Tren kematian ikan (7 Hari)</h2>
                        <p class="text-xs text-gray-400 mt-1">Grafik pergerakan jumlah ekor yang mati</p>
                    </div>
                </div>

                <!-- Empty State Overlay on Chart -->
                <div v-if="!isLoading && activeCyclesList.length === 0" class="absolute inset-0 bg-white/70 backdrop-blur-[2px] z-10 flex flex-col items-center justify-center rounded-2xl">
                    <div class="bg-white p-8 rounded-2xl shadow-xl border border-gray-50 flex flex-col items-center text-center max-w-[300px]">
                        <div class="w-14 h-14 rounded-2xl bg-purple-50 text-[#b66dff] flex items-center justify-center mb-4">
                            <TrendingUp :size="32" />
                        </div>
                        <h4 class="font-bold text-gray-800 tracking-tight">Grafik belum tersedia</h4>
                        <p class="text-xs text-gray-400 mt-2 font-medium">Data tren akan muncul otomatis setelah Anda mencatat aktivitas harian pertama.</p>
                    </div>
                </div>

                <div class="h-[300px] w-full">
                    <Line :data="chartData" :options="chartOptions" />
                </div>
            </div>
        </div>

        <!-- Kanan: Progress Siklus & Active Tasks -->
        <div class="space-y-8">
            <div class="purple-card overflow-hidden flex flex-col h-[400px]">
                <div class="p-6 border-b border-gray-50 bg-gray-50/30">
                    <h2 class="text-sm font-bold text-gray-800 flex items-center gap-2 tracking-tight uppercase tracking-widest">
                        <Waves :size="16" class="text-blue-500" /> Tracking siklus aktif
                    </h2>
                </div>
                
                <div class="p-6 flex-1 overflow-y-auto">
                    <!-- Empty State: Cycle Progress -->
                    <div v-if="!isLoading && activeCyclesList.length === 0" class="h-full flex flex-col items-center justify-center text-center px-4">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mb-4 text-gray-200">
                            <CalendarDays :size="32" />
                        </div>
                        <h3 class="text-sm font-bold text-gray-700 tracking-tight">Belum ada siklus aktif</h3>
                        <p class="text-[10px] text-gray-400 mt-1 mb-6 font-medium">Pantau progress dari bibit hingga panen di sini.</p>
                        <button @click="goToCycles" class="btn-purple px-6 py-2.5 h-auto text-[10px]">
                            Mulai siklus
                        </button>
                    </div>

                    <!-- Populated State: Cycle Progress Bars -->
                    <div v-else class="space-y-8">
                        <div v-for="cycle in activeCyclesList" :key="cycle.id" class="group relative">
                            <div class="flex justify-between items-end mb-3">
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800 cursor-pointer hover:text-[#b66dff] transition-colors tracking-tight" @click="router.push(`/budidaya/cycles/${cycle.id}`)">{{ cycle.name }}</h4>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">{{ cycle.initial_quantity?.toLocaleString('id-ID') }} ekor • {{ cycle.type?.name }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="badge-soft badge-purple text-[10px]">
                                        {{ getProgress(cycle.start_date, cycle.target_harvest_date) }}%
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Progress Bar Minimalist -->
                            <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden shadow-inner">
                                <div 
                                    class="h-full bg-gradient-to-r from-purple-400 to-[#b66dff] rounded-full transition-all duration-1000 relative"
                                    :style="`width: ${getProgress(cycle.start_date, cycle.target_harvest_date)}%`"
                                >
                                    <div class="absolute inset-0 bg-white/20 w-full animate-[shimmer_2s_infinite]"></div>
                                </div>
                            </div>
                            
                            <!-- Target Hari -->
                            <div class="flex justify-between items-center mt-3">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Tebar: {{ new Date(cycle.start_date).toLocaleDateString('id-ID', { day:'numeric', month:'short' }) }}</span>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Panen: {{ cycle.target_harvest_date ? new Date(cycle.target_harvest_date).toLocaleDateString('id-ID', { day:'numeric', month:'short' }) : '?' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 border-t border-gray-50 bg-gray-50/20">
                     <button @click="goToCycles" class="w-full text-[10px] font-bold text-gray-400 hover:text-gray-600 flex justify-center items-center gap-1 transition-colors uppercase tracking-widest">
                        Kelola semua siklus <ChevronRight :size="12" />
                     </button>
                </div>
            </div>
        </div>
    </div>

  </div>
</template>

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
                label: 'Tingkat kematian (Ekor)',
                backgroundColor: hasData ? 'rgba(182, 109, 255, 0.1)' : 'rgba(226, 232, 240, 0.5)',
                borderColor: hasData ? '#b66dff' : '#cbd5e1',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                data: hasData ? [2, 5, 3, 8, 4, 2, 1] : [0, 0, 0, 0, 0, 0, 0],
                pointRadius: hasData ? 4 : 0,
                pointBackgroundColor: '#fff',
                pointBorderWidth: 2,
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
            backgroundColor: '#1e293b',
            padding: 12,
            titleFont: { size: 12, weight: 'bold' },
            bodyFont: { size: 12 },
            cornerRadius: 8,
            displayColors: false,
            mode: 'index',
            intersect: false,
        },
    },
    scales: {
        y: { 
            display: true, 
            beginAtZero: true,
            grid: { color: 'rgba(0,0,0,0.02)', drawBorder: false },
            border: { display: false },
            ticks: { 
                color: '#94a3b8',
                font: { size: 10, weight: '500' }
            }
        },
        x: { 
            grid: { display: false },
            border: { display: false },
            ticks: { 
                color: '#94a3b8',
                font: { size: 10, weight: '500' }
            }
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

<style scoped>
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
</style>

