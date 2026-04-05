<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, X, Play, CheckCheck, XCircle } from 'lucide-vue-next';

const workOrders = ref<any[]>([]);
const products = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const formData = ref<any>({});
const toast = ref('');
const toastType = ref<'success' | 'error'>('success');

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });
const showToast = (msg: string, type: 'success'|'error' = 'success') => { toast.value = msg; toastType.value = type; setTimeout(() => { toast.value = ''; }, 3500); };

const fetchWOs = async () => { const r = await api().get('/api/manufaktur/work-orders'); workOrders.value = r.data.data; };
const fetchProducts = async () => { const r = await api().get('/api/manufaktur/finished-products'); products.value = r.data.data; };

onMounted(async () => { loading.value = true; await Promise.all([fetchWOs(), fetchProducts()]); loading.value = false; });

const openCreate = () => { formData.value = { labor_cost: 0, overhead_cost: 0 }; showModal.value = true; };
const closeModal = () => { showModal.value = false; formData.value = {}; };

const createWO = async () => {
    try {
        await api().post('/api/manufaktur/work-orders', formData.value);
        await fetchWOs();
        showToast('Work order berhasil dibuat');
        closeModal();
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal membuat work order', 'error'); }
};

const processWO = async (id: string) => {
    try {
        await api().post(`/api/manufaktur/work-orders/${id}/process`);
        await fetchWOs();
        showToast('Work order mulai diproses, stok bahan baku dikurangi');
    } catch (e: any) { showToast(e.response?.data?.errors?.stock ?? e.response?.data?.message ?? 'Gagal memproses WO', 'error'); }
};

const completeWO = async (id: string) => {
    const qty = prompt('Jumlah produk yang berhasil diproduksi?');
    if (!qty) return;
    try {
        await api().post(`/api/manufaktur/work-orders/${id}/complete`, { produced_qty: parseFloat(qty) });
        await fetchWOs();
        showToast('Work order selesai, stok produk jadi bertambah');
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal menyelesaikan WO', 'error'); }
};

const cancelWO = async (id: string) => {
    if (!confirm('Batalkan work order ini?')) return;
    try {
        await api().post(`/api/manufaktur/work-orders/${id}/cancel`);
        await fetchWOs();
        showToast('Work order dibatalkan');
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal membatalkan', 'error'); }
};

const statusBadge: Record<string, string> = {
    draft: 'bg-slate-100 text-slate-600',
    in_progress: 'bg-blue-100 text-blue-700',
    completed: 'bg-emerald-100 text-emerald-700',
    canceled: 'bg-rose-100 text-rose-500',
};

const formatCurrency = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
const formatDate = (d: string) => d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="premium-title">Work order</h1>
        <p class="premium-subtitle">Buat dan kelola work order produksi</p>
      </div>
      <button @click="openCreate" class="btn-primary flex items-center gap-2 self-start sm:self-auto">
        <Plus :size="16" /> Buat work order
      </button>
    </div>

    <Transition name="fade">
      <div v-if="toast" :class="['fixed top-5 right-5 z-50 text-white text-sm px-4 py-3 rounded-xl shadow-lg', toastType === 'success' ? 'bg-emerald-600' : 'bg-rose-600']">{{ toast }}</div>
    </Transition>

    <div class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead>
            <tr>
              <th>Nomor WO</th><th>Produk</th><th>Target qty</th><th>Tgl due</th>
              <th>Biaya TK</th><th>Biaya overhead</th><th>Status</th><th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="8" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
            <tr v-else-if="workOrders.length === 0"><td colspan="8" class="text-center text-xs text-slate-400 py-8">Belum ada work order</td></tr>
            <tr v-for="wo in workOrders" :key="wo.id">
              <td class="font-mono font-medium text-xs text-blue-700">{{ wo.wo_number }}</td>
              <td class="font-medium">{{ wo.finished_product?.name }}</td>
              <td>{{ wo.target_qty }}</td>
              <td>{{ formatDate(wo.due_date) }}</td>
              <td>{{ formatCurrency(wo.labor_cost) }}</td>
              <td>{{ formatCurrency(wo.overhead_cost) }}</td>
              <td>
                <span :class="['text-[11px] font-semibold px-2.5 py-1 rounded-full', statusBadge[wo.status]]">
                  {{ wo.status === 'draft' ? 'Draft' : wo.status === 'in_progress' ? 'In progress' : wo.status === 'completed' ? 'Selesai' : 'Dibatalkan' }}
                </span>
              </td>
              <td>
                <div class="flex items-center gap-1">
                  <button v-if="wo.status === 'draft'" @click="processWO(wo.id)" class="p-1.5 text-blue-500 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition-colors" title="Proses WO"><Play :size="14"/></button>
                  <button v-if="wo.status === 'in_progress'" @click="completeWO(wo.id)" class="p-1.5 text-emerald-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors" title="Selesaikan"><CheckCheck :size="14"/></button>
                  <button v-if="['draft', 'in_progress'].includes(wo.status)" @click="cancelWO(wo.id)" class="p-1.5 text-rose-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Batalkan"><XCircle :size="14"/></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create WO Modal -->
    <Transition name="fade">
      <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md">
          <div class="flex items-center justify-between p-5 border-b border-slate-100">
            <h3 class="font-semibold text-slate-800">Buat work order baru</h3>
            <button @click="closeModal" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18"/></button>
          </div>
          <div class="p-5 space-y-4">
            <div>
              <label class="form-label">Produk *</label>
              <select v-model="formData.finished_product_id" class="form-input">
                <option value="">— Pilih produk jadi —</option>
                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="form-label">Target qty *</label><input v-model="formData.target_qty" class="form-input" type="number" min="0.001" step="0.001" /></div>
              <div><label class="form-label">Tgl due</label><input v-model="formData.due_date" class="form-input" type="date" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="form-label">Biaya tenaga kerja</label><input v-model="formData.labor_cost" class="form-input" type="number" min="0" /></div>
              <div><label class="form-label">Biaya overhead</label><input v-model="formData.overhead_cost" class="form-input" type="number" min="0" /></div>
            </div>
            <div><label class="form-label">Catatan</label><textarea v-model="formData.notes" class="form-input" rows="2"></textarea></div>
          </div>
          <div class="flex gap-2 p-5 pt-0">
            <button @click="closeModal" class="flex-1 py-2.5 border border-slate-200 text-slate-600 rounded-xl font-medium text-sm hover:bg-slate-50">Batal</button>
            <button @click="createWO" class="flex-1 btn-primary">Buat WO</button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
@reference "../../index.css";
.form-label { @apply block text-xs font-medium text-slate-600 mb-1.5; }
.form-input { @apply w-full px-3 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all; }
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
