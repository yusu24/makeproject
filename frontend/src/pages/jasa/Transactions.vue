<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import { Plus, Receipt, X, Check, AlertCircle, ChevronLeft, ChevronRight, FileText, Printer, Loader2 } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const transactions = ref<any[]>([]);
const customers = ref<any[]>([]);
const bookings = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const saving = ref(false);
const error = ref('');
const currentPage = ref(1);
const totalPages = ref(1);

const form = ref({
  customer_id: '',
  booking_id: '',
  transaction_date: new Date().toISOString().split('T')[0],
  discount_amount: 0,
  tax_amount: 0,
  paid_amount: 0,
  payment_method: 'cash',
  items: [] as any[],
});

const fetchTransactions = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/transactions`, { ...getAuthHeaders(), params: { page: currentPage.value } });
    transactions.value = res.data.data ?? [];
    totalPages.value = res.data.last_page ?? 1;
  } catch { transactions.value = []; } finally { loading.value = false; }
};

const fetchMasterData = async () => {
  const [custRes, bookRes] = await Promise.all([
    axios.get(`${API_BASE}/jasa/customers`, getAuthHeaders()),
    axios.get(`${API_BASE}/jasa/bookings/today`, getAuthHeaders()),
  ]);
  customers.value = custRes.data.data ?? [];
  bookings.value = bookRes.data.data ?? [];
};

onMounted(() => { fetchTransactions(); fetchMasterData(); });

const openModal = () => {
  form.value = {
    customer_id: '',
    booking_id: '',
    transaction_date: new Date().toISOString().split('T')[0],
    discount_amount: 0,
    tax_amount: 0,
    paid_amount: 0,
    payment_method: 'cash',
    items: [{ description: '', price: 0, quantity: 1, discount: 0 }]
  };
  error.value = '';
  showModal.value = true;
};

const addItem = () => form.value.items.push({ description: '', price: 0, quantity: 1, discount: 0 });
const removeItem = (idx: number) => form.value.items.splice(idx, 1);

const subtotal = computed(() =>
  form.value.items.reduce((sum, i) => sum + (i.price * i.quantity) - i.discount, 0)
);

const totalAmount = computed(() =>
  subtotal.value - form.value.discount_amount + form.value.tax_amount
);

const saveTransaction = async () => {
  if (!form.value.customer_id || !form.value.items.length || !form.value.items[0].description) {
    error.value = 'Pelanggan dan minimal 1 item layanan wajib diisi';
    return;
  }
  saving.value = true;
  error.value = '';
  try {
    await axios.post(`${API_BASE}/jasa/transactions`, form.value, getAuthHeaders());
    showModal.value = false;
    await fetchTransactions();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan transaksi';
  } finally { saving.value = false; }
};

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');

const statusLabel: Record<string, string> = {
  paid: 'Lunas', partial: 'Parsial', unpaid: 'Belum bayar',
};
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Transaksi & invoice <Receipt class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Kelola perputaran uang dan dokumentasi invoice pelanggan</p>
      </div>
      <button @click="openModal" class="btn-primary">
        <Plus :size="18" /> <span>Buat transaksi</span>
      </button>
    </div>

    <!-- Table -->
    <div class="premium-table-container">
      <div v-if="loading" class="p-20 text-center">
        <Loader2 class="mx-auto text-violet-500 animate-spin mb-4" :size="32" />
        <p class="caption">Memvalidasi transaksi...</p>
      </div>
      <div v-else-if="!transactions.length" class="p-20 text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-3xl flex items-center justify-center mx-auto mb-6 transform -rotate-12">
            <Receipt :size="40" class="text-slate-200" />
        </div>
        <p class="caption">Belum ada riwayat transaksi</p>
      </div>
      <table v-else class="premium-table">
        <thead>
          <tr>
            <th>No. invoice</th>
            <th>Pelanggan</th>
            <th>Tanggal</th>
            <th class="text-right">Total tagihan</th>
            <th class="text-right">Status bayar</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="tx in transactions" :key="tx.id" class="hover:bg-slate-50/50 group animate-in slide-in-bottom duration-500">
            <td class="font-medium text-slate-900 tracking-tight">{{ tx.invoice_number }}</td>
            <td>
              <p class="font-medium text-slate-800">{{ tx.customer?.name }}</p>
            </td>
            <td class="text-slate-500 text-xs font-normal">{{ tx.transaction_date }}</td>
            <td class="text-right font-medium text-slate-900">{{ formatCurrency(tx.total_amount) }}</td>
            <td class="text-right">
                <p class="text-sm font-medium text-emerald-600">{{ formatCurrency(tx.paid_amount) }}</p>
                <p v-if="tx.total_amount - tx.paid_amount > 0" class="text-[9px] font-normal text-rose-500 tracking-tight">Sisa: {{ formatCurrency(tx.total_amount - tx.paid_amount) }}</p>
            </td>
            <td>
              <span :class="['premium-badge', 
                tx.payment_status === 'paid' ? 'premium-badge-emerald' : 
                tx.payment_status === 'partial' ? 'premium-badge-blue' : 'premium-badge-rose']">
                {{ statusLabel[tx.payment_status] }}
              </span>
            </td>
            <td class="text-right">
              <div class="flex items-center justify-end gap-2 opacity-40 group-hover:opacity-100 transition-opacity">
                <button class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 hover:bg-white hover:shadow-sm transition-all flex items-center justify-center">
                  <Printer :size="14" />
                </button>
                <button class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 hover:bg-violet-600 hover:text-white transition-all flex items-center justify-center">
                  <FileText :size="14" />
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
          <button @click="currentPage--; fetchTransactions()" :disabled="currentPage <= 1" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors">
            <ChevronLeft :size="16" />
          </button>
          <button @click="currentPage++; fetchTransactions()" :disabled="currentPage >= totalPages" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors">
            <ChevronRight :size="16" />
          </button>
        </div>
      </div>
    </div>

    <!-- Create Transaction Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">Buat transaksi baru</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
              <X :size="18" />
            </button>
          </div>

          <div class="flex-1 overflow-y-auto p-6 space-y-6">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 flex items-center gap-2 text-rose-700 text-sm">
              <AlertCircle :size="16" /> {{ error }}
            </div>

            <!-- Basic info -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Pelanggan <span class="text-rose-500">*</span></label>
                <select v-model="form.customer_id" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-violet-500/30">
                  <option value="">Pilih pelanggan</option>
                  <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal</label>
                <input v-model="form.transaction_date" type="date" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg focus:ring-2 focus:ring-violet-500/30" />
              </div>
            </div>

            <!-- Items -->
            <div class="space-y-3">
              <div class="flex items-center justify-between">
                <label class="text-sm font-medium text-slate-800">Item layanan</label>
                <button @click="addItem" class="text-xs font-medium text-violet-600 hover:text-violet-700 flex items-center gap-1">
                  <Plus :size="14" /> Tambah item
                </button>
              </div>
              <div class="space-y-2">
                <div v-for="(item, idx) in form.items" :key="idx" class="grid grid-cols-12 gap-2 items-start bg-slate-50 p-3 rounded-xl border border-slate-100">
                  <div class="col-span-12 sm:col-span-5">
                    <input v-model="item.description" type="text" placeholder="Deskripsi layanan" class="w-full px-2 py-1.5 text-sm border border-slate-200 rounded-lg" />
                  </div>
                  <div class="col-span-4 sm:col-span-2">
                    <input v-model="item.price" type="number" placeholder="Harga" class="w-full px-2 py-1.5 text-sm border border-slate-200 rounded-lg text-right" />
                  </div>
                  <div class="col-span-3 sm:col-span-1">
                    <input v-model="item.quantity" type="number" placeholder="Qty" class="w-full px-2 py-1.5 text-sm border border-slate-200 rounded-lg text-center" />
                  </div>
                  <div class="col-span-4 sm:col-span-3">
                    <input v-model="item.discount" type="number" placeholder="Disc" class="w-full px-2 py-1.5 text-sm border border-slate-200 rounded-lg text-right" />
                  </div>
                  <div class="col-span-1 flex justify-end pt-1.5">
                    <button @click="removeItem(idx)" class="text-slate-400 hover:text-rose-500">
                      <X :size="16" />
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Summary & payment -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-4 border-t border-slate-100">
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Metode pembayaran</label>
                  <div class="grid grid-cols-2 gap-2">
                    <button
                      v-for="m in ['cash', 'transfer', 'qris', 'credit']"
                      :key="m"
                      @click="form.payment_method = m"
                      :class="['px-3 py-2 text-xs font-medium border rounded-lg transition-colors capitalize',
                        form.payment_method === m ? 'bg-slate-900 border-slate-900 text-white' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50']"
                    >
                      {{ m }}
                    </button>
                  </div>
                </div>
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah dibayar <span class="text-rose-500">*</span></label>
                  <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">Rp</span>
                    <input v-model="form.paid_amount" type="number" class="w-full pl-10 pr-3 py-3 text-lg font-medium border border-slate-200 rounded-xl focus:ring-4 focus:ring-violet-500/10 text-right text-violet-700" />
                  </div>
                  <div class="flex gap-2 mt-2">
                    <button @click="form.paid_amount = totalAmount" class="text-[10px] px-2 py-1 bg-slate-100 text-slate-600 rounded-md hover:bg-slate-200">Bayar lunas</button>
                    <button @click="form.paid_amount = 0" class="text-[10px] px-2 py-1 bg-slate-100 text-slate-600 rounded-md hover:bg-slate-200">Belum bayar</button>
                  </div>
                </div>
              </div>

              <div class="bg-violet-50 rounded-2xl p-5 space-y-3">
                <div class="flex justify-between text-sm text-slate-600">
                  <span>Subtotal</span>
                  <span>{{ formatCurrency(subtotal) }}</span>
                </div>
                <div class="flex justify-between text-sm text-slate-600 items-center">
                  <span>Diskon Tambahan</span>
                  <input v-model="form.discount_amount" type="number" class="w-24 px-2 py-1 border border-violet-200 rounded text-right text-sm" />
                </div>
                <div class="flex justify-between text-sm text-slate-600 items-center">
                  <span>Pajak</span>
                  <input v-model="form.tax_amount" type="number" class="w-24 px-2 py-1 border border-violet-200 rounded text-right text-sm" />
                </div>
                <div class="flex justify-between text-lg font-medium text-slate-800 pt-3 border-t border-violet-100">
                  <span>Total tagihan</span>
                  <span class="text-violet-700 font-medium">{{ formatCurrency(totalAmount) }}</span>
                </div>
                <div class="flex justify-between text-sm font-medium pt-1" :class="totalAmount - form.paid_amount > 0 ? 'text-rose-600' : 'text-emerald-600'">
                  <span>{{ totalAmount - form.paid_amount > 0 ? 'Sisa Tagihan' : 'Kembalian' }}</span>
                  <span>{{ formatCurrency(Math.abs(totalAmount - form.paid_amount)) }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Batal</button>
            <button @click="saveTransaction" :disabled="saving" class="btn-primary">
              <Check :size="16" />
              <span>{{ saving ? 'Menyimpan...' : 'Simpan transaksi' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
