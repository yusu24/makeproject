<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, User, Phone, X, Check, AlertCircle, Clock, ArrowUpRight } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const employees = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const editingId = ref<string | null>(null);
const saving = ref(false);
const error = ref('');

const form = ref({
  name: '',
  role: 'staff',
  phone: '',
  email: '',
  base_salary: 0,
  commission_percent: 10,
  is_active: true,
});

const fetchEmployees = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/employees`, getAuthHeaders());
    employees.value = res.data.data ?? [];
  } catch { employees.value = []; } finally { loading.value = false; }
};

onMounted(fetchEmployees);

const openModal = (emp?: any) => {
  if (emp) {
    editingId.value = emp.id;
    form.value = { ...emp };
  } else {
    editingId.value = null;
    form.value = { name: '', role: 'staff', phone: '', email: '', base_salary: 0, commission_percent: 10, is_active: true };
  }
  error.value = '';
  showModal.value = true;
};

const saveEmployee = async () => {
  if (!form.value.name) { error.value = 'Nama pegawai wajib diisi'; return; }
  saving.value = true;
  try {
    if (editingId.value) {
      await axios.put(`${API_BASE}/jasa/employees/${editingId.value}`, form.value, getAuthHeaders());
    } else {
      await axios.post(`${API_BASE}/jasa/employees`, form.value, getAuthHeaders());
    }
    showModal.value = false;
    await fetchEmployees();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan data';
  } finally { saving.value = false; }
};

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Pegawai & tim <User class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Kelola kolaborator, struktur gaji, dan performa tim</p>
      </div>
      <button @click="openModal()" class="btn-primary gap-2 px-6">
        <Plus :size="18" /> Tambah pegawai
      </button>
    </div>

    <!-- Employee Cards -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="i in 3" :key="i" class="bg-white rounded-2xl p-6 border border-slate-100 animate-pulse h-64"></div>
    </div>
    <div v-else-if="!employees.length" class="bg-white rounded-2xl border border-slate-100 p-12 text-center text-slate-400">
       <User :size="40" class="mx-auto mb-3 opacity-20" />
       <p>Belum ada data pegawai.</p>
    </div>
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
      <div v-for="emp in employees" :key="emp.id" class="group relative bg-white rounded-[2.5rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 hover:-translate-y-1 overflow-hidden">
        <!-- Background Gradient Decor -->
        <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-violet-500/5 group-hover:scale-150 transition-transform duration-700"></div>
        
        <div v-if="!emp.is_active" class="absolute top-6 right-6">
            <span class="premium-badge premium-badge-rose">Nonaktif</span>
        </div>

        <div class="flex items-center gap-5 mb-8 relative z-10">
          <div class="w-16 h-16 rounded-3xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center text-white font-medium text-2xl shadow-xl shadow-violet-600/20 transform group-hover:rotate-6 transition-transform">
            {{ emp.name.charAt(0) }}
          </div>
          <div>
            <h3 class="text-lg font-medium text-slate-900 tracking-tight leading-tight">{{ emp.name }}</h3>
            <span class="premium-badge premium-badge-violet mt-1.5">{{ emp.role }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 mb-8 relative z-10">
          <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-2xl group/item hover:bg-white hover:shadow-sm transition-all border border-transparent hover:border-slate-100">
            <div class="w-8 h-8 rounded-xl bg-white flex items-center justify-center text-slate-400 group-hover/item:text-violet-600 shadow-sm">
                <Phone :size="14" />
            </div>
            <span class="text-xs font-medium text-slate-600">{{ emp.phone || '—' }}</span>
          </div>
          
          <div class="flex items-center gap-4">
              <div class="flex-1 p-4 bg-slate-50 rounded-2xl border border-transparent hover:border-slate-100 transition-all">
                  <p class="text-[9px] font-medium text-slate-400 mb-1">Gaji pokok</p>
                  <p class="text-sm font-medium text-slate-900">{{ formatCurrency(emp.base_salary) }}</p>
              </div>
              <div class="flex-1 p-4 bg-slate-50 rounded-2xl border border-transparent hover:border-slate-100 transition-all">
                  <p class="text-[9px] font-medium text-slate-400 mb-1">Komisi</p>
                  <p class="text-sm font-medium text-violet-600">{{ emp.commission_percent }}%</p>
              </div>
          </div>
        </div>

        <div class="flex items-center justify-between pt-6 border-t border-slate-50 relative z-10">
          <button @click="openModal(emp)" class="text-[10px] font-medium text-slate-900 hover:text-violet-600 flex items-center gap-2 transition-colors">
            Edit profil <ArrowUpRight :size="12" />
          </button>
          <div class="flex gap-2">
            <button class="w-10 h-10 rounded-xl bg-slate-50 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600 transition-all flex items-center justify-center shadow-sm" title="Riwayat Komisi">
                <Clock :size="18" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">{{ editingId ? 'Edit' : 'Tambah' }} pegawai</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18" /></button>
          </div>

          <div class="p-6 space-y-4">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 text-rose-700 text-sm flex gap-2"><AlertCircle :size="16" /> {{ error }}</div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama lengkap <span class="text-rose-500">*</span></label>
              <input v-model="form.name" type="text" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" placeholder="Nama pegawai" />
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jabatan/role</label>
                <select v-model="form.role" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg">
                  <option value="owner">Owner</option>
                  <option value="manager">Manager</option>
                  <option value="staff">Staff</option>
                  <option value="technician">Teknisi</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Telepon</label>
                <input v-model="form.phone" type="text" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
              </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Gaji pokok (Rp)</label>
                <input v-model="form.base_salary" type="number" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg text-right" />
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Persen komisi (%)</label>
                <input v-model="form.commission_percent" type="number" step="0.1" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg text-right" />
              </div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer pt-2">
              <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded accent-violet-600" />
              <span class="text-sm font-medium text-slate-700">Pegawai aktif</span>
            </label>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
            <button @click="saveEmployee" :disabled="saving" class="btn-primary">
              <Check :size="18" /> <span>{{ saving ? 'Menyimpan...' : 'Simpan data' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
