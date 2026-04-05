<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { 
  Database, 
  Plus, 
  Search, 
  Edit2, 
  Trash2, 
  MapPin, 
  Package, 
  Truck, 
  Fish, 
  Dog, 
  Loader2,
  AlertCircle
} from 'lucide-vue-next';
import api from '../../core/api/api';

const activeTab = ref('types');
const isLoading = ref(false);
const searchQuery = ref('');

// Data states
const types = ref<any[]>([]);
const locations = ref<any[]>([]);
const products = ref<any[]>([]);
const suppliers = ref<any[]>([]);

// Modal states
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref<string | null>(null);

// Form states
const typeForm = ref({ name: '', category: 'fish', icon: 'fish', description: '' });
const locationForm = ref({ name: '', type: 'pool', capacity: 0, unit: 'm3', description: '' });
const productForm = ref({ name: '', type: 'feed', unit: 'kg', current_stock: 0, min_stock: 0 });
const supplierForm = ref({ name: '', contact: '', address: '', type: 'seed' });

const fetchData = async () => {
    isLoading.value = true;
    try {
        if (activeTab.value === 'types') {
            const res: any = await api.get('/budidaya/types');
            types.value = res.data.data || res.data;
        } else if (activeTab.value === 'locations') {
            const res: any = await api.get('/budidaya/locations');
            locations.value = res.data.data || res.data;
        } else if (activeTab.value === 'products') {
            const res: any = await api.get('/budidaya/products');
            products.value = res.data.data || res.data;
        } else if (activeTab.value === 'suppliers') {
            const res: any = await api.get('/budidaya/suppliers');
            suppliers.value = res.data.data || res.data;
        }
    } catch (error) {
        console.error('Fetch error:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);
watch(activeTab, () => {
    searchQuery.value = '';
    fetchData();
});

const filteredData = computed(() => {
    const data = (activeTab.value === 'types' ? types.value : 
                 activeTab.value === 'locations' ? locations.value :
                 activeTab.value === 'products' ? products.value :
                 suppliers.value) || [];
    
    const q = searchQuery.value.toLowerCase();
    return data.filter((i: any) => i.name?.toLowerCase().includes(q));
});

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    if (activeTab.value === 'types') typeForm.value = { name: '', category: 'fish', icon: 'fish', description: '' };
    if (activeTab.value === 'locations') locationForm.value = { name: '', type: 'pool', capacity: 0, unit: 'm3', description: '' };
    if (activeTab.value === 'products') productForm.value = { name: '', type: 'feed', unit: 'kg', current_stock: 0, min_stock: 0 };
    if (activeTab.value === 'suppliers') supplierForm.value = { name: '', contact: '', address: '', type: 'seed' };
    showModal.value = true;
};

const openEditModal = (item: any) => {
    isEditing.value = true;
    editingId.value = item.id;
    if (activeTab.value === 'types') typeForm.value = { ...item };
    if (activeTab.value === 'locations') locationForm.value = { ...item };
    if (activeTab.value === 'products') productForm.value = { ...item };
    if (activeTab.value === 'suppliers') supplierForm.value = { ...item };
    showModal.value = true;
};

const handleSave = async () => {
    try {
        let endpoint = `/budidaya/${activeTab.value}`;
        let payload = {};
        
        // Clean payload to only include fillable fields and normalize enums
        if (activeTab.value === 'types') {
            payload = {
                name: typeForm.value.name,
                category: typeForm.value.category?.toLowerCase(),
                icon: typeForm.value.icon,
                description: typeForm.value.description
            };
        } else if (activeTab.value === 'locations') {
            payload = {
                name: locationForm.value.name,
                type: locationForm.value.type?.toLowerCase(),
                capacity: locationForm.value.capacity,
                unit: locationForm.value.unit,
                description: locationForm.value.description
            };
        } else if (activeTab.value === 'products') {
            payload = {
                name: productForm.value.name,
                type: productForm.value.type?.toLowerCase(),
                unit: productForm.value.unit,
                current_stock: productForm.value.current_stock,
                min_stock: productForm.value.min_stock
            };
        } else if (activeTab.value === 'suppliers') {
            payload = {
                name: supplierForm.value.name,
                contact: supplierForm.value.contact,
                address: supplierForm.value.address,
                type: supplierForm.value.type?.toLowerCase()
            };
        }

        if (isEditing.value && editingId.value) {
            await api.put(`${endpoint}/${editingId.value}`, payload);
        } else {
            await api.post(endpoint, payload);
        }
        showModal.value = false;
        fetchData();
    } catch (error: any) {
        console.error('Save error:', error);
        const errorMsg = error.response?.data?.message || error.response?.data?.error || 'Pastikan seluruh input valid.';
        const validationDetail = error.response?.data?.errors ? '\n' + Object.values(error.response.data.errors).flat().join('\n') : '';
        alert(`Gagal menyimpan data: ${errorMsg}${validationDetail}`);
    }
};

const handleDelete = async (id: string) => {
    if (!confirm('Hapus data ini?')) return;
    try {
        await api.delete(`/budidaya/${activeTab.value}/${id}`);
        fetchData();
    } catch (error) {
        console.error('Delete error:', error);
        alert('Gagal menghapus data');
    }
};
</script>

<template>
  <div class="space-y-8 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <div class="flex justify-end gap-6 px-4 sm:px-0">
      <button @click="openAddModal" class="h-10 px-5 bg-emerald-600 text-white rounded-lg font-medium text-sm flex items-center justify-center gap-2 hover:bg-emerald-700 transition-colors shadow-sm">
        <Plus :size="18" />
        Tambah Data Baru
      </button>
    </div>

    <!-- Enhanced Tabs -->
    <div class="flex flex-wrap gap-2 p-1.5 bg-slate-100 rounded-[1.5rem] w-full lg:w-fit border border-slate-200 shadow-inner">
      <button 
        v-for="tab in [
            { id: 'types', label: 'Komoditas', icon: Fish },
            { id: 'locations', label: 'Lokasi (Kolam/Kandang)', icon: MapPin },
            { id: 'products', label: 'Produk Penunjang', icon: Package },
            { id: 'suppliers', label: 'Supplier', icon: Truck }
        ]"
        :key="tab.id"
        @click="activeTab = tab.id"
        :class="[
            'flex items-center gap-2 px-6 py-3 rounded-xl text-sm font-bold transition-all duration-300',
            activeTab === tab.id 
                ? 'bg-white text-emerald-600 shadow-lg shadow-emerald-500/10 border border-emerald-100' 
                : 'text-slate-500 hover:text-slate-700 hover:bg-white/50'
        ]"
      >
        <component :is="tab.icon" :size="18" />
        {{ tab.label }}
      </button>
    </div>

    <!-- Content Card -->
    <div class="bg-white rounded-2xl sm:rounded-[2.5rem] border border-slate-100 shadow-2xl shadow-slate-200/50 overflow-hidden min-h-[500px] flex flex-col mx-4 sm:mx-0">
        <!-- Toolbar -->
        <div class="p-8 border-b border-slate-50 flex flex-col md:flex-row items-center justify-between gap-6 bg-slate-50/30 backdrop-blur-sm">
            <div class="relative w-full md:w-96 group">
                <Search class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-emerald-500 transition-colors" :size="20" />
                <input 
                    v-model="searchQuery"
                    type="text" 
                    placeholder="Cari data master..." 
                    class="w-full pl-14 pr-6 py-4 bg-white border-2 border-slate-100 rounded-2xl text-sm focus:outline-none focus:ring-4 focus:ring-emerald-500/5 focus:border-emerald-500 transition-all font-medium"
                >
            </div>
            <div class="flex items-center gap-4 text-slate-400">
                <span class="text-xs font-semibold text-slate-400">{{ filteredData.length }} Total Item</span>
            </div>
        </div>

        <!-- Dynamic Table Area -->
        <div class="flex-1 relative">
            <div v-if="isLoading" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
                <Loader2 class="text-emerald-500 animate-spin mb-4" :size="48" />
                <p class="font-semibold text-slate-400 text-xs text-center">Memuat Data...</p>
            </div>

            <div v-if="filteredData.length === 0 && !isLoading" class="p-20 text-center flex flex-col items-center">
                <div class="w-24 h-24 bg-slate-50 rounded-full flex items-center justify-center mb-6">
                    <Database :size="40" class="text-slate-200" />
                </div>
                <h3 class="text-xl font-bold text-slate-800">Tidak Ada Data</h3>
                <p class="text-slate-400 mt-2 font-medium max-w-xs text-sm">Belum ada data {{ activeTab }} yang tersedia atau pencarian tidak ditemukan.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th v-if="activeTab === 'types'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Komoditas</th>
                            <th v-if="activeTab === 'types'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400 text-center">Kategori</th>
                            
                            <th v-if="activeTab === 'locations'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Nama Lokasi</th>
                            <th v-if="activeTab === 'locations'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400 text-center">Kapasitas</th>

                            <th v-if="activeTab === 'products'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Produk</th>
                            <th v-if="activeTab === 'products'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400 text-center">Stok</th>

                            <th v-if="activeTab === 'suppliers'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Supplier</th>
                            <th v-if="activeTab === 'suppliers'" class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Kontak</th>

                            <th class="px-8 py-6 text-[10px] font-semibold uppercase tracking-wider text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <tr v-for="item in filteredData" :key="item.id" class="group hover:bg-slate-50/50 transition-all duration-300">
                            <!-- Types Cells -->
                            <td v-if="activeTab === 'types'" class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 bg-emerald-50 rounded-2xl flex items-center justify-center border border-emerald-100 text-emerald-600 transition-transform group-hover:scale-110 duration-500">
                                        <component :is="item.category?.toLowerCase() === 'fish' ? Fish : Dog" :size="20" />
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 tracking-tight">{{ item.name }}</p>
                                        <p class="text-xs font-medium text-slate-400 line-clamp-1 italic">{{ item.description || 'Tidak ada deskripsi' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td v-if="activeTab === 'types'" class="px-8 py-6 text-center">
                                <span :class="['px-3 py-1 rounded-lg text-[10px] font-bold border uppercase', item.category?.toLowerCase() === 'fish' ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-orange-50 text-orange-600 border-orange-100']">
                                    {{ item.category }}
                                </span>
                            </td>

                            <!-- Locations Cells -->
                            <td v-if="activeTab === 'locations'" class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 bg-indigo-50 rounded-2xl flex items-center justify-center border border-indigo-100 text-indigo-600 group-hover:scale-110 transition-transform duration-500">
                                        <MapPin :size="20" />
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 tracking-tight">{{ item.name }}</p>
                                        <p class="text-[10px] font-medium text-slate-400 italic">{{ item.type }}</p>
                                    </div>
                                </div>
                            </td>
                            <td v-if="activeTab === 'locations'" class="px-8 py-6 font-bold text-slate-600 tracking-tight text-center">
                                {{ item.capacity }} {{ item.unit }}
                            </td>

                            <!-- Products Cells -->
                            <td v-if="activeTab === 'products'" class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center border border-amber-100 text-amber-600 group-hover:scale-110 transition-transform duration-500">
                                        <Package :size="20" />
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 tracking-tight">{{ item.name }}</p>
                                        <p class="text-[10px] font-medium text-slate-400 italic">{{ item.type }}</p>
                                    </div>
                                </div>
                            </td>
                            <td v-if="activeTab === 'products'" class="px-8 py-6 text-center">
                                <div class="flex items-center justify-center gap-3">
                                    <span :class="['font-bold text-lg tracking-tight', item.current_stock <= item.min_stock ? 'text-rose-600' : 'text-slate-800']">
                                        {{ item.current_stock }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-400 italic">/ min {{ item.min_stock }} {{ item.unit }}</span>
                                    <AlertCircle v-if="item.current_stock <= item.min_stock" class="text-rose-500 animate-pulse" :size="16" />
                                </div>
                            </td>

                            <!-- Suppliers Cells -->
                            <td v-if="activeTab === 'suppliers'" class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 bg-rose-50 rounded-2xl flex items-center justify-center border border-rose-100 text-rose-600 group-hover:scale-110 transition-transform duration-500">
                                        <Truck :size="20" />
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 tracking-tight">{{ item.name }}</p>
                                        <p class="text-[10px] font-medium text-slate-400 italic">{{ item.type }}</p>
                                    </div>
                                </div>
                            </td>
                            <td v-if="activeTab === 'suppliers'" class="px-8 py-6">
                                <p class="text-sm font-bold text-slate-600">{{ item.contact }}</p>
                                <p class="text-[10px] font-medium text-slate-400 mt-1 italic line-clamp-1">{{ item.address }}</p>
                            </td>

                            <!-- Common Actions -->
                            <td class="px-8 py-6 text-right">
                                <div class="flex justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button @click="openEditModal(item)" class="p-3 bg-white border border-slate-200 text-slate-400 hover:text-indigo-600 hover:border-indigo-200 hover:shadow-lg rounded-xl transition-all" title="Edit">
                                        <Edit2 :size="16" stroke-width="3" />
                                    </button>
                                    <button @click="handleDelete(item.id)" class="p-3 bg-white border border-slate-200 text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:shadow-lg rounded-xl transition-all" title="Hapus">
                                        <Trash2 :size="16" stroke-width="3" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Enhanced Modal -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md">
        <div class="bg-white rounded-3xl sm:rounded-[2.5rem] w-full max-w-lg overflow-hidden shadow-[0_25px_50px_-12px_rgba(0,0,0,0.5)] border border-slate-100 animate-in fade-in zoom-in-95 duration-300">
            <div class="px-6 sm:px-10 py-6 sm:py-8 border-b border-slate-50 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center">
                        <Plus v-if="!isEditing" :size="24" />
                        <Edit2 v-else :size="24" />
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800">{{ isEditing ? 'Edit Data' : 'Tambah Data Baru' }}</h3>
                        <p class="text-[10px] font-medium text-slate-400 italic">{{ activeTab }} management</p>
                    </div>
                </div>
                <button @click="showModal = false" class="text-slate-300 hover:text-slate-600 hover:rotate-90 transition-all duration-300 p-2">✕</button>
            </div>
            
            <div class="p-6 sm:p-10 space-y-6 max-h-[70vh] overflow-y-auto">
                <!-- Types Form Content -->
                <template v-if="activeTab === 'types'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4 pb-4">
                            <button 
                                @click="typeForm.category = 'fish'"
                                :class="['p-4 rounded-2xl border-2 transition-all flex flex-col items-center gap-2 group', typeForm.category === 'fish' ? 'border-blue-500 bg-blue-50 text-blue-600' : 'border-slate-100 text-slate-400']"
                            >
                                <Fish :size="32" class="group-hover:scale-110 transition-transform" />
                                <span class="font-bold text-[10px]">Fish (Ikan)</span>
                            </button>
                            <button 
                                @click="typeForm.category = 'livestock'"
                                :class="['p-4 rounded-2xl border-2 transition-all flex flex-col items-center gap-2 group', typeForm.category === 'livestock' ? 'border-orange-500 bg-orange-50 text-orange-600' : 'border-slate-100 text-slate-400']"
                            >
                                <Dog :size="32" class="group-hover:scale-110 transition-transform" />
                                <span class="font-bold text-[10px]">Livestock (Ternak)</span>
                            </button>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Nama Komoditas</label>
                            <input v-model="typeForm.name" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-semibold placeholder:text-slate-300 shadow-inner" placeholder="Contoh: Lele Sangkuriang" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Deskripsi Singkat</label>
                            <textarea v-model="typeForm.description" rows="3" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-semibold placeholder:text-slate-300 shadow-inner text-sm" placeholder="Detail atau catatan khusus komoditas ini..."></textarea>
                        </div>
                    </div>
                </template>

                <!-- Locations Form Content -->
                <template v-if="activeTab === 'locations'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Tipe Lokasi</label>
                                <select v-model="locationForm.type" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner text-sm">
                                    <option value="pool">Pool (Kolam)</option>
                                    <option value="cage">Cage (Keramba)</option>
                                    <option value="stable">Stable (Kandang)</option>
                                    <option value="other">Other (Lainnya)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Nama Lokasi</label>
                                <input v-model="locationForm.name" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="Contoh: Kolam A1" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Kapasitas</label>
                                <input v-model="locationForm.capacity" type="number" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="0" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Satuan</label>
                                <input v-model="locationForm.unit" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="m3 / Ekor" />
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Products Form Content -->
                <template v-if="activeTab === 'products'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Tipe Produk</label>
                                <select v-model="productForm.type" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner text-sm">
                                    <option value="feed">Feed (Pakan)</option>
                                    <option value="medicine">Medicine (Obat)</option>
                                    <option value="vitamin">Vitamin</option>
                                    <option value="other">Other (Lainnya)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Nama Produk</label>
                                <input v-model="productForm.name" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="Contoh: Pelet Hi-Pro V" />
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Satuan</label>
                                <input v-model="productForm.unit" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="kg / Zak" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Stok Saat Ini</label>
                                <input v-model="productForm.current_stock" type="number" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="0" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Stok Minimum</label>
                                <input v-model="productForm.min_stock" type="number" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="0" />
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Suppliers Form Content -->
                <template v-if="activeTab === 'suppliers'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Jenis Supplier</label>
                                <select v-model="supplierForm.type" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner text-sm">
                                    <option value="seed">Seed (Benih/Bibit)</option>
                                    <option value="feed">Feed (Pakan)</option>
                                    <option value="medicine">Medicine</option>
                                    <option value="service">Service (Jasa)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Nama Supplier</label>
                                <input v-model="supplierForm.name" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner" placeholder="Contoh: PT. Benih Maju" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Kontak (HP/Telp)</label>
                            <input v-model="supplierForm.contact" type="text" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner text-sm" placeholder="0812..." />
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 pl-1">Alamat Lengkap</label>
                            <textarea v-model="supplierForm.address" rows="2" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-50 rounded-2xl focus:bg-white focus:border-emerald-500 focus:outline-none transition-all font-bold shadow-inner text-sm" placeholder="Isi alamat supplier..."></textarea>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-6 sm:p-10 bg-slate-50/50 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <button @click="showModal = false" class="h-10 px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center">Batal</button>
                <button @click="handleSave" class="h-10 px-6 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all shadow-sm flex items-center justify-center gap-2 disabled:opacity-70 active:scale-95">
                    <span>{{ isEditing ? 'Simpan Perubahan' : 'Finalisasi Data' }}</span>
                </button>
            </div>
        </div>
    </div>
  </div>
</template>

<style scoped>
.shadow-inner {
    box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.06);
}

.animate-in {
    animation: fadeIn 0.5s ease-out backwards;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
