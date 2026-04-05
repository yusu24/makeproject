<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../core/api/api';
import { 
  ArrowLeft, 
  PackageCheck, 
  FileText,
  AlertCircle,
  Truck
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const purchaseId = route.params.id as string;

const purchase = ref<any>(null);
const receivedItems = ref<any[]>([]);
const isLoading = ref(true);
const isSaving = ref(false);
const error = ref('');
const successMessage = ref('');

// Detect if this is a partial receive
const isPartialReceive = computed(() => {
    return receivedItems.value.some(item => 
        item.received_quantity < item.ordered_quantity && item.received_quantity > 0
    );
});

const fetchPurchase = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get(`/retail/purchases/${purchaseId}`);
        purchase.value = response.data || response;
        
        // Initialize received quantities with ordered quantities
        receivedItems.value = purchase.value.items.map((item: any) => ({
            product_id: item.product_id,
            ordered_quantity: item.quantity,
            received_quantity: item.quantity, // Default to full quantity
            cost: item.cost,
            product: item.product
        }));
        
        if (purchase.value.status?.toLowerCase() === 'received') {
            error.value = 'Pesanan ini sudah selesai diterima.';
        }
    } catch (err) {
        console.error('Failed to fetch purchase:', err);
        error.value = 'Gagal mengambil data pesanan.';
    } finally {
        isLoading.value = false;
    }
};

const handleReceive = async () => {
    isSaving.value = true;
    error.value = '';
    
    const isPartial = isPartialReceive.value;
    const confirmMessage = isPartial 
        ? 'Anda akan melakukan penerimaan PARSIAL. Pesanan akan tetap berstatus Pending. Lanjutkan?' 
        : 'Konfirmasi penerimaan barang ini?';
    
    if (!confirm(confirmMessage)) {
        isSaving.value = false;
        return;
    }
    
    try {
        await api.post(`/retail/purchases/${purchaseId}/receive`, {
            items: receivedItems.value.map(item => ({
                product_id: item.product_id,
                quantity: item.received_quantity
            })),
            is_partial: isPartial,
            notes: `${isPartial ? 'Penerimaan Parsial' : 'Penerimaan Lengkap'} pada ${new Date().toLocaleString('id-ID')}`
        });
        
        successMessage.value = isPartial 
            ? 'Penerimaan parsial berhasil dicatat! Stok telah diperbarui.' 
            : 'Barang berhasil diterima dan stok telah diperbarui!';
        
        setTimeout(() => {
            router.push('/retail/receiving');
        }, 2000);
    } catch (err: any) {
        error.value = err.response?.data?.message || 'Gagal memproses penerimaan barang.';
    } finally {
        isSaving.value = false;
    }
};

onMounted(() => {
    fetchPurchase();
});

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div class="max-w-4xl mx-auto space-y-6 pb-20">
    <!-- Breadcrumb Navigation -->
    <div class="flex items-center gap-2 text-sm text-slate-500">
      <button @click="router.push('/retail')" class="hover:text-indigo-600 transition-colors">Retail</button>
      <span>›</span>
      <button @click="router.push('/retail/receiving')" class="hover:text-indigo-600 transition-colors">Penerimaan Pesanan</button>
      <span>›</span>
      <span class="text-slate-800 font-medium">Konfirmasi Penerimaan</span>
    </div>

    <!-- Header -->
    <div class="flex items-center gap-4">
        <button 
          @click="router.push('/retail/receiving')"
          class="p-2 bg-white border border-slate-200 rounded-xl text-slate-400 hover:text-indigo-600 transition-all hover:border-indigo-100"
        >
          <ArrowLeft :size="20" />
        </button>
    </div>

    <div v-if="isLoading" class="p-20 text-center glass-card">
        <div class="w-12 h-12 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin mx-auto mb-4"></div>
        <p class="text-slate-500 font-medium">Memuat detail pesanan...</p>
    </div>

    <template v-else-if="purchase">
        <!-- Success/Error Alerts -->
        <div v-if="successMessage" class="p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex items-center gap-3 text-emerald-700 animate-in fade-in slide-in-from-top-4 duration-300">
            <PackageCheck :size="20" />
            <span class="font-bold">{{ successMessage }}</span>
        </div>
        <div v-if="error" class="p-4 bg-rose-50 border border-rose-100 rounded-2xl flex items-center gap-3 text-rose-700 animate-in fade-in slide-in-from-top-4 duration-300">
            <AlertCircle :size="20" />
            <span class="font-bold">{{ error }}</span>
        </div>

        <!-- Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="glass-card p-6 space-y-4">
                <div class="flex items-center gap-3 text-indigo-600">
                    <Truck :size="20" />
                    <h3 class="font-bold uppercase tracking-wider text-xs">Informasi Pesanan</h3>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between border-b border-slate-50 pb-2">
                        <span class="text-sm text-slate-500">No. PO</span>
                        <span class="text-sm font-bold text-slate-800 font-mono">{{ purchase.invoice_number }}</span>
                    </div>
                    <div class="flex justify-between border-b border-slate-50 pb-2">
                        <span class="text-sm text-slate-500">Supplier</span>
                        <span class="text-sm font-bold text-slate-800">{{ purchase.supplier?.name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-slate-500">Tanggal Pesan</span>
                        <span class="text-sm font-bold text-slate-800">{{ new Date(purchase.created_at).toLocaleDateString('id-ID') }}</span>
                    </div>
                </div>
            </div>

            <div class="glass-card p-6 flex flex-col justify-center items-center text-center space-y-3 bg-indigo-600 border-none">
                <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center text-white mb-2">
                    <FileText :size="24" />
                </div>
                <p class="text-indigo-100 text-xs font-bold uppercase tracking-widest">Total Nilai Pesanan</p>
                <h3 class="text-3xl font-black text-white">{{ formatCurrency(purchase.total) }}</h3>
            </div>
        </div>

        <!-- Items Table -->
        <div class="glass-card overflow-hidden">
            <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <PackageCheck class="text-indigo-600" :size="18" />
                    Daftar Barang Untuk Diterima
                </h3>
                <span class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-[10px] font-bold text-slate-500 uppercase">{{ purchase.items?.length }} Items</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-white border-b border-slate-50">
                            <th class="p-4 text-[10px] font-bold uppercase text-slate-400">Produk</th>
                            <th class="p-4 text-[10px] font-bold uppercase text-slate-400 text-center">Jumlah Pesan</th>
                            <th class="p-4 text-[10px] font-bold uppercase text-slate-400 text-center bg-emerald-50">Jumlah Diterima</th>
                            <th class="p-4 text-[10px] font-bold uppercase text-slate-400 text-center">Satuan</th>
                            <th class="p-4 text-[10px] font-bold uppercase text-slate-400 text-right">Harga Satuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <tr v-for="(item, index) in receivedItems" :key="index" class="hover:bg-slate-50/50 transition-colors">
                            <td class="p-4">
                                <p class="font-bold text-slate-800 uppercase tracking-tight">{{ item.product?.name }}</p>
                                <p class="text-[10px] text-slate-400 font-mono">{{ item.product?.sku }}</p>
                            </td>
                            <td class="p-4 text-center font-black text-slate-600 bg-slate-50/30">{{ item.ordered_quantity }}</td>
                            <td class="p-4 text-center bg-emerald-50/50">
                                <input 
                                    v-model.number="item.received_quantity"
                                    type="number"
                                    min="0"
                                    :max="item.ordered_quantity"
                                    class="w-24 px-3 py-2 text-center font-black text-emerald-700 bg-white border-2 border-emerald-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition-all"
                                />
                            </td>
                            <td class="p-4 text-center text-sm font-medium text-slate-500">{{ item.product?.unit || 'Unit' }}</td>
                            <td class="p-4 text-right text-sm font-bold text-slate-600">{{ formatCurrency(item.cost) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Confirm Action -->
        <div class="flex flex-col items-center gap-4 text-center py-6">
            <div v-if="purchase.status?.toLowerCase() === 'received'" class="p-4 bg-emerald-50 rounded-2xl border border-emerald-100 max-w-md">
                <p class="text-sm text-emerald-800 leading-relaxed font-bold">
                    ✓ Pesanan ini sudah diterima sebelumnya!
                </p>
                <p class="text-xs text-emerald-700 mt-2">
                    Stok sudah diperbarui pada: {{ new Date(purchase.received_at).toLocaleString('id-ID') }}
                </p>
            </div>
            
            <div v-else class="p-4 bg-amber-50 rounded-2xl border border-amber-100 max-w-md">
                <p class="text-xs text-amber-800 leading-relaxed font-medium">
                    <span class="font-bold uppercase block mb-1">Perhatian!</span>
                    Anda dapat mengubah jumlah barang yang diterima jika tidak sesuai dengan pesanan. Sistem akan mencatat penerimaan parsial dan menambah stok sesuai jumlah yang Anda input.
                </p>
            </div>
            
            <button 
                v-if="purchase.status?.toLowerCase() !== 'received'"
                @click="handleReceive"
                :disabled="isSaving"
                :class="[
                    'group relative px-12 py-4 text-white rounded-2xl shadow-xl transition-all active:scale-95 flex items-center gap-3 overflow-hidden text-lg font-medium',
                    isPartialReceive ? 'bg-amber-600 hover:bg-amber-700 shadow-amber-200' : 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-200',
                    isSaving ? 'bg-slate-300' : ''
                ]"
            >
                <div v-if="isSaving" class="w-6 h-6 border-3 border-white/30 border-t-white rounded-full animate-spin"></div>
                <PackageCheck v-else :size="24" class="group-hover:scale-110 transition-transform" />
                <span class="tracking-wide uppercase">
                    {{ isSaving ? 'Memproses...' : (isPartialReceive ? 'Terima Sebagian (Partial Receive)' : 'Konfirmasi Penerimaan Barang') }}
                </span>
            </button>
            
            <button 
                v-else
                @click="router.push('/retail/receiving')"
                class="px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg transition-all flex items-center gap-2"
            >
                <ArrowLeft :size="18" />
                <span class="font-medium">Kembali ke Daftar Penerimaan</span>
            </button>
        </div>
    </template>
  </div>
</template>
