<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Search, 
  Plus, 
  Filter, 
  Edit2, 
  Trash2,
  FolderOpen
} from 'lucide-vue-next';

// Data State
const categories = ref<any[]>([]);
const isLoading = ref(false);
const searchQuery = ref('');
const statusFilter = ref('All');

const fetchCategories = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/retail/categories');
        const items = response.data;
        categories.value = items.map((cat: any) => ({
            ...cat,
            products: 0 // Backend doesn't return product count yet
        }));
    } catch (error) {
        console.error('Failed to fetch categories:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchCategories);

const filteredCategories = computed(() => {
  return categories.value.filter(cat => {
    const matchesSearch = cat.name.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchesFilter = statusFilter.value === 'All' || cat.status === statusFilter.value;
    return matchesSearch && matchesFilter;
  });
});

// Modal State
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref<number | null>(null);
const form = ref({
    name: '',
    description: '',
    status: 'Active'
});

const openAddModal = () => {
    isEditing.value = false;
    form.value = { name: '', description: '', status: 'Active' };
    showModal.value = true;
};

const openEditModal = (category: any) => {
    isEditing.value = true;
    editingId.value = category.id;
    form.value = { 
        name: category.name, 
        description: category.description || '', 
        status: category.status 
    };
    showModal.value = true;
};

const deleteCategory = async (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
        try {
            await api.delete(`/retail/categories/${id}`);
            categories.value = categories.value.filter(cat => cat.id !== id);
        } catch (error) {
            alert('Gagal menghapus kategori');
        }
    }
};

const saveCategory = async () => {
    if (!form.value.name) {
        alert('Nama kategori wajib diisi!');
        return;
    }

    try {
        if (isEditing.value && editingId.value) {
            await api.put(`/retail/categories/${editingId.value}`, form.value);
            const index = categories.value.findIndex(c => c.id === editingId.value);
            if (index !== -1) {
                categories.value[index] = {
                    ...categories.value[index],
                    ...form.value
                };
            }
        } else {
            const response: any = await api.post('/retail/categories', form.value);
            categories.value.push({
                ...response.data,
                products: 0
            });
        }
        showModal.value = false;
    } catch (error: any) {
        console.error('Failed to save category:', error);
        
        let message = 'Gagal menyimpan kategori';
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            const keys = Object.keys(errors);
            if (keys.length > 0) {
            const firstKey = keys[0];
            if (firstKey) {
                message = (errors as any)[firstKey][0];
            }
            }
        } else if (error.response?.data?.message) {
            message = error.response.data.message;
        }
        
        alert(message);
    }
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="openAddModal" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        <span class="hidden md:inline">Tambah Kategori</span>
      </button>
    </div>

    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari kategori..." 
          class="input-field w-full pl-10"
        />
      </div>
      <div class="flex items-center gap-2">
         <div class="relative">
             <select v-model="statusFilter" class="appearance-none bg-white border border-slate-200 text-slate-600 py-2 pl-4 pr-10 rounded-xl hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-all cursor-pointer font-medium text-sm">
                 <option value="All">Semua Status</option>
                 <option value="Active">Active</option>
                 <option value="Inactive">Inactive</option>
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
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Kategori</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Deskripsi</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="cat in filteredCategories" :key="cat.id" class="hover:bg-slate-50/80 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center border border-indigo-100 font-bold text-indigo-600 group-hover:scale-110 transition-transform">
                                    {{ cat.name.charAt(0) }}
                                </div>
                                <span class="font-semibold text-slate-800">{{ cat.name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500 max-w-md hidden lg:table-cell">
                            <p class="truncate">{{ cat.description || 'Tidak ada deskripsi' }}</p>
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap hidden sm:table-cell">
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-600 text-xs font-medium border border-indigo-100">
                                {{ cat.products }} Produk
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm whitespace-nowrap hidden md:table-cell">
                            <span :class="[
                                'text-xs font-bold px-3 py-1 rounded-full border',
                                cat.status === 'Active' 
                                    ? 'bg-emerald-50 text-emerald-600 border-emerald-100' 
                                    : 'bg-rose-50 text-rose-600 border-rose-100'
                            ]">
                                {{ cat.status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button @click="openEditModal(cat)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Edit">
                                    <Edit2 :size="16" />
                                </button>
                                <button @click="deleteCategory(cat.id)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filteredCategories.length === 0">
                        <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                            <div class="flex flex-col items-center gap-2">
                                <FolderOpen :size="48" class="text-slate-200" />
                                <p class="text-lg font-medium text-slate-400">Belum ada kategori ditemukan</p>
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
                <h3 class="text-lg font-bold text-slate-800">{{ isEditing ? 'Edit Kategori' : 'Tambah Kategori' }}</h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 transition-colors">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kategori</label>
                    <input v-model="form.name" type="text" class="input-field w-full" placeholder="Contoh: Makanan Ringan" />
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                    <textarea v-model="form.description" rows="3" class="input-field w-full" placeholder="Deskripsi singkat kategori..."></textarea>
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
                <button @click="saveCategory" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-medium shadow-lg shadow-indigo-500/20">Simpan</button>
            </div>
        </div>
    </div>
  </div>
</template>
