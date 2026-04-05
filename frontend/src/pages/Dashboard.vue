<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { 
  Users, 
  UserPlus, 
  Ban, 
  DollarSign,
  TrendingUp,
  Briefcase,
  ShoppingCart,
  Sprout,
  Factory,
  Globe,
  Tag,
  CircleDot
} from 'lucide-vue-next';
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  ArcElement
} from 'chart.js';
import { Line, Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  ArcElement
);

const counters = ref({
  owners: 0,
  suspended: 0,
  revenue: 0,
  users: 0
});

const targetValues = {
  owners: 124,
  suspended: 8,
  revenue: 45280,
  users: 1540
};

onMounted(() => {
  const duration = 2000;
  const start = performance.now();

  const animate = (time: number) => {
    const elapsed = time - start;
    const progress = Math.min(elapsed / duration, 1);
    const easeProgress = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);

    counters.value.owners = Math.floor(targetValues.owners * easeProgress);
    counters.value.suspended = Math.floor(targetValues.suspended * easeProgress);
    counters.value.revenue = Math.floor(targetValues.revenue * easeProgress);
    counters.value.users = Math.floor(targetValues.users * easeProgress);

    if (progress < 1) {
      requestAnimationFrame(animate);
    }
  };
  requestAnimationFrame(animate);
});

// Chart Data (Purple Theme Colors)
const visitSalesData = {
  labels: ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG'],
  datasets: [
    {
      label: 'CHN',
      data: [30, 45, 35, 60, 70, 40, 50, 45],
      backgroundColor: '#b66dff',
      borderRadius: 5,
    },
    {
      label: 'USA',
      data: [20, 35, 25, 45, 55, 30, 40, 35],
      backgroundColor: '#047edf',
      borderRadius: 5,
    },
    {
        label: 'UK',
        data: [15, 25, 20, 35, 40, 20, 30, 25],
        backgroundColor: '#fe7096',
        borderRadius: 5,
      }
  ]
};

const trafficData = {
  labels: ['Search Engines', 'Direct Click', 'Bookmarks Click'],
  datasets: [{
    data: [30, 30, 40],
    backgroundColor: ['#047edf', '#1bcfb4', '#fe7096'],
    borderWidth: 0,
    cutout: '70%'
  }]
};

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    y: { grid: { color: '#f2f2f2', drawBorder: false }, ticks: { color: '#9ca3af', font: { size: 10 } } },
    x: { grid: { display: false }, ticks: { color: '#9ca3af', font: { size: 10 } } }
  }
};

const doughnutOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
};
</script>

<template>
  <div class="space-y-8 animate-in pb-10">
    <!-- Page Header -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <LayoutDashboard :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">Dashboard</h2>
        </div>
    </div>

    <!-- KPI Cards (Purple Style) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Weekly Sales (Pink) -->
      <div class="card-gradient-pink p-7 group">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-bold opacity-90">Weekly sales</span>
                <TrendingUp :size="20" class="opacity-80" />
            </div>
            <h3 class="text-3xl font-bold mb-6">$ {{ counters.revenue.toLocaleString() }}</h3>
            <p class="text-xs font-medium opacity-80 mt-auto">Increased by 60%</p>
        </div>
      </div>

      <!-- Weekly Orders (Blue) -->
      <div class="card-gradient-blue p-7 group">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-bold opacity-90">Weekly orders</span>
                <Package :size="20" class="opacity-80" />
            </div>
            <h3 class="text-3xl font-bold mb-6">{{ counters.owners.toLocaleString() }}</h3>
            <p class="text-xs font-medium opacity-80 mt-auto">Decreased by 10%</p>
        </div>
      </div>

      <!-- Visitors Online (Green) -->
      <div class="card-gradient-green p-7 group">
        <div class="card-decoration"></div>
        <div class="flex flex-col relative z-10 h-full">
            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-bold opacity-90">Visitors online</span>
                <Globe :size="20" class="opacity-80" />
            </div>
            <h3 class="text-3xl font-bold mb-6">{{ counters.users.toLocaleString() }}</h3>
            <p class="text-xs font-medium opacity-80 mt-auto">Increased by 5%</p>
        </div>
      </div>
    </div>

    <!-- Statistics Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Main Bar Chart -->
      <div class="lg:col-span-2 purple-card p-8">
        <div class="flex items-center justify-between mb-8">
            <h4 class="text-base font-bold text-gray-700">Visit and sales statistics</h4>
            <div class="flex gap-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#b66dff]"></span>
                    <span class="text-[10px] font-bold text-gray-400 uppercase">CHN</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#047edf]"></span>
                    <span class="text-[10px] font-bold text-gray-400 uppercase">USA</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#fe7096]"></span>
                    <span class="text-[10px] font-bold text-gray-400 uppercase">UK</span>
                </div>
            </div>
        </div>
        <div class="h-[300px]">
          <Bar :data="visitSalesData" :options="chartOptions" />
        </div>
      </div>

      <!-- Traffic Donut Chart -->
      <div class="purple-card p-8 flex flex-col">
        <h4 class="text-base font-bold text-gray-700 mb-6">Traffic sources</h4>
        <div class="h-[200px] mb-8 relative">
          <Doughnut :data="trafficData" :options="doughnutOptions" />
        </div>
        <div class="space-y-4">
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-[#047edf]"></span>
                    <span class="text-gray-500 font-medium tracking-tight">Search Engines</span>
                </div>
                <span class="text-gray-400 font-bold">30%</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-[#1bcfb4]"></span>
                    <span class="text-gray-500 font-medium tracking-tight">Direct Click</span>
                </div>
                <span class="text-gray-400 font-bold">30%</span>
            </div>
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-[#fe7096]"></span>
                    <span class="text-gray-500 font-medium tracking-tight">Bookmarks Click</span>
                </div>
                <span class="text-gray-400 font-bold">40%</span>
            </div>
        </div>
      </div>
    </div>

    <!-- Bottom Tables Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Recent Activity -->
      <div class="purple-card p-6 overflow-hidden">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-700">Recent updates</h3>
            <button class="btn-ghost !p-0">View All</button>
        </div>
        <div class="space-y-0 divide-y divide-gray-50">
            <div v-for="i in 4" :key="i" class="flex items-center gap-4 py-4 hover:bg-gray-50/50 transition-colors pointer-events-none">
                <div class="w-9 h-9 rounded-full bg-blue-50 flex items-center justify-center">
                    <UserPlus v-if="i % 2 === 0" :size="16" class="text-blue-500" />
                    <ShoppingCart v-else :size="16" class="text-purple-500" />
                </div>
                <div class="flex-1">
                    <p class="text-sm font-bold text-gray-700">New subscription plan purchased</p>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Purchased by CV. Maju Jaya</p>
                </div>
                <div class="text-[10px] font-bold text-gray-300">
                  2 min ago
                </div>
            </div>
        </div>
      </div>

      <!-- Top Performing -->
      <div class="purple-card p-6 overflow-hidden">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-700">Top performing tenants</h3>
            <button class="btn-ghost !p-0">View All</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-50">
                        <th class="pb-3 pl-2">Tenant Name</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3 text-right pr-2">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="i in 4" :key="i" class="hover:bg-gray-50/50 transition-colors">
                        <td class="py-4 pl-2 text-sm font-bold text-gray-600">
                            CV. Maju Jaya {{ i }}
                        </td>
                         <td class="py-4">
                            <span class="badge-soft badge-green">Active</span>
                        </td>
                        <td class="py-4 text-right pr-2 text-sm font-bold text-gray-500">
                            $ {{ (1200 + i * 50).toLocaleString() }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
      </div>
    </div>
  </div>
</template>
