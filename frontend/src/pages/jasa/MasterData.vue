<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import { Plus, Pencil, Trash2, Tag, Briefcase, Search, AlertCircle, X, Check, Loader2 } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

// ---- State ----
const activeTab = ref<'services' | 'categories'>('services');
const services = ref<any[]>([]);
const categories = ref<any[]>([]);
const loading = ref(false);
const search = ref('');
const showModal = ref(false);
const editingItem = ref<any>(null);
const modalType = ref<'service' | 'category'>('service');
const saving = ref(false);
const error = ref('');

const serviceForm = ref({
  name: '', category_id: '', description: '', price: '', duration_minutes: 60, unit: 'pekerjaan', is_active: true
});

const categoryForm = ref({
  name: '', description: '', color: '#8b5cf6', is_active: true
});

// ---- Fetch ----
const fetchServices = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/services`, getAuthHeaders());
    services.value = res.data.data ?? [];
  } catch { services.value = []; } finally { loading.value = false; }
};

const fetchCategories = async () => {
  try {
    const res = await axios.get(`${API_BASE}/jasa/categories`, getAuthHeaders());
    categories.value = res.data.data ?? [];
  } catch { categories.value = []; }
};

onMounted(() => { fetchServices(); fetchCategories(); });

// ---- Filtered ----
const filteredServices = computed(() =>
  services.value.filter(s => s.name.toLowerCase().includes(search.value.toLowerCase()))
);

const filteredCategories = computed(() =>
  categories.value.filter(c => c.name.toLowerCase().includes(search.value.toLowerCase()))
);

// ---- Modal ----
const openModal = (type: 'service' | 'category', item?: any) => {
  modalType.value = type;
  editingItem.value = item ?? null;
  error.value = '';
  if (type === 'service') {
    serviceForm.value = item
      ? { name: item.name, category_id: item.category_id ?? '', description: item.description ?? '', price: item.price, duration_minutes: item.duration_minutes, unit: item.unit, is_active: item.is_active }
      : { name: '', category_id: '', description: '', price: '', duration_minutes: 60, unit: 'pekerjaan', is_active: true };
  } else {
    categoryForm.value = item
      ? { name: item.name, description: item.description ?? '', color: item.color ?? '#8b5cf6', is_active: item.is_active }
      : { name: '', description: '', color: '#8b5cf6', is_active: true };
  }
  showModal.value = true;
};

const closeModal = () => { showModal.value = false; editingItem.value = null; };

const saveItem = async () => {
  saving.value = true;
  error.value = '';
  try {
    if (modalType.value === 'service') {
      const payload = { ...serviceForm.value, price: parseFloat(serviceForm.value.price as any) };
      if (editingItem.value) {
        await axios.put(`${API_BASE}/jasa/services/${editingItem.value.id}`, payload, getAuthHeaders());
      } else {
        await axios.post(`${API_BASE}/jasa/services`, payload, getAuthHeaders());
      }
      await fetchServices();
    } else {
      if (editingItem.value) {
        await axios.put(`${API_BASE}/jasa/categories/${editingItem.value.id}`, categoryForm.value, getAuthHeaders());
      } else {
        await axios.post(`${API_BASE}/jasa/categories`, categoryForm.value, getAuthHeaders());
      }
      await fetchCategories();
    }
    closeModal();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan data';
  } finally {
    saving.value = false;
  }
};

const deleteItem = async (type: 'service' | 'category', id: string) => {
  if (!confirm('Yakin ingin menghapus data ini?')) return;
  try {
    if (type === 'service') {
      await axios.delete(`${API_BASE}/jasa/services/${id}`, getAuthHeaders());
      await fetchServices();
    } else {
      await axios.delete(`${API_BASE}/jasa/categories/${id}`, getAuthHeaders());
      await fetchCategories();
    }
  } catch (e: any) {
    alert(e.response?.data?.message ?? 'Gagal menghapus data');
  }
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
          Master data <Briefcase class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Konfigurasi layanan dan kategori operasional JasaPro</p>
      </div>
      <button
        @click="openModal(activeTab === 'services' ? 'service' : 'category')"
        class="btn-primary"
      >
        <Plus :size="18" />
        <span class="whitespace-nowrap">Tambah {{ activeTab === 'services' ? 'layanan' : 'kategori' }}</span>
      </button>
    </div>

    <!-- Tabs + Search Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="bg-white p-1 rounded-xl border border-slate-100 flex gap-1 w-fit">
        <button
          @click="activeTab = 'services'; search = ''"
          :class="['px-6 py-2 text-xs font-medium rounded-lg transition-all',
            activeTab === 'services' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-700 hover:bg-slate-50']"
        >
          Layanan ({{ services.length }})
        </button>
        <button
          @click="activeTab = 'categories'; search = ''"
          :class="['px-6 py-2 text-xs font-medium rounded-lg transition-all',
            activeTab === 'categories' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-700 hover:bg-slate-50']"
        >
          Kategori ({{ categories.length }})
        </button>
      </div>

      <div class="relative group">
        <Search :size="16" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-violet-500 transition-colors" />
        <input
          v-model="search"
          type="text"
          placeholder="Cari data..."
          class="pl-12 pr-6 py-3 bg-white border border-white shadow-sm rounded-2xl text-sm font-medium focus:ring-4 focus:ring-violet-500/10 focus:border-violet-200 transition-all w-full lg:w-72"
        />
      </div>
    </div>

      <!-- Services Table -->
      <div v-if="activeTab === 'services'" class="premium-table-container">
        <div v-if="loading" class="p-20 text-center">
            <Loader2 class="mx-auto text-violet-500 animate-spin mb-4" :size="32" />
            <p class="caption">Sinkronisasi layanan...</p>
        </div>
        <div v-else-if="!filteredServices.length" class="p-20 text-center">
            <div class="w-20 h-20 bg-slate-50 rounded-3xl flex items-center justify-center mx-auto mb-6 transform rotate-12">
                <Briefcase :size="40" class="text-slate-200" />
            </div>
            <p class="caption">Layanan tidak ditemukan</p>
        </div>
        <table v-else class="premium-table">
          <thead>
            <tr>
              <th>Nama layanan</th>
              <th>Kategori</th>
              <th class="text-right">Biaya standar</th>
              <th>Estimasi waktu</th>
              <th>Status</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="svc in filteredServices" :key="svc.id" class="hover:bg-slate-50/50 group animate-in slide-in-bottom duration-500">
              <td>
                <p class="font-medium text-slate-800">{{ svc.name }}</p>
                <p v-if="svc.description" class="text-[10px] font-normal text-slate-400 mt-0.5 line-clamp-1 truncate max-w-xs">{{ svc.description }}</p>
              </td>
              <td>
                <span v-if="svc.category" class="inline-flex items-center gap-2 text-[10px] font-medium px-3 py-1 rounded-full bg-slate-100 text-slate-600 border border-white">
                  <span class="w-1.5 h-1.5 rounded-full" :style="{ background: svc.category.color }"></span>
                  {{ svc.category.name }}
                </span>
                <span v-else class="text-[10px] font-normal text-slate-300 italic">Tanpa kategori</span>
              </td>
              <td class="text-right font-medium text-slate-900">{{ formatCurrency(svc.price) }}</td>
              <td class="font-medium text-slate-600">{{ svc.duration_minutes }} menit</td>
              <td>
                <span :class="['premium-badge', svc.is_active ? 'premium-badge-emerald' : 'premium-badge-rose opacity-50']">
                  {{ svc.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="text-right">
                <div class="flex items-center justify-end gap-2 opacity-50 group-hover:opacity-100 transition-opacity">
                  <button @click="openModal('service', svc)" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:bg-violet-600 hover:text-white transition-all flex items-center justify-center">
                    <Pencil :size="14" />
                  </button>
                  <button @click="deleteItem('service', svc.id)" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:bg-rose-600 hover:text-white transition-all flex items-center justify-center">
                    <Trash2 :size="14" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Categories Grid -->
      <div v-if="activeTab === 'categories'">
        <div v-if="!filteredCategories.length" class="text-center py-20 bg-white rounded-[2rem] border border-white shadow-sm">
          <Tag :size="40" class="mx-auto text-slate-200 mb-3" />
          <p class="caption">Belum ada kategori data.</p>
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="cat in filteredCategories"
            :key="cat.id"
            class="group relative bg-white rounded-[2rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 hover:-translate-y-1 overflow-hidden"
          >
            <!-- Background Shape -->
            <div :style="{ background: cat.color }" class="absolute -right-8 -top-8 w-24 h-24 rounded-full opacity-[0.05] group-hover:scale-150 transition-transform duration-700"></div>

            <div class="flex items-start justify-between relative z-10 mb-6">
              <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-slate-50 relative overflow-hidden">
                <div :style="{ background: cat.color }" class="absolute inset-0 opacity-[0.15]"></div>
                <Tag :size="20" :style="{ color: cat.color }" />
              </div>
              <div class="flex gap-2">
                <button @click="openModal('category', cat)" class="w-8 h-8 rounded-xl bg-slate-50 text-slate-400 hover:bg-violet-600 hover:text-white transition-all flex items-center justify-center">
                  <Pencil :size="14" />
                </button>
                <button @click="deleteItem('category', cat.id)" class="w-8 h-8 rounded-xl bg-slate-50 text-slate-400 hover:bg-rose-600 hover:text-white transition-all flex items-center justify-center">
                  <Trash2 :size="14" />
                </button>
              </div>
            </div>

            <div class="relative z-10">
                <h4 class="text-lg font-medium text-slate-900 tracking-tight">{{ cat.name }}</h4>
                <p class="text-[10px] font-normal text-slate-400 mt-1">{{ cat.services_count ?? 0 }} layanan terdaftar</p>
                <p v-if="cat.description" class="text-xs text-slate-500 mt-4 line-clamp-2 leading-relaxed">{{ cat.description }}</p>
                
                <div class="mt-8 pt-6 border-t border-slate-50 flex items-center justify-between">
                    <span :class="['premium-badge', cat.is_active ? 'premium-badge-emerald' : 'premium-badge-rose opacity-50']">
                    {{ cat.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <div class="h-1 w-10 rounded-full bg-slate-100 overflow-hidden">
                        <div :style="{ background: cat.color, width: '60%' }" class="h-full"></div>
                    </div>
                </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">
              {{ editingItem ? 'Edit' : 'Tambah' }} {{ modalType === 'service' ? 'layanan' : 'kategori' }}
            </h3>
            <button @click="closeModal" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
              <X :size="18" />
            </button>
          </div>

          <div class="p-6 space-y-4">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 flex items-center gap-2 text-rose-700 text-sm">
              <AlertCircle :size="16" /> {{ error }}
            </div>

            <!-- Service form -->
            <template v-if="modalType === 'service'">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama layanan</label>
                <input v-model="serviceForm.name" type="text" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400" placeholder="Contoh: service AC 1 PK" />
              </div>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
                  <select v-model="serviceForm.category_id" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400">
                    <option value="">Tanpa kategori</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Satuan</label>
                  <select v-model="serviceForm.unit" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400">
                    <option value="pekerjaan">Pekerjaan</option>
                    <option value="jam">Jam</option>
                    <option value="unit">Unit</option>
                    <option value="sesi">Sesi</option>
                  </select>
                </div>
              </div>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Harga <span class="text-slate-400 font-normal">(Rp)</span></label>
                  <input v-model="serviceForm.price" type="number" min="0" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400 text-right" placeholder="0" />
                </div>
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Durasi <span class="text-slate-400 font-normal">(menit)</span></label>
                  <input v-model="serviceForm.duration_minutes" type="number" min="1" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400 text-right" />
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea v-model="serviceForm.description" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400 resize-none" placeholder="Deskripsi singkat layanan..."></textarea>
              </div>
              <label class="flex items-center gap-2 cursor-pointer">
                <input v-model="serviceForm.is_active" type="checkbox" class="w-4 h-4 rounded accent-violet-600" />
                <span class="text-sm text-slate-700">Layanan aktif</span>
              </label>
            </template>

            <!-- Category form -->
            <template v-else>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama kategori</label>
                <input v-model="categoryForm.name" type="text" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400" placeholder="Contoh: service elektronik" />
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Warna</label>
                <div class="flex items-center gap-3">
                  <input v-model="categoryForm.color" type="color" class="w-10 h-10 rounded-lg border border-slate-200 cursor-pointer" />
                  <span class="text-sm text-slate-500">{{ categoryForm.color }}</span>
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea v-model="categoryForm.description" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500/30 focus:border-violet-400 resize-none" placeholder="Deskripsi kategori..."></textarea>
              </div>
              <label class="flex items-center gap-2 cursor-pointer">
                <input v-model="categoryForm.is_active" type="checkbox" class="w-4 h-4 rounded accent-violet-600" />
                <span class="text-sm text-slate-700">Kategori aktif</span>
              </label>
            </template>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="closeModal" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Batal</button>
            <button @click="saveItem" :disabled="saving" class="btn-primary">
              <Check :size="16" />
              <span>{{ saving ? 'Menyimpan...' : 'Simpan data' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
</template>
