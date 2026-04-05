<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import { Plus, Wallet, TrendingDown, X, Check, AlertCircle, Loader2 } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const expenses = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const saving = ref(false);
const error = ref('');
const currentPage = ref(1);
const totalPages = ref(1);

const form = ref({
  category: 'operasional',
  description: '',
  amount: 0,
  expense_date: new Date().toISOString().split('T')[0],
  payment_method: 'cash',
  notes: '',
});

const categoryOptions = [
  { value: 'operasional', label: 'Operasional' },
  { value: 'gaji', label: 'Gaji & Upah' },
  { value: 'alat', label: 'Alat & Bahan' },
  { value: 'lainnya', label: 'Lain-lain' },
];

const fetchExpenses = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/expenses`, { ...getAuthHeaders(), params: { page: currentPage.value } });
    expenses.value = res.data.data ?? [];
    totalPages.value = res.data.last_page ?? 1;
  } catch { expenses.value = []; } finally { loading.value = false; }
};

onMounted(fetchExpenses);

const openModal = () => {
  form.value = { category: 'operasional', description: '', amount: 0, expense_date: new Date().toISOString().split('T')[0], payment_method: 'cash', notes: '' };
  error.value = '';
  showModal.value = true;
};

const saveExpense = async () => {
  if (!form.value.description || !form.value.amount) {
    error.value = 'Deskripsi dan jumlah wajib diisi';
    return;
  }
  saving.value = true;
  try {
    await axios.post(`${API_BASE}/jasa/expenses`, form.value, getAuthHeaders());
    showModal.value = false;
    await fetchExpenses();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan pengeluaran';
  } finally { saving.value = false; }
};

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');

const totalExpensesThisMonth = computed(() =>
  expenses.value.reduce((sum, e) => sum + e.amount, 0)
);
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Arus kas & keuangan <Wallet class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Pantau performa finansial, pengeluaran, dan dokumentasi laba rugi</p>
      </div>
      <button @click="openModal" class="btn-primary">
        <Plus :size="18" /> <span>Catat pengeluaran</span>
      </button>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="group relative bg-white rounded-[2rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 overflow-hidden">
        <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-rose-500/5 group-hover:scale-150 transition-transform duration-700"></div>
        <div class="flex items-start justify-between relative z-10">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center bg-gradient-to-br from-rose-500 to-orange-600 shadow-lg shadow-rose-500/20">
                <TrendingDown class="text-white" :size="20" />
            </div>
            <div class="bg-rose-50 text-rose-600 text-[10px] font-medium px-3 py-1.5 rounded-full tracking-tighter capitalize">Expense</div>
        </div>
        <div class="mt-8 relative z-10">
            <p class="premium-subtitle mb-1">Pengeluaran bulan ini</p>
            <p class="text-3xl font-medium text-slate-900 tracking-tight">{{ formatCurrency(totalExpensesThisMonth) }}</p>
        </div>
      </div>
    </div>

    <!-- Expense Table -->
    <div class="premium-table-container">
      <div v-if="loading" class="p-20 text-center">
        <Loader2 class="mx-auto text-violet-500 animate-spin mb-4" :size="32" />
        <p class="caption">Audit laporan keuangan...</p>
      </div>
      <div v-else-if="!expenses.length" class="p-20 text-center text-slate-400">
        <div class="w-20 h-20 bg-slate-50 rounded-3xl flex items-center justify-center mx-auto mb-6 transform rotate-12">
            <Wallet :size="32" class="text-slate-200" />
        </div>
        <p class="caption">Belum ada catatan pengeluaran</p>
      </div>
      <table v-else class="premium-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Kategori</th>
            <th>Deskripsi</th>
            <th class="text-right">Jumlah</th>
            <th>Metode pembayaran</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="ex in expenses" :key="ex.id" class="hover:bg-slate-50/50 group animate-in slide-in-bottom duration-500">
            <td class="font-medium text-slate-600 leading-tight">
                {{ ex.expense_date }}
            </td>
            <td>
              <span class="premium-badge premium-badge-rose">
                {{ ex.category }}
              </span>
            </td>
            <td class="font-medium text-slate-800">{{ ex.description }}</td>
            <td class="text-right font-medium text-rose-600">-{{ formatCurrency(ex.amount) }}</td>
            <td>
                <span class="text-[10px] font-medium capitalize text-slate-400 bg-slate-50 px-3 py-1 rounded-lg">
                    {{ ex.payment_method }}
                </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">Catat pengeluaran baru</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18" /></button>
          </div>
          <div class="p-6 space-y-4">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 text-rose-700 text-sm flex gap-2"><AlertCircle :size="16" /> {{ error }}</div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategori</label>
              <select v-model="form.category" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg">
                <option v-for="opt in categoryOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi <span class="text-rose-500">*</span></label>
              <input v-model="form.description" type="text" placeholder="Contoh: Pembelian Sparepart AC" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah (Rp) <span class="text-rose-500">*</span></label>
                <input v-model="form.amount" type="number" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg text-right" />
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal</label>
                <input v-model="form.expense_date" type="date" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg" />
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Metode bayar</label>
              <div class="flex gap-2">
                <button v-for="m in ['cash', 'transfer']" :key="m" @click="form.payment_method = m" :class="['px-4 py-2 text-xs font-medium rounded-lg border capitalize', form.payment_method === m ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-500 border-slate-200']">{{ m }}</button>
              </div>
            </div>
          </div>
          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
            <button @click="saveExpense" :disabled="saving" class="btn-primary">
              <Check :size="18" /> <span>{{ saving ? 'Menyimpan...' : 'Simpan data' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
