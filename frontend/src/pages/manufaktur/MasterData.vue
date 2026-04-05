<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Plus, Pencil, Trash2, X } from 'lucide-vue-next';

const activeTab = ref<'products' | 'raw_materials' | 'bom' | 'suppliers'>('products');
const tabs = [
  { key: 'products', label: 'Produk jadi' },
  { key: 'raw_materials', label: 'Bahan baku' },
  { key: 'bom', label: 'Bill of materials' },
  { key: 'suppliers', label: 'Supplier' },
];

const products = ref<any[]>([]);
const rawMaterials = ref<any[]>([]);
const suppliers = ref<any[]>([]);
const selectedProduct = ref<any>(null);
const bom = ref<any>(null);
const loading = ref(false);
const showModal = ref(false);
const modalType = ref('');
const editItem = ref<any>(null);
const formData = ref<any>({});
const bomItems = ref<any[]>([]);
const toast = ref('');

const api = () => {
    const token = localStorage.getItem('token');
    return axios.create({ headers: { Authorization: `Bearer ${token}` } });
};

const showToast = (msg: string) => { toast.value = msg; setTimeout(() => { toast.value = ''; }, 3000); };

const fetchProducts = async () => { const r = await api().get('/api/manufaktur/finished-products'); products.value = r.data.data; };
const fetchRawMaterials = async () => { const r = await api().get('/api/manufaktur/raw-materials'); rawMaterials.value = r.data.data; };
const fetchSuppliers = async () => { const r = await api().get('/api/manufaktur/suppliers'); suppliers.value = r.data.data; };
const fetchBom = async (productId: string) => {
    const r = await api().get(`/api/manufaktur/bom/${productId}`);
    bom.value = r.data.data;
    bomItems.value = bom.value?.items?.map((i: any) => ({ raw_material_id: i.raw_material_id, qty_per_unit: i.qty_per_unit })) ?? [];
};

onMounted(async () => {
    loading.value = true;
    await Promise.all([fetchProducts(), fetchRawMaterials(), fetchSuppliers()]);
    loading.value = false;
});

const openModal = (type: string, item: any = null) => {
    modalType.value = type;
    editItem.value = item;
    formData.value = item ? { ...item } : {};
    if (type === 'bom' && item) { selectedProduct.value = item; fetchBom(item.id); }
    showModal.value = true;
};
const closeModal = () => { showModal.value = false; editItem.value = null; formData.value = {}; bomItems.value = []; };

const addBomRow = () => bomItems.value.push({ raw_material_id: '', qty_per_unit: '' });
const removeBomRow = (i: number) => bomItems.value.splice(i, 1);

const submitModal = async () => {
    try {
        if (modalType.value === 'product') {
            editItem.value
                ? await api().put(`/api/manufaktur/finished-products/${editItem.value.id}`, formData.value)
                : await api().post('/api/manufaktur/finished-products', formData.value);
            await fetchProducts();
        } else if (modalType.value === 'raw_material') {
            editItem.value
                ? await api().put(`/api/manufaktur/raw-materials/${editItem.value.id}`, formData.value)
                : await api().post('/api/manufaktur/raw-materials', formData.value);
            await fetchRawMaterials();
        } else if (modalType.value === 'supplier') {
            editItem.value
                ? await api().put(`/api/manufaktur/suppliers/${editItem.value.id}`, formData.value)
                : await api().post('/api/manufaktur/suppliers', formData.value);
            await fetchSuppliers();
        } else if (modalType.value === 'bom') {
            await api().post(`/api/manufaktur/bom/${selectedProduct.value.id}`, { ...formData.value, items: bomItems.value });
            await fetchProducts();
        }
        showToast('Data berhasil disimpan');
        closeModal();
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal menyimpan data'); }
};

const deleteItem = async (type: string, id: string) => {
    if (!confirm('Yakin ingin menghapus?')) return;
    try {
        if (type === 'product') { await api().delete(`/api/manufaktur/finished-products/${id}`); await fetchProducts(); }
        else if (type === 'raw_material') { await api().delete(`/api/manufaktur/raw-materials/${id}`); await fetchRawMaterials(); }
        else if (type === 'supplier') { await api().delete(`/api/manufaktur/suppliers/${id}`); await fetchSuppliers(); }
        showToast('Data berhasil dihapus');
    } catch { showToast('Gagal menghapus data'); }
};

const formatCurrency = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="premium-title">Master data</h1>
        <p class="premium-subtitle">Kelola produk, bahan baku, BOM, dan supplier</p>
      </div>
    </div>

    <!-- Toast -->
    <Transition name="fade">
      <div v-if="toast" class="fixed top-5 right-5 z-50 bg-emerald-600 text-white text-sm px-4 py-3 rounded-xl shadow-lg">{{ toast }}</div>
    </Transition>

    <!-- Tabs -->
    <div class="flex gap-1 bg-slate-100 p-1 rounded-xl w-fit">
      <button v-for="tab in tabs" :key="tab.key"
        @click="activeTab = tab.key as any"
        :class="['px-4 py-2 rounded-lg text-sm font-medium transition-all', activeTab === tab.key ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-700']">
        {{ tab.label }}
      </button>
    </div>

    <!-- PRODUCTS tab -->
    <div v-if="activeTab === 'products'">
      <div class="flex justify-end mb-4">
        <button @click="openModal('product')" class="btn-primary flex items-center gap-2">
          <Plus :size="16" /> Tambah produk
        </button>
      </div>
      <div class="glass-card overflow-hidden">
        <div class="premium-table-container">
          <table class="premium-table">
            <thead><tr><th>Nama produk</th><th>SKU</th><th>Satuan</th><th>HPP</th><th>Harga jual</th><th>Margin</th><th>Stok</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-if="loading"><td colspan="8" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
              <tr v-else-if="products.length === 0"><td colspan="8" class="text-center text-xs text-slate-400 py-8">Belum ada produk jadi</td></tr>
              <tr v-for="p in products" :key="p.id">
                <td class="font-medium">{{ p.name }}</td>
                <td class="text-slate-400">{{ p.sku ?? '-' }}</td>
                <td>{{ p.unit }}</td>
                <td>{{ formatCurrency(p.hpp) }}</td>
                <td class="font-semibold">{{ formatCurrency(p.selling_price) }}</td>
                <td><span class="text-xs font-semibold" :class="p.margin_percent >= 20 ? 'text-emerald-600' : 'text-amber-500'">{{ (p.margin_percent ?? 0).toFixed(1) }}%</span></td>
                <td>{{ p.stock_qty }}</td>
                <td>
                  <div class="flex items-center gap-1">
                    <button @click="openModal('product', p)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"><Pencil :size="14"/></button>
                    <button @click="openModal('bom', p)" class="p-1.5 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors text-xs font-medium">BOM</button>
                    <button @click="deleteItem('product', p.id)" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"><Trash2 :size="14"/></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- RAW MATERIALS tab -->
    <div v-if="activeTab === 'raw_materials'">
      <div class="flex justify-end mb-4">
        <button @click="openModal('raw_material')" class="btn-primary flex items-center gap-2">
          <Plus :size="16" /> Tambah bahan baku
        </button>
      </div>
      <div class="glass-card overflow-hidden">
        <div class="premium-table-container">
          <table class="premium-table">
            <thead><tr><th>Nama bahan</th><th>Satuan</th><th>Harga beli terakhir</th><th>Stok saat ini</th><th>Reorder point</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-if="loading"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
              <tr v-else-if="rawMaterials.length === 0"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Belum ada bahan baku</td></tr>
              <tr v-for="rm in rawMaterials" :key="rm.id">
                <td class="font-medium">{{ rm.name }}</td>
                <td>{{ rm.unit }}</td>
                <td>{{ formatCurrency(rm.last_purchase_price) }}</td>
                <td :class="rm.stock_qty <= rm.reorder_point ? 'text-amber-600 font-semibold' : ''">{{ rm.stock_qty }}</td>
                <td>{{ rm.reorder_point }}</td>
                <td>
                  <span v-if="rm.stock_qty <= rm.reorder_point" class="inline-flex items-center gap-1 text-[11px] font-medium bg-amber-100 text-amber-700 px-2 py-1 rounded-full">⚠ Stok rendah</span>
                  <span v-else class="inline-flex text-[11px] font-medium bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full">Aman</span>
                </td>
                <td>
                  <div class="flex items-center gap-1">
                    <button @click="openModal('raw_material', rm)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"><Pencil :size="14"/></button>
                    <button @click="deleteItem('raw_material', rm.id)" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"><Trash2 :size="14"/></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- SUPPLIERS tab -->
    <div v-if="activeTab === 'suppliers'">
      <div class="flex justify-end mb-4">
        <button @click="openModal('supplier')" class="btn-primary flex items-center gap-2">
          <Plus :size="16" /> Tambah supplier
        </button>
      </div>
      <div class="glass-card overflow-hidden">
        <div class="premium-table-container">
          <table class="premium-table">
            <thead><tr><th>Nama</th><th>Telepon</th><th>Email</th><th>Alamat</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-if="loading"><td colspan="5" class="text-center text-xs text-slate-400 py-8">Memuat data...</td></tr>
              <tr v-else-if="suppliers.length === 0"><td colspan="5" class="text-center text-xs text-slate-400 py-8">Belum ada supplier</td></tr>
              <tr v-for="s in suppliers" :key="s.id">
                <td class="font-medium">{{ s.name }}</td>
                <td>{{ s.phone ?? '-' }}</td>
                <td>{{ s.email ?? '-' }}</td>
                <td class="max-w-xs truncate">{{ s.address ?? '-' }}</td>
                <td>
                  <div class="flex items-center gap-1">
                    <button @click="openModal('supplier', s)" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"><Pencil :size="14"/></button>
                    <button @click="deleteItem('supplier', s.id)" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors"><Trash2 :size="14"/></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- BOM tab info -->
    <div v-if="activeTab === 'bom'" class="glass-card p-8 text-center text-slate-500">
      <p class="text-sm">Buka tab <strong>Produk jadi</strong> dan klik tombol <strong>BOM</strong> pada produk untuk mengelola Bill of Materials.</p>
    </div>

    <!-- Modal -->
    <Transition name="fade">
      <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
          <div class="flex items-center justify-between p-5 border-b border-slate-100">
            <h3 class="font-semibold text-slate-800">
              {{ modalType === 'product' ? (editItem ? 'Edit produk jadi' : 'Tambah produk jadi') : '' }}
              {{ modalType === 'raw_material' ? (editItem ? 'Edit bahan baku' : 'Tambah bahan baku') : '' }}
              {{ modalType === 'supplier' ? (editItem ? 'Edit supplier' : 'Tambah supplier') : '' }}
              {{ modalType === 'bom' ? `BOM – ${selectedProduct?.name}` : '' }}
            </h3>
            <button @click="closeModal" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg"><X :size="18"/></button>
          </div>

          <div class="p-5 space-y-4">
            <!-- Product Form -->
            <template v-if="modalType === 'product'">
              <div><label class="form-label">Nama produk *</label><input v-model="formData.name" class="form-input" required /></div>
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">SKU</label><input v-model="formData.sku" class="form-input" /></div>
                <div><label class="form-label">Kategori</label><input v-model="formData.category" class="form-input" /></div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Satuan *</label><input v-model="formData.unit" class="form-input" placeholder="pcs, kg, liter" /></div>
                <div><label class="form-label">Harga jual *</label><input v-model="formData.selling_price" class="form-input" type="number" min="0" /></div>
              </div>
              <div><label class="form-label">Catatan</label><textarea v-model="formData.notes" class="form-input" rows="2"></textarea></div>
            </template>

            <!-- Raw Material Form -->
            <template v-if="modalType === 'raw_material'">
              <div><label class="form-label">Nama bahan baku *</label><input v-model="formData.name" class="form-input" required /></div>
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Satuan *</label><input v-model="formData.unit" class="form-input" placeholder="kg, liter, pcs" /></div>
                <div><label class="form-label">Harga beli terakhir</label><input v-model="formData.last_purchase_price" class="form-input" type="number" min="0" /></div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Reorder point</label><input v-model="formData.reorder_point" class="form-input" type="number" min="0" /></div>
                <div>
                  <label class="form-label">Supplier</label>
                  <select v-model="formData.supplier_id" class="form-input">
                    <option value="">— Tanpa supplier —</option>
                    <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
                  </select>
                </div>
              </div>
            </template>

            <!-- Supplier Form -->
            <template v-if="modalType === 'supplier'">
              <div><label class="form-label">Nama supplier *</label><input v-model="formData.name" class="form-input" required /></div>
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Telepon</label><input v-model="formData.phone" class="form-input" /></div>
                <div><label class="form-label">Email</label><input v-model="formData.email" class="form-input" type="email" /></div>
              </div>
              <div><label class="form-label">Alamat</label><textarea v-model="formData.address" class="form-input" rows="2"></textarea></div>
            </template>

            <!-- BOM Form -->
            <template v-if="modalType === 'bom'">
              <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Waste % (susut)</label><input v-model="formData.waste_percent" class="form-input" type="number" min="0" max="100" step="0.1" /></div>
                <div><label class="form-label">Catatan</label><input v-model="formData.notes" class="form-input" /></div>
              </div>
              <div>
                <div class="flex items-center justify-between mb-2">
                  <label class="form-label !mb-0">Komponen bahan baku</label>
                  <button @click="addBomRow" class="text-xs text-blue-600 hover:underline flex items-center gap-1"><Plus :size="12"/> Tambah baris</button>
                </div>
                <div v-for="(row, i) in bomItems" :key="i" class="flex items-center gap-2 mb-2">
                  <select v-model="row.raw_material_id" class="form-input flex-1">
                    <option value="">— Pilih bahan —</option>
                    <option v-for="rm in rawMaterials" :key="rm.id" :value="rm.id">{{ rm.name }} ({{ rm.unit }})</option>
                  </select>
                  <input v-model="row.qty_per_unit" class="form-input w-24" type="number" min="0" step="0.001" placeholder="Qty/unit" />
                  <button @click="removeBomRow(i)" class="p-1.5 text-rose-400 hover:text-rose-600 rounded-lg"><X :size="14"/></button>
                </div>
              </div>
            </template>
          </div>

          <div class="flex gap-2 p-5 pt-0">
            <button @click="closeModal" class="flex-1 py-2.5 border border-slate-200 text-slate-600 rounded-xl font-medium text-sm hover:bg-slate-50 transition-colors">Batal</button>
            <button @click="submitModal" class="flex-1 btn-primary">Simpan</button>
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
