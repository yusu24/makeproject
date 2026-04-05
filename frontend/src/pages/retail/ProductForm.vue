<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../core/api/api';
import { 
  Package, 
  Save, 
  ArrowLeft, 
  UploadCloud,
  X
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const isEditing = ref(false);
const isLoading = ref(false);
const isFetching = ref(false);
const previewImage = ref<string | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);

const form = ref<any>({
  name: '',
  sku: '',
  category_id: '',
  price: 0,
  cost: 0,
  stock: 0,
  min_stock: 5,
  description: '',
  status: 'Active',
  barcode: '',
  unit: 'Pcs'
});

const categories = ref<any[]>([]);
const units = ['Pcs', 'Kg', 'Liter', 'Box', 'Pack', 'Unit'];

const fetchCategories = async () => {
    try {
        const response: any = await api.get('/retail/categories');
        categories.value = response.data;
    } catch (error) {
        console.error('Failed to fetch categories:', error);
    }
};

onMounted(async () => {
  await fetchCategories();
  
  if (route.params.id) {
    isEditing.value = true;
    loadProduct(route.params.id as string);
  } else {
    // Auto-generate SKU for new products (Mock)
    form.value.sku = 'PRD-' + Math.floor(Math.random() * 10000);
  }
});

const loadProduct = async (id: string) => {
    isFetching.value = true;
    try {
        const response: any = await api.get(`/retail/products/${id}`);
        const product = response.data;
        
        // Map backend data to form
        form.value = {
            ...product,
            category_id: product.category_id || '',
            min_stock: product.min_stock || 0
        };
        
        if (product.image_url) {
            previewImage.value = product.image_url;
        }
    } catch (error) {
        console.error('Failed to load product:', error);
        alert('Produk tidak ditemukan');
        router.push('/retail/products');
    } finally {
        isFetching.value = false;
    }
};

const imageFile = ref<File | null>(null);

const handleImageUpload = (event: Event) => {
  const file = (event.target as HTMLInputElement).files?.[0];
  if (file) {
    imageFile.value = file;
    const reader = new FileReader();
    reader.onload = (e) => {
      previewImage.value = e.target?.result as string;
    };
    reader.readAsDataURL(file);
  }
};

const removeImage = () => {
  previewImage.value = null;
  imageFile.value = null;
};

const saveProduct = async () => {
    if (!form.value.name) {
        alert('Nama produk wajib diisi!');
        return;
    }

    isLoading.value = true;
    
    try {
        const formData = new FormData();
        // Append form fields
        for (const key in form.value) {
            const val = form.value[key];
            if (val !== null && val !== undefined) {
                formData.append(key, val as any);
            }
        }
        
        // Ensure category_id is handled if empty
        if (!form.value.category_id) {
            formData.delete('category_id');
        }

        // Append image if selected
        if (imageFile.value) {
            formData.append('image_file', imageFile.value);
        }

        // Use POST for both but with _method=PUT for updates (standard Laravel multipart PUT workaround)
        if (isEditing.value) {
            formData.append('_method', 'PUT');
            await api.post(`/retail/products/${route.params.id}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
        } else {
            await api.post('/retail/products', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
        }
        
        alert('Produk berhasil disimpan!');
        router.push('/retail/products');
    } catch (error: any) {
        console.error('Failed to save product:', error);
        
        // Handle Laravel validation errors specifically if available
        let message = 'Gagal menyimpan produk';
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            const keys = Object.keys(errors);
            if (keys.length > 0) {
                const firstKey = keys[0]!;
                message = errors[firstKey][0];
            }
        } else if (error.response?.data?.message) {
            message = error.response.data.message;
        }
        
        alert(message);
    } finally {
        isLoading.value = false;
    }
};

const goBack = () => {
    router.back();
};
</script>

<template>
  <div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        <button @click="goBack" class="p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:border-indigo-200 transition-colors">
            <ArrowLeft :size="20" />
        </button>
        <div>
            <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
            {{ isEditing ? 'Edit Produk' : 'Tambah Produk Baru' }}
            </h2>
            <p class="text-slate-500 text-sm">Isi form di bawah ini untuk {{ isEditing ? 'memperbarui' : 'menambahkan' }} produk.</p>
        </div>
      </div>
      <div class="flex gap-3">
        <button @click="goBack" class="px-4 py-2 text-slate-600 hover:text-slate-800 font-medium transition-colors">
            Batal
        </button>
        <button 
            @click="saveProduct" 
            :disabled="isLoading"
            class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white rounded-xl shadow-lg shadow-indigo-500/20 flex items-center gap-2 transition-all active:scale-95 font-medium"
        >
            <Save :size="18" v-if="!isLoading" />
            <span v-if="isLoading">Menyimpan...</span>
            <span v-else>Simpan Produk</span>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <div class="glass-card p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Informasi Dasar</h3>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Produk <span class="text-rose-500">*</span></label>
                    <input v-model="form.name" type="text" class="input-field w-full" placeholder="Contoh: Chitato Sapi Panggang 68g" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">SKU (Kode Stok)</label>
                        <input v-model="form.sku" type="text" class="input-field w-full bg-slate-50" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Barcode / Scan Code</label>
                        <div class="relative">
                            <input v-model="form.barcode" type="text" class="input-field w-full pl-10" placeholder="Scan barcode..." />
                            <Package :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                        <select v-model="form.category_id" class="input-field w-full">
                            <option value="" disabled>Pilih Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Satuan Unit</label>
                        <select v-model="form.unit" class="input-field w-full">
                            <option v-for="unit in units" :key="unit" :value="unit">{{ unit }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Produk</label>
                    <textarea v-model="form.description" rows="4" class="input-field w-full" placeholder="Jelaskan detail produk..."></textarea>
                </div>
            </div>

            <!-- Pricing & Inventory -->
             <div class="glass-card p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Harga & Stok</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Harga Jual (Rp) <span class="text-rose-500">*</span></label>
                        <input v-model="form.price" type="number" class="input-field w-full font-bold text-slate-800" placeholder="0" />
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Harga Modal (Rp)</label>
                        <input v-model="form.cost" type="number" class="input-field w-full" placeholder="0" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Stok Saat Ini</label>
                        <input v-model="form.stock" type="number" class="input-field w-full" placeholder="0" />
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Minimum Stok (Alert)</label>
                        <input v-model="form.min_stock" type="number" class="input-field w-full" placeholder="5" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                        <select v-model="form.status" class="input-field w-full">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Draft">Draft</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar: Image & Extras -->
        <div class="space-y-6">
            <!-- Image Upload -->
             <div class="glass-card p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4">Foto Produk</h3>
                
                <div v-if="!previewImage" class="border-2 border-dashed border-slate-300 rounded-xl p-8 text-center hover:border-indigo-400 hover:bg-slate-50 transition-colors cursor-pointer relative" @click="fileInput?.click()">
                    <UploadCloud class="mx-auto text-slate-400 mb-2" :size="32" />
                    <p class="text-sm font-medium text-slate-600">Klik untuk upload foto</p>
                    <p class="text-xs text-slate-400 mt-1">PNG, JPG max 2MB</p>
                    <input ref="fileInput" type="file" class="hidden" accept="image/*" @change="handleImageUpload" />
                </div>

                <div v-else class="relative rounded-xl overflow-hidden border border-slate-200 group">
                    <img :src="previewImage" alt="Preview" class="w-full h-48 object-cover" />
                    <button @click="removeImage" class="absolute top-2 right-2 p-1 bg-rose-500 text-white rounded-full shadow-md hover:bg-rose-600 transition-colors opacity-0 group-hover:opacity-100">
                        <X :size="16" />
                    </button>
                </div>
            </div>
        </div>
    </div>
  </div>
</template>
