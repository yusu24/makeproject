<script setup lang="ts">
import { ref, onMounted, watch, computed } from 'vue';
import { 
  Plus, 
  Droplets, 
  Utensils, 
  Calendar, 
  ClipboardList,
  ChevronDown,
  Loader2,
  Trash2,
  AlertTriangle
} from 'lucide-vue-next';
import api from '../../core/api/api';

const activeTab = ref('feed');
const isLoading = ref(false);
const activeCycles = ref<any[]>([]);
const selectedCycleId = ref('');
const monitoringLogs = ref<any[]>([]);
const waterLogs = ref<any[]>([]);
const feedProducts = ref<any[]>([]);

// Modal state
const showModal = ref(false);
const monitoringForm = ref({
    cycle_id: '',
    date: new Date().toISOString().split('T')[0],
    feed_id: '',
    feed_quantity: 0,
    mortality_count: 0,
    average_weight_sampling: 0,
    notes: ''
});

const waterForm = ref({
    cycle_id: '',
    date: new Date().toISOString().split('T')[0],
    ph: 0,
    temperature: 0,
    dissolved_oxygen: 0,
    salinity: 0,
    ammonia: 0,
    notes: ''
});

const fetchInitialData = async () => {
    try {
        const [cyclesRes, productsRes]: any = await Promise.all([
            api.get('/budidaya/cycles'),
            api.get('/budidaya/products')
        ]);
        const cycles = cyclesRes.data.data || cyclesRes.data;
        const products = productsRes.data.data || productsRes.data;
        
        activeCycles.value = cycles.filter((c: any) => c.status?.toLowerCase() === 'active');
        feedProducts.value = products.filter((p: any) => p.type?.toLowerCase() === 'feed');
        
        if (activeCycles.value.length > 0) {
            selectedCycleId.value = activeCycles.value[0].id;
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
};

const fetchLogs = async () => {
    if (!selectedCycleId.value) return;
    isLoading.value = true;
    try {
        if (activeTab.value === 'feed') {
            const res: any = await api.get('/budidaya/monitorings', { params: { cycle_id: selectedCycleId.value } });
            monitoringLogs.value = res.data.data || res.data;
        } else {
            const res: any = await api.get('/budidaya/water-qualities', { params: { cycle_id: selectedCycleId.value } });
            waterLogs.value = res.data.data || res.data;
        }
    } catch (error) {
        console.error('Fetch logs error:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchInitialData);
watch([selectedCycleId, activeTab], fetchLogs);

const handleSaveMonitoring = async () => {
    if (!selectedCycleId.value) return;
    try {
        const form = activeTab.value === 'feed' ? {
            cycle_id: selectedCycleId.value,
            date: monitoringForm.value.date,
            feed_product_id: monitoringForm.value.feed_id,
            feed_quantity: monitoringForm.value.feed_quantity,
            mortality: monitoringForm.value.mortality_count,
            average_weight: monitoringForm.value.average_weight_sampling,
            notes: monitoringForm.value.notes
        } : {
            ...waterForm.value,
            cycle_id: selectedCycleId.value
        };
        
        const endpoint = activeTab.value === 'feed' ? '/budidaya/monitorings' : '/budidaya/water-qualities';
        
        await api.post(endpoint, form);
        
        showModal.value = false;
        fetchLogs();
    } catch (error: any) {
        console.error('Save monitoring error:', error);
        const errorMsg = error.response?.data?.message || 'Gagal menyimpan data harian.';
        const validationDetail = error.response?.data?.errors ? '\n' + Object.values(error.response.data.errors).flat().join('\n') : '';
        alert(`${errorMsg}${validationDetail}`);
    }
};

const handleDeleteLog = async (id: string) => {
    if (!confirm('Hapus log ini?')) return;
    try {
        const endpoint = activeTab.value === 'feed' ? '/budidaya/monitorings' : '/budidaya/water-qualities';
        await api.delete(`${endpoint}/${id}`);
        fetchLogs();
    } catch (error) {
        alert('Gagal menghapus log');
    }
};

const selectedCycleName = computed(() => {
    return activeCycles.value.find(c => c.id === selectedCycleId.value)?.name || 'Pilih siklus';
});

// Deteksi mortalitas tinggi (> 5 ekor dalam satu hari sebagai threshold sederhana)
const isMortalityHigh = (count: number) => count > 5;

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('id-ID', { 
        day: '2-digit', month: 'short', year: 'numeric' 
    });
};

</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-end gap-4">
      <button @click="showModal = true" class="h-10 px-5 bg-emerald-600 text-white rounded-lg font-medium text-sm flex items-center justify-center gap-2 hover:bg-emerald-700 transition-colors shadow-sm">
        <Plus :size="18" />
        Input data harian
      </button>
    </div>

    <!-- Cycle Selector & Tabs -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex gap-1 p-1 bg-slate-100 rounded-xl w-fit border border-slate-200">
            <button 
                @click="activeTab = 'feed'"
                :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'feed' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
            >
                <Utensils :size="16" />
                Pakan & pertumbuhan
            </button>
            <button 
                @click="activeTab = 'water'"
                :class="['flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-medium transition-all duration-200', activeTab === 'water' ? 'bg-white text-emerald-600 shadow-sm border border-emerald-100' : 'text-slate-500 hover:text-slate-700']"
            >
                <Droplets :size="16" />
                Kualitas air
            </button>
        </div>

        <!-- Cycle Selector -->
        <div class="relative w-full md:w-64">
            <select v-model="selectedCycleId" class="w-full appearance-none px-4 py-2.5 bg-white border border-emerald-200 rounded-lg text-sm font-medium text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all cursor-pointer">
                <option value="" disabled>Pilih siklus aktif</option>
                <option v-for="c in activeCycles" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-emerald-400 pointer-events-none" :size="16" />
        </div>
    </div>

    <!-- Alert jika tidak ada siklus aktif -->
    <div v-if="!isLoading && activeCycles.length === 0" class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-center gap-3">
        <AlertTriangle class="text-amber-500 shrink-0" :size="18" />
        <div>
            <p class="text-sm font-semibold text-amber-700">Tidak ada siklus aktif</p>
            <p class="text-xs text-amber-600 mt-0.5">Buat siklus baru terlebih dahulu sebelum mencatat monitoring harian.</p>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden min-h-[400px] flex flex-col relative">
        <!-- Loading overlay -->
        <div v-if="isLoading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
            <Loader2 class="text-emerald-500 animate-spin mb-3" :size="36" />
            <p class="font-medium text-slate-400 text-sm">Memuat data monitoring...</p>
        </div>

        <!-- Empty: pilih siklus -->
        <div v-if="!selectedCycleId" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4">
                <ClipboardList :size="28" class="text-slate-200" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Pilih siklus</h3>
            <p class="text-slate-400 mt-1.5 text-sm max-w-xs">Pilih salah satu siklus aktif untuk mengelola data monitoring harian.</p>
        </div>

        <!-- Empty: belum ada catatan pakan -->
        <div v-else-if="activeTab === 'feed' && monitoringLogs.length === 0 && !isLoading" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4 text-slate-200">
                <Utensils :size="28" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Belum ada catatan pakan</h3>
            <p class="text-slate-400 mt-1.5 text-sm">Mulai catat pemberian pakan hari ini untuk siklus <b>{{ selectedCycleName }}</b>.</p>
            <button @click="showModal = true" class="mt-4 h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors">
              Input data harian
            </button>
        </div>

        <!-- Empty: belum ada data air -->
        <div v-else-if="activeTab === 'water' && waterLogs.length === 0 && !isLoading" class="p-16 text-center flex flex-col items-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4 text-slate-200">
                <Droplets :size="28" />
            </div>
            <h3 class="text-base font-semibold text-slate-700">Belum ada data kualitas air</h3>
            <p class="text-slate-400 mt-1.5 text-sm">Kualitas air yang terjaga adalah kunci keberhasilan budidaya.</p>
            <button @click="showModal = true" class="mt-4 h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors">
              Input kualitas air
            </button>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-5 py-3 text-sm font-medium text-slate-500">Tanggal</th>
                        
                        <template v-if="activeTab === 'feed'">
                            <th class="px-5 py-3 text-sm font-medium text-slate-500">Jenis pakan</th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Jumlah <span class="text-slate-400 font-normal">(kg)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Mortalitas <span class="text-slate-400 font-normal">(ekor)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Rata-rata berat <span class="text-slate-400 font-normal">(gr)</span></th>
                        </template>

                        <template v-else>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">pH</th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Suhu <span class="text-slate-400 font-normal">(°C)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">DO <span class="text-slate-400 font-normal">(mg/L)</span></th>
                            <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Amonia <span class="text-slate-400 font-normal">(ppm)</span></th>
                        </template>

                        <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr 
                        v-for="log in (activeTab === 'feed' ? monitoringLogs : waterLogs)" 
                        :key="log.id"
                        class="group hover:bg-slate-50/70 transition-colors"
                    >
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <Calendar :size="13" class="text-slate-300 shrink-0" />
                                <span class="text-sm font-medium text-slate-700">{{ formatDate(log.date) }}</span>
                            </div>
                        </td>

                        <!-- Feed Data Cells -->
                        <template v-if="activeTab === 'feed'">
                            <td class="px-5 py-3 text-sm text-slate-600">{{ log.feed?.name || '-' }}</td>
                            <td class="px-5 py-3 text-right">
                                <span class="text-sm font-semibold text-slate-800 tabular-nums">{{ Number(log.feed_quantity).toFixed(1) }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <span 
                                  v-if="log.mortality_count > 0" 
                                  :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium border', isMortalityHigh(log.mortality_count) ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-100']"
                                >
                                    <AlertTriangle v-if="isMortalityHigh(log.mortality_count)" :size="11" />
                                    {{ log.mortality_count }} ekor
                                </span>
                                <span v-else class="text-slate-300 text-sm">—</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <span class="text-sm font-medium text-slate-700 tabular-nums">
                                  {{ log.average_weight_sampling ? Number(log.average_weight_sampling).toFixed(2) + ' gr' : '—' }}
                                </span>
                            </td>
                        </template>

                        <!-- Water Data Cells -->
                        <template v-else>
                            <td class="px-5 py-3 text-right text-sm font-medium text-slate-700 tabular-nums">{{ Number(log.ph).toFixed(2) }}</td>
                            <td class="px-5 py-3 text-right text-sm font-medium text-slate-700 tabular-nums">{{ Number(log.temperature).toFixed(1) }}°</td>
                            <td class="px-5 py-3 text-right text-sm font-medium text-blue-600 tabular-nums">{{ Number(log.dissolved_oxygen).toFixed(2) }}</td>
                            <td class="px-5 py-3 text-right text-sm font-medium text-slate-700 tabular-nums">{{ Number(log.ammonia).toFixed(3) }}</td>
                        </template>

                        <td class="px-5 py-3 text-right">
                            <button @click="handleDeleteLog(log.id)" class="p-2 text-slate-300 hover:text-rose-500 hover:bg-rose-50 rounded-lg transition-all opacity-0 group-hover:opacity-100">
                                <Trash2 :size="14" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Input Modal -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-300">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div :class="['w-10 h-10 rounded-xl flex items-center justify-center', activeTab === 'feed' ? 'bg-emerald-100 text-emerald-600' : 'bg-blue-100 text-blue-600']">
                        <Utensils v-if="activeTab === 'feed'" :size="20" />
                        <Droplets v-else :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">
                          Log {{ activeTab === 'feed' ? 'pakan & pertumbuhan' : 'kualitas air' }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Siklus: {{ selectedCycleName }}</p>
                    </div>
                </div>
                <button @click="showModal = false" class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">✕</button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-6 space-y-4">
                <!-- Pilih siklus jika belum dipilih -->
                <div v-if="!selectedCycleId" class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                    <p class="text-xs font-medium text-amber-700">Pilih siklus terlebih dahulu dari halaman utama.</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Tanggal logging</label>
                        <input v-model="(activeTab === 'feed' ? monitoringForm : waterForm).date" type="date" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" />
                    </div>

                    <!-- Feed Form -->
                    <template v-if="activeTab === 'feed'">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Jenis pakan</label>
                            <select v-model="monitoringForm.feed_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm">
                                <option value="">Pilih pakan</option>
                                <option v-for="p in feedProducts" :key="p.id" :value="p.id">{{ p.name }} (Stok: {{ p.current_stock }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Jumlah pakan <span class="text-slate-400 font-normal">(kg)</span></label>
                            <input v-model="monitoringForm.feed_quantity" type="number" step="0.1" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0,0" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5 text-rose-600">Mortalitas <span class="font-normal text-slate-400">(ekor)</span></label>
                            <input v-model="monitoringForm.mortality_count" type="number" class="w-full px-4 py-2.5 bg-slate-50 border border-rose-200 rounded-lg focus:bg-white focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-500/10 transition-all text-sm" placeholder="0" />
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">
                              Rata-rata berat sampling <span class="text-slate-400 font-normal">(gr) — opsional</span>
                            </label>
                            <input v-model="monitoringForm.average_weight_sampling" type="number" step="0.01" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm" placeholder="0,00" />
                        </div>
                    </template>

                    <!-- Water Form -->
                    <template v-else>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">pH</label>
                            <input v-model="waterForm.ph" type="number" step="0.1" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/10 transition-all text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Suhu <span class="text-slate-400 font-normal">(°C)</span></label>
                            <input v-model="waterForm.temperature" type="number" step="0.1" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/10 transition-all text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">DO <span class="text-slate-400 font-normal">(mg/L)</span></label>
                            <input v-model="waterForm.dissolved_oxygen" type="number" step="0.1" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/10 transition-all text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-600 mb-1.5">Amonia <span class="text-slate-400 font-normal">(ppm)</span></label>
                            <input v-model="waterForm.ammonia" type="number" step="0.01" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/10 transition-all text-sm" />
                        </div>
                    </template>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Catatan tambahan <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <textarea v-model="(activeTab === 'feed' ? monitoringForm : waterForm).notes" rows="2" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all text-sm placeholder:text-slate-300 resize-none" placeholder="Catat kondisi luar biasa (misal: pemberian obat, ganti air)..."></textarea>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button @click="showModal = false" class="h-10 px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center">
                  Batal
                </button>
                <button 
                    @click="handleSaveMonitoring" 
                    :disabled="!selectedCycleId"
                    class="h-10 px-6 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all shadow-sm flex items-center justify-center gap-2 disabled:opacity-70"
                >
                    <span>Simpan log harian</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
