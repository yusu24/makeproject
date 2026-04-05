<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Search, User, Phone, Mail, Pencil, Trash2, X, Check, AlertCircle, ChevronLeft, ChevronRight, UserPlus, Loader2 } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const customers = ref<any[]>([]);
const loading = ref(false);
const search = ref('');
const showModal = ref(false);
const editingId = ref<string | null>(null);
const saving = ref(false);
const error = ref('');
const currentPage = ref(1);
const totalPages = ref(1);

const form = ref({
  name: '',
  email: '',
  phone: '',
  address: '',
  notes: '',
});

const fetchCustomers = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/customers`, {
      ...getAuthHeaders(),
      params: { page: currentPage.value, search: search.value }
    });
    customers.value = res.data.data ?? [];
    totalPages.value = res.data.last_page ?? 1;
  } catch { customers.value = []; } finally { loading.value = false; }
};

onMounted(fetchCustomers);

const openModal = (cust?: any) => {
  if (cust) {
    editingId.value = cust.id;
    form.value = { name: cust.name, email: cust.email ?? '', phone: cust.phone ?? '', address: cust.address ?? '', notes: cust.notes ?? '' };
  } else {
    editingId.value = null;
    form.value = { name: '', email: '', phone: '', address: '', notes: '' };
  }
  error.value = '';
  showModal.value = true;
};

const saveCustomer = async () => {
  if (!form.value.name) { error.value = 'Nama pelanggan wajib diisi'; return; }
  saving.value = true;
  try {
    if (editingId.value) {
      await axios.put(`${API_BASE}/jasa/customers/${editingId.value}`, form.value, getAuthHeaders());
    } else {
      await axios.post(`${API_BASE}/jasa/customers`, form.value, getAuthHeaders());
    }
    showModal.value = false;
    await fetchCustomers();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan data';
  } finally { saving.value = false; }
};

const deleteCustomer = async (id: string) => {
  if (!confirm('Hapus data pelanggan ini?')) return;
  try {
    await axios.delete(`${API_BASE}/jasa/customers/${id}`, getAuthHeaders());
    await fetchCustomers();
  } catch (e: any) { alert(e.response?.data?.message ?? 'Gagal menghapus data'); }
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
          Database pelanggan <User class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Kelola data, riwayat transaksi, dan loyalitas pelanggan</p>
      </div>
      <button @click="openModal()" class="btn-primary">
        <UserPlus :size="18" /> <span>Tambah pelanggan</span>
      </button>
    </div>

    <!-- Search Bar -->
    <div class="relative group max-w-xl">
      <Search :size="18" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-violet-500 transition-colors" />
      <input
        v-model="search"
        type="text"
        placeholder="Cari nama, email, atau telepon..."
        @input="currentPage = 1; fetchCustomers()"
        class="w-full pl-12 pr-6 py-3.5 bg-white border border-white shadow-sm rounded-2xl text-sm font-medium focus:ring-4 focus:ring-violet-500/10 focus:border-violet-200 transition-all"
      />
    </div>

    <!-- Table -->
    <div class="premium-table-container">
      <div v-if="loading" class="p-20 text-center">
        <Loader2 class="mx-auto text-violet-500 animate-spin mb-4" :size="32" />
        <p class="text-sm font-medium text-slate-400">Sinkronisasi pelanggan...</p>
      </div>
      <div v-else-if="!customers.length" class="p-20 text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-3xl flex items-center justify-center mx-auto mb-6 transform rotate-12">
            <User :size="40" class="text-slate-200" />
        </div>
        <p class="text-sm font-medium text-slate-400">Data pelanggan tidak ditemukan</p>
      </div>
      <table v-else class="premium-table">
        <thead>
          <tr>
            <th>Identitas pelanggan</th>
            <th>Alamat</th>
            <th class="text-right">Loyalitas</th>
            <th class="text-right">Total belanja</th>
            <th class="text-right">Kontrol</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="c in customers" :key="c.id" class="hover:bg-slate-50/50 group animate-in slide-in-bottom duration-500">
            <td>
              <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-violet-50 group-hover:text-violet-600 transition-colors">
                  <User :size="20" />
                </div>
                <div>
                  <p class="font-medium text-slate-900 tracking-tight leading-tight">{{ c.name }}</p>
                  <div class="flex items-center gap-2 mt-1">
                    <p class="text-[10px] font-medium text-slate-400 flex items-center gap-1"><Phone :size="10" /> {{ c.phone }}</p>
                    <span v-if="c.email" class="w-1 h-1 rounded-full bg-slate-200"></span>
                    <p class="text-[10px] font-medium text-slate-400 flex items-center gap-1" v-if="c.email"><Mail :size="10" /> {{ c.email }}</p>
                  </div>
                </div>
              </div>
            </td>
            <td class="text-slate-500 font-medium max-w-xs truncate">{{ c.address || '—' }}</td>
            <td class="text-right">
                <p class="font-medium text-slate-900">{{ c.total_transactions ?? 0 }}x</p>
                <p class="text-[9px] font-medium text-slate-400">Transaksi</p>
            </td>
            <td class="text-right">
                <p class="font-medium text-emerald-600">{{ formatCurrency(c.total_spent ?? 0) }}</p>
                <p class="text-[9px] font-medium text-emerald-400/50">Gross value</p>
            </td>
            <td class="text-right">
              <div class="flex items-center justify-end gap-2 opacity-40 group-hover:opacity-100 transition-opacity">
                <button @click="openModal(c)" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 hover:bg-violet-600 hover:text-white transition-all flex items-center justify-center">
                    <Pencil :size="14" />
                </button>
                <button @click="deleteCustomer(c.id)" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-600 hover:text-white transition-all flex items-center justify-center">
                    <Trash2 :size="14" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex items-center justify-between px-5 py-3 border-t border-slate-100">
        <p class="text-xs text-slate-400">Halaman {{ currentPage }} dari {{ totalPages }}</p>
        <div class="flex gap-2">
          <button @click="currentPage--; fetchCustomers()" :disabled="currentPage <= 1" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors"><ChevronLeft :size="16" /></button>
          <button @click="currentPage++; fetchCustomers()" :disabled="currentPage >= totalPages" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors"><ChevronRight :size="16" /></button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">{{ editingId ? 'Edit' : 'Tambah' }} pelanggan</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18" /></button>
          </div>

          <div class="p-6 space-y-4">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 text-rose-700 text-sm flex gap-2"><AlertCircle :size="16" /> {{ error }}</div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama lengkap <span class="text-rose-500">*</span></label>
              <input v-model="form.name" type="text" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">No. telepon</label>
                <input v-model="form.phone" type="text" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                <input v-model="form.email" type="email" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Alamat</label>
              <textarea v-model="form.address" rows="2" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg resize-none"></textarea>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan internal</label>
              <textarea v-model="form.notes" rows="2" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg resize-none"></textarea>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
            <button @click="saveCustomer" :disabled="saving" class="btn-primary">
              <Check :size="18" /> <span>{{ saving ? 'Menyimpan...' : 'Simpan data' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
