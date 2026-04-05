<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Search, 
  Plus, 
  Filter, 
  Edit2, 
  Trash2,
  Tag,
  Calendar,
  CheckCircle,
  XCircle
} from 'lucide-vue-next';

// Data State
const discounts = ref<any[]>([]);
const products = ref<any[]>([]);
const isLoading = ref(false);
const searchQuery = ref('');
const statusFilter = ref('All');

const fetchDiscounts = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/retail/product-discounts');
        discounts.value = response.data;
    } catch (error) {
        console.error('Failed to fetch discounts:', error);
    } finally {
        isLoading.value = false;
    }
};

const fetchProducts = async () => {
    try {
        const response: any = await api.get('/retail/products?per_page=1000');
        products.value = response.data?.data || [];
    } catch (error) {
        console.error('Failed to fetch products:', error);
    }
};

onMounted(() => {
    fetchDiscounts();
    fetchProducts();
});

const filteredDiscounts = computed(() => {
  return discounts.value.filter(d => {
    const productName = d.product?.name?.toLowerCase() || '';
    const matchesSearch = productName.includes(searchQuery.value.toLowerCase());
    
    let matchesFilter = true;
    const today = new Date().toISOString().split('T')[0] || '';
    
    if (statusFilter.value === 'Active') {
        matchesFilter = d.is_active && d.start_date <= today && d.end_date >= today;
    } else if (statusFilter.value === 'Inactive') {
        matchesFilter = !d.is_active || d.end_date < today;
    } else if (statusFilter.value === 'Scheduled') {
        matchesFilter = d.start_date > today;
    }
    
    return matchesSearch && matchesFilter;
  });
});

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(value);
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric'
    });
};

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref<number | null>(null);
const form = ref({
    product_id: '',
    type: 'percent',
    value: 0,
    start_date: new Date().toISOString().split('T')[0],
    end_date: new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
    is_active: true
});

const openAddModal = () => {
    isEditing.value = false;
    form.value = { 
        product_id: '', 
        type: 'percent', 
        value: 0, 
        start_date: new Date().toISOString().split('T')[0], 
        end_date: new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0], 
        is_active: true 
    };
    showModal.value = true;
};

const openEditModal = (discount: any) => {
    isEditing.value = true;
    editingId.value = discount.id;
    form.value = { 
        product_id: discount.product_id, 
        type: discount.type, 
        value: Number(discount.value), 
        start_date: discount.start_date, 
        end_date: discount.end_date, 
        is_active: Boolean(discount.is_active) 
    };
    showModal.value = true;
};

const deleteDiscount = async (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus diskon ini?')) {
        try {
            await api.delete(`/retail/product-discounts/${id}`);
            discounts.value = discounts.value.filter(d => d.id !== id);
        } catch (error) {
            alert('Gagal menghapus diskon');
        }
    }
};

const saveDiscount = async () => {
    if (!form.value.product_id) {
        alert('Produk wajib dipilih!');
        return;
    }
    if (form.value.value <= 0) {
        alert('Nilai diskon harus lebih dari 0');
        return;
    }

    try {
        const payload = {
            ...form.value,
            value: Number(form.value.value),
            is_active: form.value.is_active ? 1 : 0
        };

        if (isEditing.value && editingId.value) {
            await api.put(`/retail/product-discounts/${editingId.value}`, payload);
            fetchDiscounts(); // Refresh to get updated relations
        } else {
            await api.post('/retail/product-discounts', payload);
            fetchDiscounts();
        }
        showModal.value = false;
    } catch (error: any) {
        console.error('Failed to save discount:', error);
        alert(error.response?.data?.message || 'Gagal menyimpan diskon');
    }
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="openAddModal" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        <span class="hidden md:inline">Tambah Diskon</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari produk..." 
          class="input-field w-full pl-10"
        />
      </div>
      <div class="flex items-center gap-2">
         <div class="relative">
             <select v-model="statusFilter" class="appearance-none bg-white border border-slate-200 text-slate-600 py-2 pl-4 pr-10 rounded-xl hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-all cursor-pointer font-medium text-sm">
                 <option value="All">Semua Status</option>
                 <option value="Active">Aktif</option>
                 <option value="Scheduled">Terjadwal</option>
                 <option value="Inactive">Tidak Aktif/Berakhir</option>
             </select>
             <Filter :size="16" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
         </div>
      </div>
    </div>

    <!-- Table -->
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe / Nilai</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Periode</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="discount in filteredDiscounts" :key="discount.id" class="hover:bg-slate-50/80 transition-colors group">
                        <td class="px-6 py-4">
                            <span class="font-bold text-slate-700">{{ discount.product?.name || 'Unknown Product' }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span :class="[
                                    'text-xs font-bold px-2 py-1 rounded-md border',
                                    discount.type === 'percent' 
                                        ? 'bg-amber-50 text-amber-600 border-amber-100' 
                                        : 'bg-emerald-50 text-emerald-600 border-emerald-100'
                                ]">
                                    {{ discount.type === 'percent' ? '%' : 'Rp' }}
                                </span>
                                <span class="font-bold text-slate-800">
                                    {{ discount.type === 'percent' ? `${discount.value}%` : formatCurrency(discount.value) }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500">
                            <div class="flex items-center gap-2">
                                <Calendar :size="14" class="text-slate-400" />
                                <span>{{ formatDate(discount.start_date) }} - {{ formatDate(discount.end_date) }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                             <div class="flex items-center gap-1.5">
                                <CheckCircle v-if="discount.is_active" :size="16" class="text-emerald-500" />
                                <XCircle v-else :size="16" class="text-slate-400" />
                                <span :class="discount.is_active ? 'text-emerald-700 font-bold' : 'text-slate-500'">
                                    {{ discount.is_active ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button @click="openEditModal(discount)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Edit">
                                    <Edit2 :size="16" />
                                </button>
                                <button @click="deleteDiscount(discount.id)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filteredDiscounts.length === 0">
                        <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                            <div class="flex flex-col items-center gap-2">
                                <Tag :size="48" class="text-slate-200" />
                                <p class="text-lg font-medium text-slate-400">Belum ada diskon ditemukan</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">{{ isEditing ? 'Edit Diskon' : 'Tambah Diskon' }}</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 transition-colors">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Produk</label>
                    <div class="relative">
                        <select v-model="form.product_id" class="input-field w-full appearance-none">
                            <option value="" disabled>Pilih Produk</option>
                            <option v-for="prod in products" :key="prod.id" :value="prod.id">
                                {{ prod.name }} ({{ formatCurrency(prod.price) }})
                            </option>
                        </select>
                         <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tipe Diskon</label>
                        <select v-model="form.type" class="input-field w-full">
                            <option value="percent">Persentase (%)</option>
                            <option value="fixed">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nilai</label>
                        <div class="relative">
                             <span v-if="form.type === 'fixed'" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold">Rp</span>
                            <input v-model="form.value" type="number" :class="['input-field w-full', form.type === 'fixed' ? 'pl-8' : '']" />
                            <span v-if="form.type === 'percent'" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold">%</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Mulai Tanggal</label>
                        <input v-model="form.start_date" type="date" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Sampai Tanggal</label>
                        <input v-model="form.end_date" type="date" class="input-field w-full" />
                    </div>
                </div>

                <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-slate-100">
                    <button 
                        @click="form.is_active = !form.is_active"
                        :class="[
                            'relative w-11 h-6 rounded-full transition-colors flex-shrink-0',
                            form.is_active ? 'bg-indigo-600' : 'bg-slate-300'
                        ]"
                    >
                        <span 
                            :class="[
                                'absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform',
                                form.is_active ? 'left-6' : 'left-1'
                            ]"
                        ></span>
                    </button>
                    <span class="text-sm font-medium text-slate-700">Status Aktif</span>
                </div>
            </div>
            <div class="p-6 border-t border-slate-100 flex justify-end gap-3 bg-slate-50">
                <button @click="showModal = false" class="px-4 py-2 text-slate-600 hover:text-slate-800 transition-colors">Batal</button>
                <button @click="saveDiscount" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium shadow-lg shadow-indigo-500/20">Simpan</button>
            </div>
        </div>
    </div>
  </div>
</template>
