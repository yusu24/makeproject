<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Search, 
  Filter, 
  ArrowUpRight,
  ArrowDownRight,
  History,
  AlertTriangle,
  ClipboardCheck,
  Package,
  X,
  Save,
  Plus,
  Minus
} from 'lucide-vue-next';

// Data State
const inventory = ref<any[]>([]);
const movements = ref<any[]>([]);
const isLoading = ref(false);
const searchQuery = ref('');
const activeTab = ref('stock'); // 'stock' or 'movements'
const movementsPagination = ref<any>(null);
const currentMovementsPage = ref(1);
const todayMovementsCount = computed(() => {
    const today = new Date().toISOString().split('T')[0];
    return movements.value.filter(m => m.created_at.startsWith(today!)).length;
});


const fetchData = async (movementsPage = 1) => {
    isLoading.value = true;
    currentMovementsPage.value = movementsPage;
    try {
        const [prodRes, movRes]: any = await Promise.all([
            api.get('/retail/products'),
            api.get(`/retail/stock-movements?page=${movementsPage}`)
        ]);
        
        // Correctly handle paginated response from ProductController
        const prodItems = prodRes.data?.data || [];
        
        inventory.value = prodItems.map((p: any) => ({
            ...p,
            status: p.stock === 0 ? 'Out of Stock' : (p.stock <= p.min_stock ? 'Low Stock' : 'Good')
        }));
        
        // Handle paginated response for movements
        movements.value = movRes.data?.data || movRes.data || [];
        if (movRes.data?.last_page) {
            movementsPagination.value = {
                current: movRes.data.current_page,
                last: movRes.data.last_page,
                total: movRes.data.total
            };
        }
    } catch (error) {
        console.error('Failed to fetch inventory data:', error);
    } finally {
        isLoading.value = false;
    }
};


// Opname State
const isOpnameOpen = ref(false);
const opnameForm = ref({
    product_id: '',
    physical_stock: 0,
    type: 'OPNAME',
    notes: ''
});
const isSubmitting = ref(false);

const selectedProduct = computed(() => {
    return inventory.value.find(p => p.id === opnameForm.value.product_id);
});

const stockDifference = computed(() => {
    if (!selectedProduct.value) return 0;
    return opnameForm.value.physical_stock - selectedProduct.value.stock;
});

const openOpname = (productId: string = '') => {
    opnameForm.value = {
        product_id: productId,
        physical_stock: productId ? (inventory.value.find(p => p.id === productId)?.stock || 0) : 0,
        type: 'OPNAME',
        notes: ''
    };
    isOpnameOpen.value = true;
};

const submitOpname = async () => {
    if (!opnameForm.value.product_id) return;
    
    isSubmitting.value = true;
    try {
        await api.post('/retail/inventory/stock-adjustments', opnameForm.value);
        isOpnameOpen.value = false;
        await fetchData(); // Refresh data
    } catch (error) {
        console.error('Failed to submit opname:', error);
        alert('Gagal menyimpan opname stok.');
    } finally {
        isSubmitting.value = false;
    }
};

onMounted(fetchData);

const filteredInventory = computed(() => {
  return inventory.value.filter(item => 
    item.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
    (item.sku && item.sku.toLowerCase().includes(searchQuery.value.toLowerCase()))
  );
});

const getStockStatusColor = (status: string) => {
    switch (status) {
        case 'Good': return 'bg-emerald-50 text-emerald-600 border-emerald-100';
        case 'Low Stock': return 'bg-amber-50 text-amber-600 border-amber-100';
        case 'Out of Stock': return 'bg-rose-50 text-rose-600 border-rose-100';
        default: return 'bg-slate-50 text-slate-600 border-slate-100';
    }
};

const getMovementIcon = (type: string) => {
    const t = type.toUpperCase();
    switch (t) {
        case 'IN': return { icon: ArrowUpRight, class: 'text-emerald-500 bg-emerald-50' };
        case 'OUT': return { icon: ArrowDownRight, class: 'text-rose-500 bg-rose-50' };
        default: return { icon: ClipboardCheck, class: 'text-blue-500 bg-blue-50' };
    }
};

const formatDateTime = (dateStr: string) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end gap-2">
        <button @click="openOpname()" class="h-10 px-5 bg-white border border-slate-200 text-slate-600 hover:text-indigo-600 hover:border-indigo-200 rounded-lg text-sm font-medium flex items-center gap-2 transition-all">
            <ClipboardCheck :size="18" />
            <span class="hidden md:inline">Stock Opname</span>
        </button>
        <button class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
            <ArrowUpRight :size="18" />
            <span class="hidden md:inline">Stok Masuk</span>
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="glass-card p-5 flex items-center gap-4">
            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                <Package :size="24" />
            </div>
            <div>
                <p class="text-sm text-slate-500">Total Item Produk</p>
                <p class="text-2xl font-bold text-slate-800">{{ inventory.length }}</p>
            </div>
        </div>
        <div class="glass-card p-5 flex items-center gap-4">
            <div class="p-3 bg-rose-50 text-rose-600 rounded-xl">
                <AlertTriangle :size="24" />
            </div>
            <div>
                <p class="text-sm text-slate-500">Stok Menipis / Habis</p>
                <p class="text-2xl font-bold text-slate-800">
                    {{ inventory.filter(i => i.status !== 'Good').length }}
                </p>
            </div>
        </div>
         <div class="glass-card p-5 flex items-center gap-4">
            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                <History :size="24" />
            </div>
            <div>
                <p class="text-sm text-slate-500">Pergerakan Hari Ini</p>
                <p class="text-2xl font-bold text-slate-800">{{ todayMovementsCount }}</p>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="flex gap-4 border-b border-slate-200">
        <button 
            @click="activeTab = 'stock'"
            :class="['pb-3 px-1 text-sm font-medium transition-colors relative', activeTab === 'stock' ? 'text-indigo-600' : 'text-slate-500 hover:text-slate-800']"
        >
            Posisi Stok
            <div v-if="activeTab === 'stock'" class="absolute bottom-0 left-0 w-full h-0.5 bg-indigo-600 rounded-t-full"></div>
        </button>
        <button 
            @click="activeTab = 'movements'"
            :class="['pb-3 px-1 text-sm font-medium transition-colors relative', activeTab === 'movements' ? 'text-indigo-600' : 'text-slate-500 hover:text-slate-800']"
        >
            Riwayat Pergerakan
             <div v-if="activeTab === 'movements'" class="absolute bottom-0 left-0 w-full h-0.5 bg-indigo-600 rounded-t-full"></div>
        </button>
    </div>

    <!-- Content -->
    <div class="glass-card p-4 space-y-4">
        <!-- Toolbar -->
        <div class="flex flex-col md:flex-row gap-4 justify-between">
             <div class="relative flex-1 max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                <input 
                    v-model="searchQuery"
                    type="text" 
                    placeholder="Cari produk..." 
                    class="input-field w-full pl-10"
                />
            </div>
            <button class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 transition-colors flex items-center gap-2">
                <Filter :size="16" />
                Filter
            </button>
        </div>

        <!-- Stock Table -->
        <div v-if="activeTab === 'stock'" class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Kategori</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-center">Stok</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-center hidden sm:table-cell">Min. Stok</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden lg:table-cell">Update Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-for="item in filteredInventory" :key="item.id" class="hover:bg-slate-50 transition-colors">
                        <td class="p-4">
                            <p class="font-bold text-slate-800">{{ item.name }}</p>
                            <p class="text-xs text-slate-500">{{ item.sku }}</p>
                        </td>
                        <td class="p-4 text-sm text-slate-600 hidden md:table-cell">{{ typeof item.category === 'object' ? item.category?.name : item.category }}</td>
                        <td class="p-4 text-center font-bold text-slate-800">{{ item.stock }}</td>
                        <td class="p-4 text-center text-slate-500 hidden sm:table-cell">{{ item.min_stock }}</td>
                        <td class="p-4 text-[10px] sm:text-xs">
                            <span :class="['px-2 py-1 rounded-full text-xs font-medium border', getStockStatusColor(item.status)]">
                                {{ item.status }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-slate-500 hidden lg:table-cell">{{ formatDateTime(item.updated_at) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Movements Table -->
        <div v-else class="overflow-x-auto">
             <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Referensi</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Produk</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Jumlah</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">User</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-for="mov in movements" :key="mov.id" class="hover:bg-slate-50 transition-colors">
                        <td class="p-4 text-sm text-slate-600">{{ formatDateTime(mov.created_at) }}</td>
                        <td class="p-4">
                            <div :class="['flex items-center gap-2 px-2 py-1 rounded-md w-fit text-xs font-bold', getMovementIcon(mov.type).class]">
                                <component :is="getMovementIcon(mov.type).icon" :size="14" />
                                {{ mov.type }}
                            </div>
                        </td>
                        <td class="p-4 text-sm font-mono text-slate-500">{{ mov.reference_id || '-' }}</td>
                        <td class="p-4 text-sm font-medium text-slate-800">{{ mov.product?.name || 'Unknown Product' }}</td>
                        <td :class="['p-4 text-right font-bold', mov.quantity > 0 ? 'text-emerald-600' : 'text-rose-600']">
                            {{ mov.quantity > 0 ? '+' : '' }}{{ mov.quantity }}
                        </td>
                        <td class="p-4 text-sm text-slate-500">System</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Pagination -->
        <div v-if="activeTab === 'movements' && movementsPagination && movementsPagination.last > 1" class="p-4 border-t border-slate-100 flex items-center justify-between">
            <p class="text-xs text-slate-500">Menampilkan {{ movements.length }} dari {{ movementsPagination.total }} pergerakan</p>
            <div class="flex gap-2">
                <button 
                    @click="fetchData(currentMovementsPage - 1)" 
                    :disabled="currentMovementsPage === 1"
                    class="px-3 py-1 border border-slate-200 rounded-lg text-sm text-slate-600 hover:bg-slate-50 disabled:opacity-50"
                >Sebelumnya</button>
                <button 
                    @click="fetchData(currentMovementsPage + 1)" 
                    :disabled="currentMovementsPage === movementsPagination.last"
                    class="px-3 py-1 border border-slate-200 rounded-lg text-sm text-slate-600 hover:bg-slate-50 disabled:opacity-50"
                >Selanjutnya</button>
            </div>
        </div>
    </div>


    <!-- Stock Opname Modal -->
    <Teleport to="body">
        <div v-if="isOpnameOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="isOpnameOpen = false"></div>
            
            <div class="relative bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
                <div class="p-8">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <h3 class="text-2xl font-black text-slate-800">Stock Opname</h3>
                            <p class="text-sm text-slate-400 font-medium tracking-tight">Sesuaikan stok sistem dengan fisik gudang</p>
                        </div>
                        <button @click="isOpnameOpen = false" class="p-3 bg-slate-50 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                            <X :size="20" />
                        </button>
                    </div>

                    <div class="space-y-6">
                        <!-- Product Selection -->
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Pilih Produk</label>
                            <select 
                                v-model="opnameForm.product_id"
                                class="input-field w-full font-bold text-slate-700"
                            >
                                <option value="" disabled>Pilih salah satu produk...</option>
                                <option v-for="p in inventory" :key="p.id" :value="p.id">
                                    {{ p.name }} (SKU: {{ p.sku }})
                                </option>
                            </select>
                        </div>

                        <!-- Stock Comparison -->
                        <div v-if="selectedProduct" class="grid grid-cols-2 gap-4">
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-tight mb-1">Stok Sistem</p>
                                <p class="text-2xl font-black text-slate-700">{{ selectedProduct.stock }}</p>
                            </div>
                            <div :class="['p-4 rounded-2xl border transition-colors', stockDifference === 0 ? 'bg-slate-50 border-slate-100' : (stockDifference > 0 ? 'bg-emerald-50 border-emerald-100' : 'bg-rose-50 border-rose-100')]">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-tight mb-1">Selisih</p>
                                <p :class="['text-2xl font-black', stockDifference === 0 ? 'text-slate-700' : (stockDifference > 0 ? 'text-emerald-600' : 'text-rose-600')]">
                                    {{ stockDifference > 0 ? '+' : '' }}{{ stockDifference }}
                                </p>
                            </div>
                        </div>

                        <!-- Physical Input -->
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Stok Fisik Saat Ini</label>
                            <div class="relative flex items-center">
                                <button @click="opnameForm.physical_stock--" class="absolute left-2 p-2 text-slate-400 hover:text-indigo-600 transition-colors">
                                    <Minus :size="20" />
                                </button>
                                <input 
                                    v-model.number="opnameForm.physical_stock"
                                    type="number" 
                                    class="input-field w-full text-center text-xl font-black text-slate-800"
                                />
                                <button @click="opnameForm.physical_stock++" class="absolute right-2 p-2 text-slate-400 hover:text-indigo-600 transition-colors">
                                    <Plus :size="20" />
                                </button>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Catatan Penyesuaian</label>
                            <textarea 
                                v-model="opnameForm.notes"
                                class="input-field w-full min-h-[100px] py-3 h-auto"
                                placeholder="Alasan penyesuaian (contoh: Barang pecah, salah hitung, dll)..."
                            ></textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 flex gap-3">
                        <button 
                            @click="isOpnameOpen = false"
                            class="flex-1 py-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-2xl font-bold text-sm transition-all"
                        >
                            Batal
                        </button>
                        <button 
                            @click="submitOpname"
                            :disabled="!opnameForm.product_id || isSubmitting"
                            class="flex-[2] py-4 bg-slate-900 hover:bg-black text-white rounded-2xl font-bold text-sm transition-all shadow-xl shadow-slate-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                        >
                            <Save v-if="!isSubmitting" :size="18" />
                            {{ isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
  </div>
</template>
