<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { 
  RefreshCw, 
  Plus, 
  Calendar, 
  MapPin, 
  ChevronRight,
  TrendingUp,
  Clock,
  CheckCircle2,
  Loader2,
  Trash2
} from 'lucide-vue-next';
import { useRouter } from 'vue-router';
import api from '../../core/api/api';

const router = useRouter();
const activeTab = ref('active');
const isLoading = ref(false);
const cycles = ref<any[]>([]);

// Master data for form
const types = ref<any[]>([]);
const locations = ref<any[]>([]);

// Modal state
const showModal = ref(false);
const cycleForm = ref({
    name: '',
    type_id: '',
    location_id: '',
    start_date: new Date().toISOString().split('T')[0],
    initial_quantity: 0,
    initial_weight: 0,
    target_harvest_date: ''
});



const fetchCycles = async () => {
    isLoading.value = true;
    try {
        const res: any = await api.get('/budidaya/cycles');
        cycles.value = res.data.data || res.data;
    } catch (error) {
        console.error('Fetch cycles error:', error);
    } finally {
        isLoading.value = false;
    }
};

const fetchMasterData = async () => {
    try {
        const [typesRes, locationsRes]: any = await Promise.all([
            api.get('/budidaya/types'),
            api.get('/budidaya/locations')
        ]);
        types.value = typesRes.data.data || typesRes.data;
        locations.value = locationsRes.data.data || locationsRes.data;
    } catch (error) {
        console.error('Fetch master data error:', error);
    }
};

onMounted(() => {
    fetchCycles();
    fetchMasterData();
});

const filteredCycles = computed(() => {
    if (activeTab.value === 'active') {
        return cycles.value.filter(c => c.status?.toLowerCase() === 'active');
    }
    return cycles.value.filter(c => c.status?.toLowerCase() !== 'active');
});

const startNewCycle = async () => {
    if (!cycleForm.value.name || !cycleForm.value.type_id || !cycleForm.value.location_id) {
        alert('Mohon lengkapi data utama!');
        return;
    }

    try {
        await api.post('/budidaya/cycles', cycleForm.value);
        showModal.value = false;
        fetchCycles();
        cycleForm.value = {
            name: '',
            type_id: '',
            location_id: '',
            start_date: new Date().toISOString().split('T')[0],
            initial_quantity: 0,
            initial_weight: 0,
            target_harvest_date: ''
        };
    } catch (error: any) {
        console.error('Start cycle error:', error);
        const message = error.response?.data?.message || 'Gagal memulai siklus baru';
        const errors = error.response?.data?.errors;
        
        if (errors) {
            const detailMsgs = Object.values(errors).flat().join('\n');
            alert(`${message}:\n${detailMsgs}`);
        } else {
            alert(message);
        }
    }
};

const deleteCycle = async (id: string) => {
    if (!confirm('Hapus siklus ini? Semua data monitoring terkait juga akan hilang.')) return;
    try {
        await api.delete(`/budidaya/cycles/${id}`);
        fetchCycles();
    } catch (error) {
        alert('Gagal menghapus siklus');
    }
};

const goToDetail = (id: string) => {
    router.push(`/budidaya/cycles/${id}`);
};

const getDaysElapsed = (startDate: string) => {
    const start = new Date(startDate);
    const today = new Date();
    const diff = today.getTime() - start.getTime();
    return Math.floor(diff / (1000 * 60 * 60 * 24));
};

const getProgress = (startDate: string, targetDate: string) => {
    if (!targetDate) return 0;
    const start = new Date(startDate).getTime();
    const target = new Date(targetDate).getTime();
    const today = new Date().getTime();
    
    if (today >= target) return 100;
    if (today <= start) return 0;
    
    return Math.round(((today - start) / (target - start)) * 100);
};


</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-end gap-4">
      <button @click="showModal = true" class="h-10 px-5 bg-emerald-600 text-white rounded-lg font-medium text-sm flex items-center justify-center gap-2 hover:bg-emerald-700 transition-colors shadow-sm">
        <Plus :size="18" />
        Mulai siklus baru
      </button>
    </div>

    <!-- Tabs -->
    <div class="flex gap-1 p-1 bg-slate-100 rounded-xl w-fit border border-slate-200">
      <button 
        @click="activeTab = 'active'"
        :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'active' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
      >
        <TrendingUp :size="16" />
        Sedang berjalan
      </button>
      <button 
        @click="activeTab = 'completed'"
        :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'completed' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
      >
        <CheckCircle2 :size="16" />
        Selesai / panen
      </button>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="py-16 flex flex-col items-center justify-center">
        <Loader2 class="text-emerald-500 animate-spin mb-3" :size="40" />
        <p class="font-medium text-slate-400 text-sm">Memuat data siklus...</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="filteredCycles.length === 0" class="py-20 bg-white rounded-2xl border-2 border-dashed border-slate-100 flex flex-col items-center justify-center text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-5">
            <Clock :size="36" class="text-slate-200" />
        </div>
        <h3 class="text-lg font-semibold text-slate-700">Belum ada siklus</h3>
        <p class="text-slate-400 mt-2 text-sm max-w-xs">
          Anda belum memiliki siklus {{ activeTab === 'active' ? 'aktif' : 'selesai' }} saat ini.
        </p>
        <button v-if="activeTab === 'active'" @click="showModal = true" class="mt-5 h-9 px-5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors">
          Mulai siklus baru
        </button>
    </div>

    <!-- Cycle Cards Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div 
            v-for="cycle in filteredCycles" 
            :key="cycle.id" 
            class="group bg-white p-6 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md hover:-translate-y-1 transition-all duration-300 relative overflow-hidden"
        >
            <div class="flex justify-between items-start mb-5">
                <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl">
                    <RefreshCw :size="20" />
                </div>
                <div class="flex flex-col items-end gap-1">
                    <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                        {{ cycle.type?.name || 'Tidak diketahui' }}
                    </span>
                    <button @click.stop="deleteCycle(cycle.id)" class="p-1.5 text-slate-300 hover:text-rose-500 transition-colors opacity-0 group-hover:opacity-100">
                        <Trash2 :size="14" />
                    </button>
                </div>
            </div>

            <h3 class="text-base font-semibold text-slate-800 mb-3">{{ cycle.name }}</h3>
            
            <div class="space-y-2 mb-5">
                <div class="flex items-center gap-2 text-slate-500">
                    <MapPin :size="14" class="text-emerald-500 shrink-0" />
                    <span class="text-sm">{{ cycle.location?.name || 'Lokasi belum diatur' }}</span>
                </div>
                <div class="flex items-center gap-2 text-slate-500">
                    <Calendar :size="14" class="text-emerald-500 shrink-0" />
                    <span class="text-sm">{{ getDaysElapsed(cycle.start_date) }} hari berjalan</span>
                </div>
            </div>

            <!-- Stats Mini Grid -->
            <div class="grid grid-cols-2 gap-3 mb-5">
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <p class="text-xs font-medium text-slate-400 mb-1">Populasi</p>
                    <p class="text-base font-semibold text-slate-800">
                      {{ (cycle.initial_quantity || 0).toLocaleString('id-ID') }}
                      <span class="text-xs text-slate-400 font-normal">ekor</span>
                    </p>
                </div>
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <p class="text-xs font-medium text-slate-400 mb-1">Mortalitas</p>
                    <p v-if="cycle.metrics" :class="['text-base font-semibold', cycle.metrics.mortality_rate > 5 ? 'text-rose-600' : 'text-slate-800']">
                      {{ cycle.metrics.mortality_rate }}%
                    </p>
                    <p v-else class="text-sm text-slate-300">Belum ada data</p>
                </div>
            </div>

            <!-- Progress Bar -->
            <div v-if="cycle.target_harvest_date" class="mb-5">
                <div class="flex justify-between items-center mb-1.5">
                    <span class="text-xs font-medium text-slate-400">Progress panen</span>
                    <span class="text-xs font-semibold text-emerald-600">{{ getProgress(cycle.start_date, cycle.target_harvest_date) }}%</span>
                </div>
                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div 
                        class="h-full bg-gradient-to-r from-emerald-400 to-teal-500 rounded-full transition-all duration-500"
                        :style="`width: ${getProgress(cycle.start_date, cycle.target_harvest_date)}%`"
                    ></div>
                </div>
            </div>

            <button 
                @click="goToDetail(cycle.id)"
                class="w-full h-9 bg-slate-50 hover:bg-emerald-600 hover:text-white text-slate-600 rounded-xl text-sm font-medium transition-all flex items-center justify-center gap-2 border border-slate-100"
            >
                Buka detail siklus
                <ChevronRight :size="14" />
            </button>
        </div>
    </div>

    <!-- Modal Penebaran Baru -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-2xl overflow-hidden shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-300">
            <!-- Modal Header -->
            <div class="px-8 py-6 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
                        <RefreshCw :size="24" />
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-800">Penebaran baru</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Mulai siklus produksi baru</p>
                    </div>
                </div>
                <button @click="showModal = false" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">✕</button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Nama batch siklus</label>
                            <input v-model="cycleForm.name" type="text" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="Contoh: Batch Lele 01" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Jenis komoditas</label>
                            <select v-model="cycleForm.type_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm">
                                <option value="" disabled>Pilih komoditas</option>
                                <option v-for="t in types" :key="t.id" :value="t.id">{{ t.name }} ({{ t.category }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Lokasi penempatan</label>
                            <select v-model="cycleForm.location_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm">
                                <option value="" disabled>Pilih lokasi</option>
                                <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }} ({{ l.type }})</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-600 mb-1.5">Tanggal tebar</label>
                                <input v-model="cycleForm.start_date" type="date" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-600 mb-1.5">Estimasi panen</label>
                                <input v-model="cycleForm.target_harvest_date" type="date" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Jumlah tebar <span class="text-slate-400 font-normal">(ekor)</span></label>
                            <input v-model="cycleForm.initial_quantity" type="number" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Bobot rata-rata awal <span class="text-slate-400 font-normal">(gr)</span></label>
                            <input v-model="cycleForm.initial_weight" type="number" step="0.01" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0,00" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-8 py-5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button @click="showModal = false" class="h-10 px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center">
                  Batal
                </button>
                <button @click="startNewCycle" class="h-10 px-6 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all shadow-sm flex items-center justify-center gap-2 disabled:opacity-70">
                    <span>Konfirmasi penebaran</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
