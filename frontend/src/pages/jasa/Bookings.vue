<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import { Plus, CalendarDays, Clock, Check, AlertCircle, ChevronLeft, ChevronRight, Loader2, ArrowUpRight, ChevronDown, X } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const bookings = ref<any[]>([]);
const customers = ref<any[]>([]);
const employees = ref<any[]>([]);
const services = ref<any[]>([]);
const loading = ref(false);
const showModal = ref(false);
const saving = ref(false);
const error = ref('');
const filterStatus = ref('');
const currentPage = ref(1);
const totalPages = ref(1);

const form = ref({
  customer_id: '',
  employee_id: '',
  scheduled_at: '',
  duration_minutes: 60,
  notes: '',
  items: [] as any[],
});

const statusOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'pending', label: 'Menunggu' },
  { value: 'confirmed', label: 'Dikonfirmasi' },
  { value: 'on_process', label: 'Diproses' },
  { value: 'completed', label: 'Selesai' },
  { value: 'canceled', label: 'Dibatalkan' },
];

const statusLabel: Record<string, string> = {
  pending: 'Menunggu', confirmed: 'Dikonfirmasi', on_process: 'Diproses', completed: 'Selesai', canceled: 'Dibatalkan',
};

const fetchBookings = async () => {
  loading.value = true;
  try {
    const params: any = { page: currentPage.value };
    if (filterStatus.value) params.status = filterStatus.value;
    const res = await axios.get(`${API_BASE}/jasa/bookings`, { ...getAuthHeaders(), params });
    bookings.value = res.data.data ?? [];
    totalPages.value = res.data.last_page ?? 1;
  } catch { bookings.value = []; } finally { loading.value = false; }
};

const fetchMasterData = async () => {
  const [custRes, empRes, svcRes] = await Promise.all([
    axios.get(`${API_BASE}/jasa/customers`, getAuthHeaders()),
    axios.get(`${API_BASE}/jasa/employees`, { ...getAuthHeaders(), params: { active_only: true } }),
    axios.get(`${API_BASE}/jasa/services`, { ...getAuthHeaders(), params: { active_only: true } }),
  ]);
  customers.value = custRes.data.data ?? [];
  employees.value = empRes.data.data ?? [];
  services.value = svcRes.data.data ?? [];
};

onMounted(() => { fetchBookings(); fetchMasterData(); });

const openModal = () => {
  form.value = { customer_id: '', employee_id: '', scheduled_at: '', duration_minutes: 60, notes: '', items: [] };
  error.value = '';
  showModal.value = true;
};

const addItem = (svc: any) => {
  const existing = form.value.items.find(i => i.service_id === svc.id);
  if (existing) { existing.quantity++; return; }
  form.value.items.push({ service_id: svc.id, service_name: svc.name, price: svc.price, quantity: 1 });
};

const removeItem = (idx: number) => form.value.items.splice(idx, 1);

const totalBookingAmount = computed(() =>
  form.value.items.reduce((sum, i) => sum + i.price * i.quantity, 0)
);

const saveBooking = async () => {
  if (!form.value.customer_id || !form.value.scheduled_at || !form.value.items.length) {
    error.value = 'Pelanggan, jadwal, dan minimal 1 layanan wajib diisi';
    return;
  }
  saving.value = true;
  error.value = '';
  try {
    await axios.post(`${API_BASE}/jasa/bookings`, form.value, getAuthHeaders());
    showModal.value = false;
    await fetchBookings();
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal menyimpan booking';
  } finally { saving.value = false; }
};

const updateStatus = async (id: string, status: string) => {
  try {
    await axios.put(`${API_BASE}/jasa/bookings/${id}`, { status }, getAuthHeaders());
    await fetchBookings();
  } catch (e: any) { alert(e.response?.data?.message ?? 'Gagal mengubah status'); }
};

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');

const formatDateTime = (val: string) =>
  new Date(val).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Booking & jadwal <CalendarDays class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Kelola jadwal dan booking layanan pelanggan secara cerdas</p>
      </div>
      <button @click="openModal" class="btn-primary">
        <Plus :size="18" /> <span>Buat booking</span>
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-white shadow-sm p-1.5 flex flex-wrap gap-1.5 w-fit">
      <button
        v-for="opt in statusOptions"
        :key="opt.value"
        @click="filterStatus = opt.value; currentPage = 1; fetchBookings()"
        :class="['px-5 py-2 text-xs font-medium rounded-lg transition-all',
          filterStatus === opt.value ? 'bg-slate-900 text-white shadow-md' : 'bg-transparent text-slate-400 hover:text-slate-600 hover:bg-slate-50']"
      >
        {{ opt.label.toLowerCase() === 'semua status' ? 'Semua status' : opt.label }}
      </button>
    </div>

    <!-- Table -->
    <div class="premium-table-container">
      <div v-if="loading" class="p-20 text-center">
        <Loader2 class="mx-auto text-violet-500 animate-spin mb-4" :size="32" />
        <p class="caption">Sinkronisasi data...</p>
      </div>
      <div v-else-if="!bookings.length" class="p-20 text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-6 transform rotate-12">
            <CalendarDays :size="40" class="text-slate-200" />
        </div>
        <p class="caption">Belum ada booking aktif</p>
      </div>
      <table v-else class="premium-table">
        <thead>
          <tr>
            <th>No. booking</th>
            <th>Pelanggan</th>
            <th>Jadwal</th>
            <th>Pegawai</th>
            <th>Layanan</th>
            <th>Status</th>
            <th class="text-right">Kontrol</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="bk in bookings" :key="bk.id" class="hover:bg-slate-50/50 group animate-in slide-in-bottom duration-500">
            <td class="font-medium text-violet-600 tracking-tight">{{ bk.booking_number }}</td>
            <td>
              <p class="font-medium text-slate-800">{{ bk.customer?.name }}</p>
              <p class="text-[10px] font-normal text-slate-400 mt-0.5">{{ bk.customer?.phone }}</p>
            </td>
            <td>
              <div class="flex items-center gap-2">
                <Clock :size="14" class="text-slate-400" />
                <span class="font-medium text-slate-700">{{ formatDateTime(bk.scheduled_at) }}</span>
              </div>
              <p class="text-[10px] font-normal text-slate-400 mt-1 pl-5">{{ bk.duration_minutes }} mnt</p>
            </td>
            <td>
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[8px] font-medium text-slate-400">
                        {{ bk.employee?.name?.[0] ?? '?' }}
                    </div>
                    <span class="font-normal text-slate-600">{{ bk.employee?.name ?? '—' }}</span>
                </div>
            </td>
            <td>
              <div class="flex flex-wrap gap-1.5">
                <span v-for="item in bk.items?.slice(0,2)" :key="item.id" class="text-[9px] font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md tracking-tight">
                  {{ item.service_name }}
                </span>
                <span v-if="bk.items?.length > 2" class="text-[9px] font-normal text-slate-300">+{{ bk.items.length - 2 }}</span>
              </div>
            </td>
            <td>
              <div class="relative inline-block group/select">
                  <select
                    :value="bk.status"
                    @change="updateStatus(bk.id, ($event.target as HTMLSelectElement).value)"
                    :class="['premium-badge appearance-none pr-8 cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-900/10 border-none', 
                        bk.status === 'completed' ? 'premium-badge-emerald' : 
                        bk.status === 'canceled' ? 'premium-badge-rose' : 
                        bk.status === 'pending' ? 'premium-badge-amber' : 'premium-badge-violet']"
                  >
                    <option v-for="opt in statusOptions.slice(1)" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                  </select>
                  <div class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none opacity-40">
                      <ChevronDown :size="10" />
                  </div>
              </div>
            </td>
            <td class="text-right">
              <button class="w-8 h-8 rounded-lg bg-slate-50 text-slate-400 hover:bg-violet-50 hover:text-violet-600 transition-all flex items-center justify-center ml-auto">
                <ArrowUpRight :size="16" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex items-center justify-between px-5 py-3 border-t border-slate-100">
        <p class="text-xs text-slate-400">Halaman {{ currentPage }} dari {{ totalPages }}</p>
        <div class="flex gap-2">
          <button @click="currentPage--; fetchBookings()" :disabled="currentPage <= 1" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors">
            <ChevronLeft :size="16" />
          </button>
          <button @click="currentPage++; fetchBookings()" :disabled="currentPage >= totalPages" class="p-1.5 rounded-lg hover:bg-slate-100 disabled:opacity-40 transition-colors">
            <ChevronRight :size="16" />
          </button>
        </div>
      </div>
    </div>

    <!-- Create Booking Modal -->
    <Teleport to="body">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col">
          <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="font-medium text-slate-800">Buat booking baru</h3>
            <button @click="showModal = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
              <X :size="18" />
            </button>
          </div>

          <div class="flex-1 overflow-y-auto p-6 space-y-5">
            <div v-if="error" class="bg-rose-50 border border-rose-200 rounded-lg p-3 flex items-center gap-2 text-rose-700 text-sm">
              <AlertCircle :size="16" /> {{ error }}
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Pelanggan <span class="text-rose-500">*</span></label>
                <select v-model="form.customer_id" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400">
                  <option value="">Pilih pelanggan</option>
                  <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Pegawai</label>
                <select v-model="form.employee_id" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400">
                  <option value="">Pilih pegawai</option>
                  <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jadwal <span class="text-rose-500">*</span></label>
                <input v-model="form.scheduled_at" type="datetime-local" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400" />
              </div>
              <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Durasi <span class="text-slate-400 font-normal">(menit)</span></label>
                <input v-model="form.duration_minutes" type="number" min="15" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-right" />
              </div>
            </div>

            <!-- Service Picker -->
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Pilih layanan <span class="text-rose-500">*</span></label>
              <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                <button
                  v-for="svc in services"
                  :key="svc.id"
                  @click="addItem(svc)"
                  class="text-left px-3 py-2 border border-slate-200 rounded-lg hover:border-indigo-400 hover:bg-indigo-50 transition-colors"
                >
                  <p class="text-xs font-medium text-slate-700 truncate">{{ svc.name }}</p>
                  <p class="text-xs text-indigo-600 font-medium">{{ formatCurrency(svc.price) }}</p>
                </button>
              </div>
            </div>

            <!-- Selected Items -->
            <div v-if="form.items.length">
              <label class="block text-sm font-medium text-slate-700 mb-2">Layanan dipilih</label>
              <div class="space-y-2">
                <div v-for="(item, idx) in form.items" :key="idx" class="flex items-center gap-3 bg-slate-50 rounded-lg px-3 py-2">
                  <div class="flex-1">
                    <p class="text-sm font-medium text-slate-700">{{ item.service_name }}</p>
                    <p class="text-xs text-slate-500">{{ formatCurrency(item.price) }} × {{ item.quantity }}</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <button @click="item.quantity = Math.max(1, item.quantity - 1)" class="w-6 h-6 rounded bg-white text-slate-600 text-sm font-medium hover:bg-slate-100 shadow-sm">−</button>
                    <span class="text-sm font-medium w-6 text-center">{{ item.quantity }}</span>
                    <button @click="item.quantity++" class="w-6 h-6 rounded bg-white text-slate-600 text-sm font-medium hover:bg-slate-100 shadow-sm">+</button>
                    <button @click="removeItem(idx)" class="p-1 text-rose-400 hover:text-rose-600 ml-2">
                      <X :size="14" />
                    </button>
                  </div>
                </div>
                <div class="flex justify-between text-sm font-medium text-slate-800 pt-2 border-t border-slate-100">
                  <span>Total estimasi</span>
                  <span class="text-indigo-600">{{ formatCurrency(totalBookingAmount) }}</span>
                </div>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1.5">Catatan</label>
              <textarea v-model="form.notes" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 resize-none" placeholder="Catatan tambahan..."></textarea>
            </div>
          </div>

          <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button @click="showModal = false" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Batal</button>
            <button @click="saveBooking" :disabled="saving" class="btn-primary">
              <Check :size="16" />
              <span>{{ saving ? 'Menyimpan...' : 'Buat booking' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
