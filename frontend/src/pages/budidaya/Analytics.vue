<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { 
  LineChart, 
  Loader2, 
  TrendingDown,
  Activity,
  DollarSign,
  RefreshCw
} from 'lucide-vue-next';
import { 
  Chart as ChartJS, 
  Title, 
  Tooltip, 
  Legend, 
  BarElement, 
  LineElement,
  CategoryScale, 
  LinearScale,
  PointElement,
  ArcElement,
  Filler
} from 'chart.js';
import { Bar, Line } from 'vue-chartjs';
import api from '../../core/api/api';

ChartJS.register(
  Title, 
  Tooltip, 
  Legend, 
  BarElement, 
  LineElement, 
  CategoryScale, 
  LinearScale, 
  PointElement,
  ArcElement,
  Filler
);

const isLoading = ref(true);
const cycles = ref<any[]>([]);

const fetchData = async () => {
  isLoading.value = true;
  try {
    const res: any = await api.get('/budidaya/cycles');
    cycles.value = res.data.data || res.data;
  } catch (error) {
    console.error('Fetch analytics error:', error);
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchData);

// Chart Data Preparation
const fcrChartData = computed(() => {
  const completedCycles = cycles.value.filter(c => c.status?.toLowerCase() === 'completed' || c.fcr);
  return {
    labels: completedCycles.map(c => c.name),
    datasets: [
      {
        label: 'FCR (Rasio konversi pakan)',
        backgroundColor: '#10b981',
        borderRadius: 6,
        data: completedCycles.map(c => c.fcr || 0)
      }
    ]
  };
});

const profitChartData = computed(() => {
  const completedCycles = cycles.value.filter(c => c.status?.toLowerCase() === 'completed' || c.total_revenue);
  return {
    labels: completedCycles.map(c => c.name),
    datasets: [
      {
        label: 'Laba bersih (IDR)',
        backgroundColor: (context: any) => {
            const value = context.dataset.data[context.dataIndex];
            return value >= 0 ? '#10b981' : '#f43f5e';
        },
        borderRadius: 6,
        data: completedCycles.map(c => (Number(c.total_revenue || 0) - Number(c.total_costs || 0)))
      }
    ]
  };
});

const mortalityChartData = computed(() => {
    const activeAndCompleted = cycles.value.slice(-10);
    return {
        labels: activeAndCompleted.map(c => c.name),
        datasets: [
            {
                label: 'Tingkat mortalitas (%)',
                borderColor: '#f43f5e',
                backgroundColor: 'rgba(244, 63, 94, 0.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#f43f5e',
                pointRadius: 4,
                pointHoverRadius: 6,
                data: activeAndCompleted.map(c => c.mortality_rate || 0)
            }
        ]
    };
});

const barChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            padding: 10,
            backgroundColor: '#1e293b',
            titleFont: { size: 12, weight: 'bold' as const },
            bodyFont: { size: 12 }
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            grid: {
                color: '#f1f5f9'
            },
            ticks: {
                font: { size: 11 },
                color: '#94a3b8'
            }
        },
        x: {
            grid: {
                display: false
            },
            ticks: {
                font: { size: 11 },
                color: '#94a3b8'
            }
        }
    }
};

const lineChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            padding: 10,
            backgroundColor: '#1e293b',
            titleFont: { size: 12, weight: 'bold' as const },
            bodyFont: { size: 12 },
            callbacks: {
                label: (ctx: any) => ` ${ctx.parsed.y}%`
            }
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            grid: {
                color: '#f1f5f9'
            },
            ticks: {
                font: { size: 11 },
                color: '#94a3b8',
                callback: (val: any) => val + '%'
            }
        },
        x: {
            grid: {
                display: false
            },
            ticks: {
                font: { size: 11 },
                color: '#94a3b8'
            }
        }
    }
};

const hasData = computed(() => cycles.value.length > 0);

</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="fetchData" class="h-9 px-4 bg-white border border-slate-200 rounded-lg text-slate-500 hover:text-emerald-600 hover:border-emerald-200 transition-all text-sm font-medium flex items-center gap-2">
        <Loader2 v-if="isLoading" class="animate-spin" :size="16" />
        <RefreshCw v-else :size="16" />
        Perbarui data
      </button>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="py-16 flex flex-col items-center justify-center">
        <Loader2 class="text-emerald-500 animate-spin mb-3" :size="40" />
        <p class="font-medium text-slate-400 text-sm">Mengolah data visual...</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="!hasData" class="py-20 bg-white rounded-2xl border-2 border-dashed border-slate-100 flex flex-col items-center justify-center text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-5">
            <LineChart :size="36" class="text-slate-200" />
        </div>
        <h3 class="text-lg font-semibold text-slate-700">Data belum cukup</h3>
        <p class="text-slate-400 mt-2 text-sm max-w-sm">
          Dibutuhkan minimal satu siklus dengan data monitoring atau panen untuk menampilkan visualisasi analisis.
        </p>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- FCR Analysis -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-start justify-between mb-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-800 flex items-center gap-2">
                        <TrendingDown class="text-emerald-500" :size="18" />
                        Efisiensi pakan (FCR)
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Perbandingan antar siklus</p>
                </div>
                <div class="px-3 py-1.5 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-medium border border-emerald-100">
                  Target FCR: 1,2
                </div>
            </div>
            <div class="h-[260px]">
                <Bar :data="fcrChartData" :options="barChartOptions" />
            </div>
            <div class="mt-5 p-4 bg-slate-50 rounded-xl border border-slate-100 text-sm text-slate-500">
                <p><b class="text-slate-700">Catatan:</b> Semakin rendah rasio FCR, semakin efisien penggunaan pakan dalam menghasilkan bobot daging.</p>
            </div>
        </div>

        <!-- Profit Analysis -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-start justify-between mb-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-800 flex items-center gap-2">
                        <DollarSign class="text-emerald-500" :size="18" />
                        Tren laba bersih
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Laba bersih per batch siklus</p>
                </div>
            </div>
            <div class="h-[260px]">
                <Bar :data="profitChartData" :options="barChartOptions" />
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100 text-center">
                    <p class="text-xs font-medium text-emerald-600">Laba tertinggi</p>
                    <p class="text-base font-semibold text-emerald-700 mt-0.5">—</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-center">
                    <p class="text-xs font-medium text-slate-500">Tren pertumbuhan</p>
                    <p class="text-base font-semibold text-slate-700 mt-0.5">—</p>
                </div>
            </div>
        </div>

        <!-- Mortality Trend (full width) -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div class="flex items-start justify-between mb-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-800 flex items-center gap-2">
                        <Activity class="text-rose-500" :size="18" />
                        Tren tingkat mortalitas
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Analisis survival vs kehilangan — 10 siklus terakhir</p>
                </div>
                <!-- Threshold indicator -->
                <div class="flex items-center gap-2 px-3 py-1.5 bg-rose-50 text-rose-600 rounded-lg text-xs font-medium border border-rose-100">
                    <div class="w-2 h-0.5 bg-rose-400 rounded"></div>
                    Ambang batas: 5%
                </div>
            </div>
            <div class="h-[320px]">
                <Line :data="mortalityChartData" :options="lineChartOptions" />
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
