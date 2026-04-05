<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { 
  Plus, 
  Trash2, 
  User,
  Package,
  AlertCircle,
  ArrowLeft,
  Save
} from 'lucide-vue-next';
import api from '../../core/api/api';

const router = useRouter();
const route = useRoute();
const isEdit = computed(() => route.params.id !== undefined);

const suppliers = ref<any[]>([]);
const products = ref<any[]>([]);
const isLoading = ref(false);
const isSaving = ref(false);

const form = ref({
  supplier_id: '',
  invoice_number: 'PO-' + Date.now(),
  items: [] as any[],
  total: 0,
  amount_paid: 0,
  payment_method: 'Tunai',
  status: 'Pending',
  notes: ''
});

const fetchInitialData = async () => {
  isLoading.value = true;
  try {
    const contextRes: any = await api.get('/retail/purchases/create-context');
    const context = contextRes.data || contextRes;
    suppliers.value = context.suppliers;
    products.value = context.products;
    
    if (isEdit.value) {
        const purchaseRes: any = await api.get(`/retail/purchases/${route.params.id}`);
        const p = purchaseRes.data || purchaseRes;
        form.value = {
            supplier_id: p.supplier_id,
            invoice_number: p.invoice_number,
            items: p.items.map((i: any) => ({
                product_id: i.product_id,
                quantity: i.quantity,
                cost: i.cost,
            })),
            total: p.total,
            amount_paid: p.amount_paid || 0,
            payment_method: p.payment_method || 'Tunai',
            status: p.status,
            notes: p.notes
        };
    }
  } catch (error) {
    console.error('Failed to fetch initial data:', error);
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchInitialData);

const addItem = () => {
  form.value.items.push({
    product_id: '',
    quantity: 1,
    cost: 0
  });
};

const removeItem = (index: number) => {
  form.value.items.splice(index, 1);
  calculateTotal();
};

const calculateTotal = () => {
  form.value.total = form.value.items.reduce((sum, item) => {
    return sum + (item.quantity * item.cost);
  }, 0);
  
  if (form.value.payment_method === 'Tunai') {
    form.value.amount_paid = form.value.total;
  }
};

const handleSave = async () => {
  if (form.value.items.length === 0) {
    alert('Please add at least one item');
    return;
  }

  isSaving.value = true;
  try {
    if (isEdit.value) {
        // Update not yet implemented on backend for simplified PO, 
        // usually POs are immutable once received.
        alert('Update purchase is not yet supported in backend.');
    } else {
        await api.post('/retail/purchases', form.value);
    }
    router.push('/retail/purchases');
  } catch (error: any) {
    console.error('Failed to save purchase:', error);
    alert(error.response?.data?.message || 'Gagal menyimpan pembelian');
  } finally {
    isSaving.value = false;
  }
};

const setProductPrice = (index: number) => {
    const item = form.value.items[index];
    const p = products.value.find(p => p.id === item.product_id);
    if (p) {
        item.cost = p.cost_price || p.price * 0.7; // Fallback estimate
    }
    calculateTotal();
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-4">
        <button 
          @click="router.back()"
          class="p-2 bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 transition-colors"
        >
          <ArrowLeft :size="20" />
        </button>
        <div>
          <h2 class="text-2xl font-bold text-slate-800">
            {{ isEdit ? 'Edit Pembelian' : 'Buat Pembelian Baru' }}
          </h2>
          <p class="text-slate-500">Isi detail pesanan pembelian ke supplier.</p>
        </div>
      </div>
    </div>

    <div v-if="isLoading" class="flex flex-col items-center justify-center py-20 bg-white rounded-3xl border border-slate-100 shadow-sm">
      <div class="w-12 h-12 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin mb-4"></div>
      <p class="text-slate-500 animate-pulse">Memuat data...</p>
    </div>

    <form v-else @submit.prevent="handleSave" class="space-y-6">
      <!-- General Info -->
      <div class="glass-card p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Supplier</label>
            <div class="relative">
              <User class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
              <select 
                v-model="form.supplier_id"
                class="input-field w-full pl-10 cursor-pointer"
                required
              >
                <option value="">Pilih Supplier</option>
                <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Catatan (Optional)</label>
            <textarea 
              v-model="form.notes"
              class="input-field w-full min-h-[80px] py-2"
              placeholder="Tambahkan catatan jika ada..."
            ></textarea>
          </div>
        </div>

        <div class="space-y-4">
             <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 flex flex-col items-end gap-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 italic block mb-2">Invoice #</span>
                 <input 
                    v-model="form.invoice_number"
                    class="bg-transparent text-xl font-mono font-bold text-indigo-600 text-right outline-none w-full"
                    required
                />
             </div>

             <div class="grid grid-cols-2 gap-4">
                <div class="text-left">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Metode Bayar</label>
                    <select v-model="form.payment_method" @change="calculateTotal" class="input-field w-full py-2 text-sm font-bold">
                        <option value="Tunai">Tunai</option>
                        <option value="Tempo">Tempo (Hutang)</option>
                    </select>
                </div>
                <div class="text-left">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Jumlah Bayar</label>
                    <input 
                        v-model.number="form.amount_paid" 
                        type="number" 
                        class="input-field w-full py-2 text-sm font-bold"
                        :disabled="form.payment_method === 'Tunai'"
                    />
                </div>
             </div>

             <div class="p-5 bg-indigo-600 rounded-3xl shadow-xl shadow-indigo-200 text-white text-right">
                <span class="text-indigo-100 text-[10px] font-bold uppercase tracking-widest">Total Pembelian</span>
                <div class="text-3xl font-black mt-1">{{ formatCurrency(form.total) }}</div>
             </div>
        </div>
      </div>

      <!-- Items -->
      <div class="glass-card overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 flex items-center gap-2">
                <Package :size="18" class="text-indigo-600" />
                Daftar Barang
            </h3>
            <button 
                type="button"
                @click="addItem"
                class="btn-secondary py-1.5 px-3 text-sm flex items-center gap-2"
            >
                <Plus :size="16" />
                Tambah Baris
            </button>
        </div>

        <div v-if="form.items.length === 0" class="p-12 text-center">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-slate-100">
                <AlertCircle :size="32" class="text-slate-300" />
            </div>
            <p class="text-slate-500">Belum ada barang yang ditambahkan.</p>
            <button @click="addItem" type="button" class="text-indigo-600 font-bold mt-2 hover:underline">Klik di sini untuk mulai</button>
        </div>

        <table v-else class="w-full text-left">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-100">
                    <th class="p-4 text-xs font-bold uppercase text-slate-500">Barang</th>
                    <th class="p-4 text-xs font-bold uppercase text-slate-500 w-32 text-center">Jumlah</th>
                    <th class="p-4 text-xs font-bold uppercase text-slate-500 w-48">Harga Beli</th>
                    <th class="p-4 text-xs font-bold uppercase text-slate-500 w-48 text-right">Subtotal</th>
                    <th class="p-4 w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <tr v-for="(item, index) in form.items" :key="index" class="group">
                    <td class="p-4">
                        <select 
                            v-model="item.product_id"
                            @change="setProductPrice(index)"
                            class="input-field w-full cursor-pointer"
                            required
                        >
                            <option value="">Pilih Barang</option>
                            <option v-for="p in products" :key="p.id" :value="p.id">
                                {{ p.name }} (Stok: {{ p.stock }})
                            </option>
                        </select>
                    </td>
                    <td class="p-4">
                        <input 
                            v-model.number="item.quantity"
                            @input="calculateTotal"
                            type="number"
                            min="0.01"
                            step="0.01"
                            class="input-field w-full text-center"
                            required
                        />
                    </td>
                    <td class="p-4">
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                            <input 
                                v-model.number="item.cost"
                                @input="calculateTotal"
                                type="number"
                                class="input-field w-full pl-10"
                                required
                            />
                        </div>
                    </td>
                    <td class="p-4 text-right font-bold text-slate-800">
                        {{ formatCurrency(item.quantity * item.cost) }}
                    </td>
                    <td class="p-4">
                        <button 
                            @click="removeItem(index)"
                            type="button"
                            class="p-2 text-rose-300 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-all opacity-0 group-hover:opacity-100"
                        >
                            <Trash2 :size="18" />
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <button 
          @click="router.back()"
          type="button" 
          class="btn-secondary px-6"
        >
          Cancel
        </button>
        <button 
          type="submit" 
          :disabled="isSaving"
          class="btn-primary px-8 flex items-center gap-2"
        >
          <Save v-if="!isSaving" :size="20" />
          <span v-if="!isSaving">{{ isEdit ? 'Perbarui PO' : 'Simpan Pembelian' }}</span>
          <span v-else class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
        </button>
      </div>
    </form>
  </div>
</template>
