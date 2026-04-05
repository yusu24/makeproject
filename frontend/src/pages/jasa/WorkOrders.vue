<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, Wrench, Clock, AlertCircle, User, X, Check, MoreVertical } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const workOrders = ref<any[]>([]);
const employees = ref<any[]>([]);
const customers = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const saving = ref(false);
const error = ref('');
const currentPage = ref(1);
const totalPages = ref(1);

const form = ref({
  customer_id: '',
  employee_id: '',
  title: '',
  description: '',
  estimated_completion: '',
  technician_notes: '',
});

const statusOptions = [
  { value: 'pending', label: 'Menunggu', color: 'bg-amber-100 text-amber-700' },
  { value: 'in_progress', label: 'Dikerjakan', color: 'bg-blue-100 text-blue-700' },
  { value: 'waiting_parts', label: ' Tunggu Suku Cadang', color: 'bg-violet-100 text-violet-700' },
  { value: 'completed', label: 'Selesai', color: 'bg-emerald-100 text-emerald-700' },
  { value: 'canceled', label: 'Dibatalkan', color: 'bg-rose-100 text-rose-700' },
];

const fetchWorkOrders = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/work-orders`, { ...getAuthHeaders(), params: { page: currentPage.value } });
    workOrders.value = res.data.data ?? [];
    totalPages.value = res.data.last_page ?? 1;
  } catch { workOrders.value = []; } finally { loading.value = false; }
};

const fetchMasterData = async () => {
  const [custRes, empRes] = await Promise.all([
    axios.get(`${API_BASE}/jasa/customers`, getAuthHeaders()),
    axios.get(`${API_BASE}/jasa/employees`, { ...getAuthHeaders(), params: { active_only: true } }),
  ]);
  customers.value = custRes.data.data ?? [];
  employees.value = empRes.data.data ?? [];
};

onMounted(() => { fetchWorkOrders(); fetchMasterData(); });

const openModal = () => {
  form.value = { customer_id: '', employee_id: '', title: '', description: '', estimated_completion: '', technician_notes: '' };
  error.value = '';
  showModal.value = true;
};

const saveWO = async () => {
  if (!form.value.customer_id || !form.value.title) {
    error.value = 'Pelanggan dan judul pekerjaan wajib diisi';
    return;
  }
  saving.value = true;
  try {
    await axios.post(`${API_BASE}/jasa/work-orders`, form.value, getAuthHeaders());
    showModal.value = false;
    await fetchWorkOrders();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan work order';
  } finally { saving.value = false; }
};

const updateStatus = async (id: string, status: string, progress: number) => {
  try {
    await axios.put(`${API_BASE}/jasa/work-orders/${id}`, { status, progress_percent: progress }, getAuthHeaders());
    await fetchWorkOrders();
  } catch (e: any) { alert(e.response?.data?.message ?? 'Gagal mengubah status'); }
};

const getStatusConfig = (val: string) => statusOptions.find(o => o.value === val) ?? statusOptions[0];
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Work orders <Wrench class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Lacak progres teknis dan penugasan tim secara komprehensif</p>
      </div>
      <button @click="openModal" class="btn-primary">
        <Plus :size="18" /> <span>Buat work order</span>
      </button>
    </div>

    <!-- Grid View for Work Orders -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="i in 6" :key="i" class="bg-white rounded-2xl p-5 border border-slate-100 animate-pulse h-48"></div>
    </div>
    <div v-else-if="!workOrders.length" class="bg-white rounded-2xl border border-slate-100 p-12 text-center">
      <Wrench :size="40" class="mx-auto text-slate-200 mb-3" />
      <p class="text-slate-400 text-sm">Belum ada work order aktif.</p>
    </div>
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
      <div v-for="wo in workOrders" :key="wo.id" class="group relative bg-white rounded-[2.5rem] border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 hover:-translate-y-1 overflow-hidden flex flex-col">
        <!-- Background Gradient Decor -->
        <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-violet-500/5 group-hover:scale-150 transition-transform duration-700"></div>

        <div class="p-8 flex-1 relative z-10">
          <div class="flex items-start justify-between mb-6">
            <span class="text-[10px] font-medium text-violet-600 bg-violet-50 px-3 py-1 rounded-lg">{{ wo.wo_number }}</span>
            <span :class="['premium-badge', 
                wo.status === 'completed' ? 'premium-badge-emerald' : 
                wo.status === 'in_progress' ? 'premium-badge-blue' : 
                wo.status === 'pending' ? 'premium-badge-amber' : 'premium-badge-rose']">
              {{ getStatusConfig(wo.status)?.label }}
            </span>
          </div>
          <h3 class="text-lg font-medium text-slate-900 tracking-tight leading-tight mb-2 group-hover:text-violet-600 transition-colors">{{ wo.title }}</h3>
          <p class="text-xs text-slate-500 line-clamp-2 mb-6 font-normal leading-relaxed">{{ wo.description || 'Tidak ada deskripsi pekerjaan' }}</p>

          <div class="grid grid-cols-1 gap-3 border-t border-slate-50 pt-6">
            <div class="flex items-center gap-3 text-xs font-medium text-slate-600">
              <div class="w-8 h-8 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400">
                  <User :size="14" />
              </div>
              {{ wo.customer?.name }}
            </div>
            <div class="flex items-center gap-3 text-xs font-medium text-slate-600">
              <div class="w-8 h-8 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400">
                  <Wrench :size="14" />
              </div>
              {{ wo.employee?.name ?? 'Belum ada teknisi' }}
            </div>
            <div class="flex items-center gap-3 text-xs font-medium text-slate-400">
              <div class="w-8 h-8 rounded-xl bg-slate-50 flex items-center justify-center">
                  <Clock :size="14" />
              </div>
              Est: {{ wo.estimated_completion ? new Date(wo.estimated_completion).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }) : '—' }}
            </div>
          </div>
        </div>

        <!-- Progress bar section -->
        <div class="px-8 pb-8 relative z-10">
          <div class="flex items-center justify-between text-[10px] font-medium text-slate-400 mb-2">
            <span>Progress pekerjaan</span>
            <span class="text-slate-900">{{ wo.progress_percent }}%</span>
          </div>
          <div class="w-full bg-slate-50 rounded-full h-2 overflow-hidden border border-white shadow-inner">
            <div :class="['h-full transition-all duration-1000 ease-out relative', wo.status === 'completed' ? 'bg-gradient-to-r from-emerald-400 to-emerald-600' : 'bg-gradient-to-r from-violet-400 to-violet-600']" :style="{ width: wo.progress_percent + '%' }">
                <div class="absolute inset-0 bg-white/20 animate-pulse"></div>
            </div>
          </div>
        </div>

        <!-- Actions footer -->
        <div class="px-6 py-4 bg-slate-50/50 backdrop-blur-sm border-t border-slate-100 flex items-center justify-between relative z-10">
          <div class="flex gap-2">
            <button v-if="wo.status === 'pending'" @click="updateStatus(wo.id, 'in_progress', 25)" class="px-4 py-2 text-[10px] font-medium bg-white text-slate-900 border border-white shadow-sm rounded-xl hover:bg-violet-600 hover:text-white transition-all">Mulai</button>
            <button v-if="wo.status === 'in_progress'" @click="updateStatus(wo.id, 'completed', 100)" class="px-4 py-2 text-[10px] font-medium bg-slate-900 text-white shadow-lg shadow-slate-900/10 rounded-xl hover:scale-105 active:scale-95 transition-all">Selesaikan</button>
          </div>
          <button class="w-10 h-10 rounded-xl bg-white text-slate-400 hover:text-slate-900 transition-colors flex items-center justify-center shadow-sm">
              <MoreVertical :size="18" />
          </button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">Buat work order baru</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors"><X :size="18" /></button>
          </div>

          <div class="p-6 space-y-4">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 text-rose-700 text-sm flex gap-2"><AlertCircle :size="16" /> {{ error }}</div>

            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Pelanggan <span class="text-rose-500">*</span></label>
              <select v-model="form.customer_id" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg">
                <option value="">Pilih pelanggan</option>
                <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Judul pekerjaan <span class="text-rose-500">*</span></label>
              <input v-model="form.title" type="text" placeholder="Contoh: perbaikan AC bocor" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Teknisi / penanggung jawab</label>
              <select v-model="form.employee_id" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg">
                <option value="">Pilih pegawai</option>
                <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Estimasi selesai</label>
                <input v-model="form.estimated_completion" type="date" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi masalah/pekerjaan</label>
              <textarea v-model="form.description" rows="3" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg resize-none" placeholder="Detail pekerjaan..."></textarea>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
            <button @click="saveWO" :disabled="saving" class="btn-primary">
              <Check :size="18" /> <span>{{ saving ? 'Menyimpan...' : 'Simpan data' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
