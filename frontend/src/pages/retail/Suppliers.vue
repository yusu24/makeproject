<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Search, 
  Plus, 
  Phone, 
  Mail, 
  Edit2, 
  Trash2,
  ExternalLink
} from 'lucide-vue-next';

// State
const suppliers = ref<any[]>([]);
const isLoading = ref(false);
const searchQuery = ref('');

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const isSaving = ref(false);
const editingId = ref<string | null>(null);

const form = ref({
    name: '',
    contact: '',
    phone: '',
    email: '',
    address: '',
    status: 'Active'
});

const fetchSuppliers = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/retail/suppliers');
        // Correctly handle paginated response
        suppliers.value = response.data?.data || [];
    } catch (error) {
        console.error('Failed to fetch suppliers:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchSuppliers);

const filteredSuppliers = computed(() => {
  return suppliers.value.filter(s => 
    s.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
    (s.contact && s.contact.toLowerCase().includes(searchQuery.value.toLowerCase()))
  );
});

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.value = { name: '', contact: '', phone: '', email: '', address: '', status: 'Active' };
    showModal.value = true;
};

const openEditModal = (supplier: any) => {
    isEditing.value = true;
    editingId.value = supplier.id;
    form.value = {
        name: supplier.name,
        contact: supplier.contact,
        phone: supplier.phone,
        email: supplier.email,
        address: supplier.address,
        status: supplier.status
    };
    showModal.value = true;
};

const saveSupplier = async () => {
    if (!form.value.name) {
        alert('Nama supplier wajib diisi!');
        return;
    }

    isSaving.value = true;
    try {
        if (isEditing.value && editingId.value) {
            await api.put(`/retail/suppliers/${editingId.value}`, form.value);
            alert('Supplier berhasil diperbarui');
        } else {
            await api.post('/retail/suppliers', form.value);
            alert('Supplier berhasil ditambahkan');
        }
        
        showModal.value = false;
        await fetchSuppliers();
    } catch (error: any) {
        console.error('Failed to save supplier:', error);
        alert('Gagal menyimpan supplier: ' + (error.response?.data?.message || 'Unknown error'));
    } finally {
        isSaving.value = false;
    }
};

const deleteSupplier = async (id: string) => {
    if (confirm('Apakah Anda yakin ingin menghapus supplier ini?')) {
        try {
            await api.delete(`/retail/suppliers/${id}`);
            suppliers.value = suppliers.value.filter(s => s.id !== id);
        } catch (error) {
            console.error('Failed to delete supplier:', error);
            alert('Gagal menghapus supplier');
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
        <span class="hidden md:inline">Tambah Supplier</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1 max-w-md">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari nama supplier atau kontak..." 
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
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Info Supplier</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Kontak</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Info Kontak</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden lg:table-cell">Alamat</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden sm:table-cell">Status</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-if="isLoading" class="animate-pulse">
                        <td colspan="6" class="p-8 text-center text-slate-400">Memuat data...</td>
                    </tr>
                    <tr v-else-if="filteredSuppliers.length === 0" class="hover:bg-slate-50 transition-colors">
                        <td colspan="6" class="p-8 text-center text-slate-400">Tidak ada data supplier.</td>
                    </tr>
                    <tr v-else v-for="supplier in filteredSuppliers" :key="supplier.id" class="hover:bg-slate-50 transition-colors group">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-indigo-50 rounded-xl flex items-center justify-center font-bold text-indigo-600 border border-indigo-100 uppercase">
                                    {{ supplier.name.charAt(0) }}
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">{{ supplier.name }}</h3>
                                </div>
                            </div>
                        </td>
                        <td class="p-4 text-sm text-slate-600 hidden md:table-cell">{{ supplier.contact || '-' }}</td>
                        <td class="p-4">
                            <div class="flex flex-col gap-1 text-sm text-slate-600">
                                <div class="flex items-center gap-2 font-medium">
                                    <Phone :size="14" class="text-slate-400" />
                                    {{ supplier.phone || '-' }}
                                </div>
                                <div class="flex items-center gap-2 hidden sm:flex">
                                    <Mail :size="14" class="text-slate-400" />
                                    {{ supplier.email || '-' }}
                                </div>
                            </div>
                        </td>
                        <td class="p-4 text-sm text-slate-600 max-w-xs hidden lg:table-cell">
                            <p class="line-clamp-3 leading-relaxed">{{ supplier.address || '-' }}</p>
                        </td>
                        <td class="p-4 hidden sm:table-cell">
                            <span :class="['px-2 py-1 rounded-full text-xs font-medium border', supplier.status === 'Active' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-slate-50 text-slate-600 border-slate-100']">
                                {{ supplier.status }}
                            </span>
                        </td>
                        <td class="p-4 text-right">
                             <div class="flex justify-end gap-2">
                                <button class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Riwayat Pembelian">
                                    <ExternalLink :size="16" />
                                </button>
                                <button @click="openEditModal(supplier)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Edit">
                                    <Edit2 :size="16" />
                                </button>
                                <button @click="deleteSupplier(supplier.id)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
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
                <h3 class="text-lg font-bold text-slate-800">{{ isEditing ? 'Edit Supplier' : 'Tambah Supplier Baru' }}</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 transition-colors">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Perusahaan / Supplier</label>
                    <input v-model="form.name" type="text" class="input-field w-full" placeholder="Contoh: PT Sumber Rejeki" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kontak</label>
                        <input v-model="form.contact" type="text" class="input-field w-full" placeholder="Nama Sales / PIC" />
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                        <input v-model="form.phone" type="text" class="input-field w-full" placeholder="08xx-xxxx-xxxx" />
                    </div>
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input v-model="form.email" type="email" class="input-field w-full" placeholder="email@supplier.com" />
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <textarea v-model="form.address" rows="3" class="input-field w-full" placeholder="Alamat lengkap supplier"></textarea>
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                    <select v-model="form.status" class="input-field w-full">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="p-6 border-t border-slate-100 flex justify-end gap-3 bg-slate-50">
                <button @click="showModal = false" class="px-4 py-2 text-slate-600 hover:text-slate-800 transition-colors">Batal</button>
                <button @click="saveSupplier" :disabled="isSaving" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium shadow-lg shadow-indigo-500/20 flex items-center gap-2">
                    <span v-if="isSaving">Menyimpan...</span>
                    <span v-else>Simpan Supplier</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
