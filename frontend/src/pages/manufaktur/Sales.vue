<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, X, Truck } from 'lucide-vue-next';

const orders = ref<any[]>([]);
const products = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const formData = ref<any>({ items: [{ finished_product_id: '', qty: '', unit_price: '' }] });
const toast = ref(''); const toastType = ref<'success'|'error'>('success');

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });
const showToast = (msg: string, type: 'success'|'error' = 'success') => { toast.value = msg; toastType.value = type; setTimeout(() => toast.value = '', 3500); };

const fetchAll = async () => {
    loading.value = true;
    const [so, fp] = await Promise.all([api().get('/api/manufaktur/sales'), api().get('/api/manufaktur/finished-products')]);
    orders.value = so.data.data; products.value = fp.data.data;
    loading.value = false;
};
onMounted(fetchAll);

const addItem = () => formData.value.items.push({ finished_product_id: '', qty: '', unit_price: '' });
const removeItem = (i: any) => formData.value.items.splice(i, 1);

const createSO = async () => {
    try {
        await api().post('/api/manufaktur/sales', formData.value);
        await fetchAll(); showToast('Sales order berhasil dibuat'); showModal.value = false;
        formData.value = { items: [{ finished_product_id: '', qty: '', unit_price: '' }] };
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal', 'error'); }
};

const shipSO = async (id: string) => {
    if (!confirm('Konfirmasi pengiriman? Stok produk jadi akan dikurangi.')) return;
    try { await api().post(`/api/manufaktur/sales/${id}/ship`); await fetchAll(); showToast('Pengiriman dikonfirmasi, stok diperbarui'); }
    catch (e: any) { showToast(e.response?.data?.errors?.stock ?? e.response?.data?.message ?? 'Stok tidak mencukupi', 'error'); }
};

const badge: Record<string, string> = { draft: 'bg-slate-100 text-slate-600', confirmed: 'bg-blue-100 text-blue-700', shipped: 'bg-emerald-100 text-emerald-700', done: 'bg-indigo-100 text-indigo-700', canceled: 'bg-rose-100 text-rose-500' };
const fc = (v: number | string) => 'Rp ' + (Number(v) || 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div><h1 class="premium-title">Penjualan (SO)</h1><p class="premium-subtitle">Sales order produk jadi ke pelanggan</p></div>
      <button @click="showModal=true" class="btn-primary flex items-center gap-2 self-start"><Plus :size="16"/> Buat SO baru</button>
    </div>
    <Transition name="fade">
      <div v-if="toast" :class="['fixed top-5 right-5 z-50 text-white text-sm px-4 py-3 rounded-xl shadow-lg', toastType==='success'?'bg-emerald-600':'bg-rose-600']">{{ toast }}</div>
    </Transition>
    <div class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Nomor SO</th><th>Pelanggan</th><th>Total</th><th>HPP</th><th>Laba kotor</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
            <tr v-else-if="orders.length===0"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Belum ada sales order</td></tr>
            <tr v-for="o in orders" :key="o.id">
              <td class="font-mono text-xs text-blue-700 font-semibold">{{ o.so_number }}</td>
              <td class="font-medium">{{ o.customer_name }}</td>
              <td class="font-semibold">{{ fc(o.total_amount) }}</td>
              <td class="text-slate-500">{{ fc(o.total_hpp) }}</td>
              <td :class="(o.total_amount - o.total_hpp) > 0 ? 'text-emerald-600 font-semibold' : 'text-rose-500'">{{ fc(o.total_amount - o.total_hpp) }}</td>
              <td><span :class="['text-[11px] font-semibold px-2.5 py-1 rounded-full', badge[o.status]]">{{ o.status }}</span></td>
              <td>
                <button v-if="['draft','confirmed'].includes(o.status)" @click="shipSO(o.id)" class="flex items-center gap-1 px-3 py-1.5 bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg hover:bg-blue-100">
                  <Truck :size="13"/> Kirim
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <!-- Modal -->
    <Transition name="fade">
      <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
          <div class="flex items-center justify-between p-5 border-b border-slate-100">
            <h3 class="font-semibold text-slate-800">Buat sales order</h3>
            <button @click="showModal=false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18"/></button>
          </div>
          <div class="p-5 space-y-4">
            <div class="grid grid-cols-2 gap-3">
              <div><label class="form-label">Nama pelanggan *</label><input v-model="formData.customer_name" class="form-input"/></div>
              <div><label class="form-label">Telepon</label><input v-model="formData.customer_phone" class="form-input"/></div>
            </div>
            <div><label class="form-label">Tgl order</label><input v-model="formData.order_date" class="form-input" type="date"/></div>
            <div>
              <div class="flex items-center justify-between mb-2"><label class="form-label !mb-0">Item produk</label>
                <button @click="addItem" class="text-xs text-blue-600 hover:underline">+ Tambah item</button></div>
              <div v-for="(item, i) in formData.items" :key="i" class="flex gap-2 mb-2">
                <select v-model="item.finished_product_id" class="form-input flex-1"><option value="">— Pilih produk —</option><option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                <input v-model="item.qty" class="form-input w-20" type="number" min="0" placeholder="Qty"/>
                <input v-model="item.unit_price" class="form-input w-24" type="number" min="0" placeholder="Harga"/>
                <button @click="removeItem(i)" class="p-1.5 text-rose-400 hover:text-rose-600"><X :size="14"/></button>
              </div>
            </div>
            <div><label class="form-label">Catatan</label><textarea v-model="formData.notes" class="form-input" rows="2"></textarea></div>
          </div>
          <div class="flex gap-2 p-5 pt-0">
            <button @click="showModal=false" class="flex-1 py-2.5 border border-slate-200 text-slate-600 rounded-xl font-medium text-sm hover:bg-slate-50">Batal</button>
            <button @click="createSO" class="flex-1 btn-primary">Simpan SO</button>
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
.fade-enter-active,.fade-leave-active{transition:opacity .2s}.fade-enter-from,.fade-leave-to{opacity:0}
</style>
