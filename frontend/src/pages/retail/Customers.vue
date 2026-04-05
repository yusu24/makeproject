<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Search, 
  Plus, 
  Phone, 
  Mail, 
  ShoppingBag, 
  Award,
  Edit2,
  Trash2
} from 'lucide-vue-next';

// State
const customers = ref<any[]>([]);
const isLoading = ref(false);
const searchQuery = ref('');

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const isSaving = ref(false);
const editingId = ref<string | null>(null);

const form = ref({
    name: '',
    phone: '',
    email: '',
    address: ''
});

const fetchCustomers = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/retail/customers');
        // Correctly handle paginated response
        customers.value = response.data?.data || [];
    } catch (error) {
        console.error('Failed to fetch customers:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchCustomers);

const filteredCustomers = computed(() => {
  return customers.value.filter(c => 
    c.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
    (c.phone && c.phone.includes(searchQuery.value)) ||
    (c.email && c.email.toLowerCase().includes(searchQuery.value.toLowerCase()))
  );
});

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
};

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.value = { name: '', phone: '', email: '', address: '' };
    showModal.value = true;
};

const openEditModal = (customer: any) => {
    isEditing.value = true;
    editingId.value = customer.id;
    form.value = {
        name: customer.name,
        phone: customer.phone,
        email: customer.email,
        address: customer.address
    };
    showModal.value = true;
};

const saveCustomer = async () => {
    if (!form.value.name) {
        alert('Nama pelanggan wajib diisi!');
        return;
    }

    isSaving.value = true;
    try {
        if (isEditing.value && editingId.value) {
            await api.put(`/retail/customers/${editingId.value}`, form.value);
            alert('Pelanggan berhasil diperbarui');
        } else {
            await api.post('/retail/customers', form.value);
            alert('Pelanggan berhasil ditambahkan');
        }
        
        showModal.value = false;
        await fetchCustomers();
    } catch (error: any) {
        console.error('Failed to save customer:', error);
        alert('Gagal menyimpan pelanggan: ' + (error.response?.data?.message || 'Unknown error'));
    } finally {
        isSaving.value = false;
    }
};

const deleteCustomer = async (id: string) => {
    if (confirm('Apakah Anda yakin ingin menghapus pelanggan ini?')) {
        try {
            await api.delete(`/retail/customers/${id}`);
            customers.value = customers.value.filter(c => c.id !== id);
        } catch (error) {
            console.error('Failed to delete customer:', error);
            alert('Gagal menghapus pelanggan');
        }
    }
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="openAddModal" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        <span class="hidden md:inline">Tambah Pelanggan</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1 max-w-md">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari nama, telepon, atau email..." 
          class="input-field w-full pl-10"
        />
      </div>
    </div>

    <!-- Table -->
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Pelanggan</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Kontak</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden lg:table-cell">Alamat</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden sm:table-cell">Total Belanja</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Poin</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-center hidden md:table-cell">Kunjungan</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-if="isLoading" class="animate-pulse">
                        <td colspan="7" class="p-8 text-center text-slate-400">Memuat data...</td>
                    </tr>
                    <tr v-else-if="filteredCustomers.length === 0" class="hover:bg-slate-50 transition-colors">
                        <td colspan="7" class="p-8 text-center text-slate-400">Tidak ada data pelanggan.</td>
                    </tr>
                    <tr v-else v-for="customer in filteredCustomers" :key="customer.id" class="hover:bg-slate-50 transition-colors group">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-indigo-50 rounded-full flex items-center justify-center font-bold text-indigo-600 border border-indigo-100 uppercase">
                                    {{ customer.name.charAt(0) }}
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">{{ customer.name }}</h3>
                                    <p class="text-xs text-slate-500">Member sejak {{ new Date(customer.created_at).getFullYear() }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                             <div class="flex flex-col gap-1 text-sm text-slate-600">
                                <div class="flex items-center gap-2">
                                    <Phone :size="14" class="text-slate-400" />
                                    {{ customer.phone || '-' }}
                                </div>
                                <div class="flex items-center gap-2">
                                    <Mail :size="14" class="text-slate-400" />
                                    {{ customer.email || '-' }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4 text-sm text-slate-600 max-w-xs truncate hidden lg:table-cell">{{ customer.address || '-' }}</td>
                        <td class="p-4 text-sm font-medium text-slate-800 hidden sm:table-cell">{{ formatCurrency(customer.total_spent) }}</td>
                        <td class="p-4 hidden md:table-cell">
                             <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-100">
                                <Award :size="12" />
                                {{ customer.points || 0 }} Poin
                            </span>
                        </td>
                        <td class="p-4 text-sm text-slate-600 text-center hidden md:table-cell">{{ customer.visits || 0 }}x</td>
                        <td class="p-4 text-right">
                             <div class="flex justify-end gap-2">
                                <button class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Riwayat Belanja">
                                    <ShoppingBag :size="16" />
                                </button>
                                <button @click="openEditModal(customer)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Edit">
                                    <Edit2 :size="16" />
                                </button>
                                <button @click="deleteCustomer(customer.id)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl animate-in fade-in zoom-in duration-200">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-800">{{ isEditing ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru' }}</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 transition-colors">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                    <input v-model="form.name" type="text" class="input-field w-full" placeholder="Contoh: Budi Santoso" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                        <input v-model="form.phone" type="text" class="input-field w-full" placeholder="08xx-xxxx-xxxx" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email (Opsional)</label>
                        <input v-model="form.email" type="email" class="input-field w-full" placeholder="email@contoh.com" />
                    </div>
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <textarea v-model="form.address" rows="2" class="input-field w-full" placeholder="Alamat pelanggan"></textarea>
                </div>
            </div>
            <div class="p-6 border-t border-slate-100 flex justify-end gap-3 bg-slate-50">
                <button @click="showModal = false" class="px-4 py-2 text-slate-600 hover:text-slate-800 transition-colors">Batal</button>
                <button @click="saveCustomer" :disabled="isSaving" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium shadow-lg shadow-indigo-500/20 flex items-center gap-2">
                    <span v-if="isSaving">Menyimpan...</span>
                    <span v-else>Simpan Data</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
