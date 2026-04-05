<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../core/api/api';
import { 
  Search, 
  Plus, 
  Filter, 
  Edit2, 
  Trash2,
  Barcode,
  Image as ImageIcon,
  Download
} from 'lucide-vue-next';
import { exportToCSV } from '../../core/utils/export';


const router = useRouter();

// Data State
const products = ref<any[]>([]);
const categories = ref<string[]>(['All']);
const pagination = ref<any>(null);
const currentPage = ref(1);
const isLoading = ref(false);
const searchQuery = ref('');
const selectedCategory = ref('All');


const fetchData = async (page = 1) => {
    isLoading.value = true;
    currentPage.value = page;
    try {
        const [prodRes, catRes]: any = await Promise.all([
            api.get(`/retail/products?page=${page}`),
            api.get('/retail/categories')
        ]);
        
        // Correctly handle paginated response from ProductController
        products.value = prodRes.data?.data || [];
        if (prodRes.data?.last_page) {
            pagination.value = {
                current: prodRes.data.current_page,
                last: prodRes.data.last_page,
                total: prodRes.data.total
            };
        }
        
        const catItems = catRes.data || [];
        const catNames = catItems.map((c: any) => c.name);
        categories.value = ['All', ...catNames];
    } catch (error) {
        console.error('Failed to fetch product data:', error);
    } finally {
        isLoading.value = false;
    }
};


onMounted(fetchData);

const filteredProducts = computed(() => {
  return products.value.filter(product => {
    const matchesSearch = product.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                          (product.sku && product.sku.toLowerCase().includes(searchQuery.value.toLowerCase()));
    
    // Backend category might be an object or name
    const categoryName = typeof product.category === 'object' ? product.category?.name : product.category;
    const matchesCategory = selectedCategory.value === 'All' || categoryName === selectedCategory.value;
    
    return matchesSearch && matchesCategory;
  });
});

const getStatusClass = (status: string) => {
    switch (status) {
        case 'Active': return 'bg-emerald-50 text-emerald-600 border-emerald-100';
        case 'Inactive': return 'bg-slate-50 text-slate-600 border-slate-100';
        case 'Draft': return 'bg-blue-50 text-blue-600 border-blue-100';
        default: return 'bg-slate-50 text-slate-600 border-slate-100';
    }
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

const navigateToCreate = () => {
    router.push('/retail/products/create');
};

const navigateToEdit = (id: number) => {
    router.push(`/retail/products/${id}/edit`);
};

const deleteProduct = async (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
        try {
            await api.delete(`/retail/products/${id}`);
            products.value = products.value.filter(p => p.id !== id);
        } catch (error) {
            alert('Gagal menghapus produk');
        }
    }
};

const exportData = () => {
    const dataToExport = products.value.map(p => ({
        SKU: p.sku,
        Nama: p.name,
        Kategori: typeof p.category === 'object' ? p.category?.name : p.category,
        Harga: p.price,
        Stok: p.stock,
        Status: p.status
    }));
    exportToCSV(dataToExport, `produk_retail_${new Date().toISOString().split('T')[0]}`);
};
</script>


<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
      <h2 class="text-xl font-bold text-slate-800">Daftar Produk</h2>
      <div class="flex gap-2">
        <button @click="exportData" class="h-10 px-5 bg-white border border-slate-200 text-slate-600 hover:text-indigo-600 hover:border-indigo-200 rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
            <Download :size="18" />
            <span class="hidden md:inline">Ekspor CSV</span>
        </button>
        <button @click="navigateToCreate" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
            <Plus :size="18" />
            <span class="hidden md:inline">Tambah Produk</span>
        </button>
      </div>
    </div>


    <!-- Toolbar -->
    <div class="glass-card p-4 flex flex-col md:flex-row gap-4">
      <div class="relative flex-1">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari nama produk atau SKU..." 
          class="input-field w-full pl-10"
        />
      </div>
      <div class="flex items-center gap-2 w-full md:w-auto">
         <div class="relative w-full md:w-48">
             <select v-model="selectedCategory" class="input-field w-full appearance-none cursor-pointer">
                 <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
             </select>
             <Filter class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" :size="16" />
         </div>
      </div>
    </div>

    <!-- Table -->
    <div class="glass-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Info Produk</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Kategori</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Harga</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Stok</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden sm:table-cell">Status</th>
                        <th class="p-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <tr v-for="product in filteredProducts" :key="product.id" class="hover:bg-slate-50 transition-colors group">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 overflow-hidden">
                                    <img v-if="product.image_url" :src="product.image_url" :alt="product.name" class="w-full h-full object-cover">
                                    <ImageIcon v-else :size="20" />
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ product.name }}</p>
                                    <p class="text-xs text-slate-500 flex items-center gap-1">
                                        <Barcode :size="12" />
                                        {{ product.sku }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="p-4 text-sm text-slate-600 hidden md:table-cell">{{ typeof product.category === 'object' ? product.category?.name : product.category }}</td>
                        <td class="p-4 text-sm font-medium text-slate-800">{{ formatCurrency(product.price) }}</td>
                        <td class="p-4">
                            <span :class="[
                                'text-sm font-medium',
                                product.stock === 0 ? 'text-rose-600' : product.stock < 20 ? 'text-amber-600' : 'text-slate-600'
                            ]">
                                {{ product.stock }}
                            </span>
                        </td>
                        <td class="p-4 hidden sm:table-cell">
                            <span :class="['px-2 py-1 rounded-full text-xs font-medium border', getStatusClass(product.status)]">
                                {{ product.status }}
                            </span>
                        </td>
                        <td class="p-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button @click="navigateToEdit(product.id)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors">
                                    <Edit2 :size="16" />
                                </button>
                                <button @click="deleteProduct(product.id)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div v-if="pagination && pagination.last > 1" class="p-4 border-t border-slate-100 flex items-center justify-between">
            <p class="text-sm text-slate-500">Menampilkan {{ products.length }} dari {{ pagination.total }} produk</p>
            <div class="flex gap-2">
                <button 
                    @click="fetchData(currentPage - 1)"
                    :disabled="currentPage === 1"
                    class="px-3 py-1 border border-slate-200 rounded-lg text-sm text-slate-600 hover:bg-slate-50 disabled:opacity-50"
                >Sebelumnya</button>
                <button 
                    @click="fetchData(currentPage + 1)"
                    :disabled="currentPage === pagination.last"
                    class="px-3 py-1 border border-slate-200 rounded-lg text-sm text-slate-600 hover:bg-slate-50 disabled:opacity-50"
                >Selanjutnya</button>
            </div>
        </div>

    </div>
  </div>
</template>
