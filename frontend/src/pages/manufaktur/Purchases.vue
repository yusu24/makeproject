<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, X, PackageCheck } from 'lucide-vue-next';

const orders = ref<any[]>([]);
const suppliers = ref<any[]>([]);
const rawMaterials = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const formData = ref<any>({ items: [{ raw_material_id: '', qty_ordered: '', unit_price: '' }] });
const toast = ref(''); const toastType = ref<'success'|'error'>('success');

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });
const showToast = (msg: string, type: 'success'|'error' = 'success') => { toast.value = msg; toastType.value = type; setTimeout(() => toast.value = '', 3500); };

const fetch = async () => {
    loading.value = true;
    const [po, sup, rm] = await Promise.all([
        api().get('/api/manufaktur/purchases'),
        api().get('/api/manufaktur/suppliers'),
        api().get('/api/manufaktur/raw-materials'),
    ]);
    orders.value = po.data.data; suppliers.value = sup.data.data; rawMaterials.value = rm.data.data;
    loading.value = false;
};
onMounted(fetch);

const addItem = () => formData.value.items.push({ raw_material_id: '', qty_ordered: '', unit_price: '' });
const removeItem = (i: any) => formData.value.items.splice(i, 1);

const createPO = async () => {
    try {
        await api().post('/api/manufaktur/purchases', formData.value);
        await fetch(); showToast('Purchase order berhasil dibuat'); showModal.value = false;
        formData.value = { items: [{ raw_material_id: '', qty_ordered: '', unit_price: '' }] };
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal membuat PO', 'error'); }
};

const receivePO = async (id: string) => {
    if (!confirm('Tandai semua barang telah diterima? Ini akan menambah stok bahan baku.')) return;
    try { await api().post(`/api/manufaktur/purchases/${id}/receive`); await fetch(); showToast('Barang diterima, stok diperbarui'); }
    catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal', 'error'); }
};

const badge: Record<string, string> = { draft: 'bg-slate-100 text-slate-600', ordered: 'bg-blue-100 text-blue-700', received: 'bg-emerald-100 text-emerald-700', canceled: 'bg-rose-100 text-rose-500', partial: 'bg-amber-100 text-amber-700' };
const fc = (v: number | string) => 'Rp ' + (Number(v) || 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div><h1 class="premium-title">Pembelian (PO)</h1><p class="premium-subtitle">Purchase order bahan baku dari supplier</p></div>
      <button @click="showModal = true" class="btn-primary flex items-center gap-2 self-start sm:self-auto"><Plus :size="16"/> Buat PO baru</button>
    </div>
    <Transition name="fade">
      <div v-if="toast" :class="['fixed top-5 right-5 z-50 text-white text-sm px-4 py-3 rounded-xl shadow-lg', toastType==='success'?'bg-emerald-600':'bg-rose-600']">{{ toast }}</div>
    </Transition>
    <div class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Nomor PO</th><th>Supplier</th><th>Tgl order</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
            <tr v-else-if="orders.length===0"><td colspan="6" class="text-center text-xs text-slate-400 py-8">Belum ada purchase order</td></tr>
            <tr v-for="o in orders" :key="o.id">
              <td class="font-mono text-xs text-blue-700 font-semibold">{{ o.po_number }}</td>
              <td class="font-medium">{{ o.supplier?.name ?? '-' }}</td>
              <td>{{ o.order_date ? new Date(o.order_date).toLocaleDateString('id-ID') : '-' }}</td>
              <td class="font-semibold">{{ fc(o.total_amount) }}</td>
              <td><span :class="['text-[11px] font-semibold px-2.5 py-1 rounded-full', badge[o.status]]">{{ o.status }}</span></td>
              <td>
                <button v-if="['draft','ordered','partial'].includes(o.status)" @click="receivePO(o.id)" class="flex items-center gap-1 px-3 py-1.5 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-lg hover:bg-emerald-100 transition-colors">
                  <PackageCheck :size="13"/> Terima barang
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
            <h3 class="font-semibold text-slate-800">Buat purchase order</h3>
            <button @click="showModal=false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18"/></button>
          </div>
          <div class="p-5 space-y-4">
            <div><label class="form-label">Supplier</label>
              <select v-model="formData.supplier_id" class="form-input"><option value="">— Tanpa supplier —</option><option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option></select>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div><label class="form-label">Tgl order</label><input v-model="formData.order_date" class="form-input" type="date"/></div>
              <div><label class="form-label">Est. tiba</label><input v-model="formData.expected_date" class="form-input" type="date"/></div>
            </div>
            <div>
              <div class="flex items-center justify-between mb-2"><label class="form-label !mb-0">Item bahan baku</label>
                <button @click="addItem" class="text-xs text-blue-600 hover:underline">+ Tambah item</button></div>
              <div v-for="(item, i) in formData.items" :key="i" class="flex gap-2 mb-2">
                <select v-model="item.raw_material_id" class="form-input flex-1"><option value="">— Pilih bahan —</option><option v-for="rm in rawMaterials" :key="rm.id" :value="rm.id">{{ rm.name }}</option></select>
                <input v-model="item.qty_ordered" class="form-input w-20" type="number" min="0" placeholder="Qty"/>
                <input v-model="item.unit_price" class="form-input w-24" type="number" min="0" placeholder="Harga"/>
                <button @click="removeItem(i)" class="p-1.5 text-rose-400 hover:text-rose-600"><X :size="14"/></button>
              </div>
            </div>
            <div><label class="form-label">Catatan</label><textarea v-model="formData.notes" class="form-input" rows="2"></textarea></div>
          </div>
          <div class="flex gap-2 p-5 pt-0">
            <button @click="showModal=false" class="flex-1 py-2.5 border border-slate-200 text-slate-600 rounded-xl font-medium text-sm hover:bg-slate-50">Batal</button>
            <button @click="createPO" class="flex-1 btn-primary">Simpan PO</button>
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
