<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { 
  X, 
  RotateCcw, 
  Minus, 
  Plus, 
  AlertCircle
} from 'lucide-vue-next';
import api from '@/core/api/api';

const props = defineProps<{
  isOpen: boolean;
  sale: any;
}>();

const emit = defineEmits(['close', 'success']);

const returnItems = ref<any[]>([]);
const reason = ref('');
const refundMethod = ref('Cash');
const isSubmitting = ref(false);

// Initialize return items when sale changes
watch(() => props.sale, (newSale) => {
  if (newSale && newSale.items) {
    returnItems.value = newSale.items.map((item: any) => ({
      product_id: item.product_id,
      name: item.product_name,
      price: item.price,
      max_qty: item.quantity,
      qty: 0
    }));
    reason.value = '';
    refundMethod.value = 'Cash';
  }
}, { immediate: true });

const totalRefund = computed(() => {
  return returnItems.value.reduce((total, item) => total + (item.qty * item.price), 0);
});

const canSubmit = computed(() => {
  return totalRefund.value > 0 && !isSubmitting.value;
});

const handleSubmit = async () => {
    if (!canSubmit.value) return;

    isSubmitting.value = true;
    try {
        const payload = {
            sale_id: props.sale.id,
            total_refund: totalRefund.value,
            refund_method: refundMethod.value,
            reason: reason.value,
            items: returnItems.value
                .filter(item => item.qty > 0)
                .map(item => ({
                    product_id: item.product_id,
                    qty: item.qty
                }))
        };

        await api.post('/retail/sales/returns', payload);
        emit('success');
        emit('close');
    } catch (error) {
        console.error('Failed to process return:', error);
        alert('Gagal memproses retur. Pastikan data valid.');
    } finally {
        isSubmitting.value = false;
    }
};

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="emit('close')"></div>
      
      <div class="relative bg-white w-full max-w-2xl rounded-[2.5rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300 max-h-[90vh] flex flex-col">
        <!-- Header -->
        <div class="p-8 pb-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-2xl font-black text-slate-800">Retur Penjualan</h3>
                    <p class="text-sm text-slate-400 font-medium tracking-tight">Invoice: {{ sale?.invoice_number }}</p>
                </div>
                <button @click="emit('close')" class="p-3 bg-slate-50 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                    <X :size="20" />
                </button>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-8 pt-0 space-y-6">
            <!-- Alert -->
            <div class="bg-amber-50 border border-amber-100 p-4 rounded-2xl flex gap-3">
                <AlertCircle class="text-amber-600 shrink-0" :size="20" />
                <p class="text-xs text-amber-700 font-medium leading-relaxed">
                    Retur akan menambah kembali stok barang ke gudang dan mencatat pengeluaran (refund) pada laporan keuangan.
                </p>
            </div>

            <!-- Items List -->
            <div class="space-y-3">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block">Item yang Dikembalikan</label>
                <div class="space-y-2">
                    <div v-for="item in returnItems" :key="item.product_id" class="p-4 bg-slate-50 border border-slate-100 rounded-2xl flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-800">{{ item.name }}</p>
                            <p class="text-xs text-slate-500">{{ formatCurrency(item.price) }} / unit</p>
                        </div>
                        
                        <div class="flex items-center gap-4">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Qty Max: {{ item.max_qty }}</p>
                            <div class="flex items-center bg-white border border-slate-200 rounded-xl overflow-hidden p-1">
                                <button 
                                    @click="item.qty = Math.max(0, item.qty - 1)"
                                    class="p-1.5 text-slate-400 hover:text-indigo-600 transition-colors"
                                >
                                    <Minus :size="14" />
                                </button>
                                <input 
                                    v-model.number="item.qty"
                                    type="number"
                                    class="w-12 text-center text-sm font-bold text-slate-700 border-none focus:ring-0 p-0"
                                    @input="item.qty = Math.min(item.max_qty, Math.max(0, item.qty))"
                                />
                                <button 
                                    @click="item.qty = Math.min(item.max_qty, item.qty + 1)"
                                    class="p-1.5 text-slate-400 hover:text-indigo-600 transition-colors"
                                >
                                    <Plus :size="14" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Refund Method -->
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Metode Refund</label>
                    <select v-model="refundMethod" class="input-field w-full font-bold text-slate-700">
                        <option value="Cash">Tunai (Cash)</option>
                        <option value="Store Credit">Saldo Toko</option>
                    </select>
                </div>
                <!-- Refund Total -->
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Total Refund</label>
                    <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl h-[46px] flex items-center">
                        <p class="text-lg font-black text-indigo-600">{{ formatCurrency(totalRefund) }}</p>
                    </div>
                </div>
            </div>

            <!-- Reason -->
            <div>
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2 block">Alasan Retur</label>
                <textarea 
                    v-model="reason"
                    class="input-field w-full min-h-[80px] py-3 h-auto"
                    placeholder="Contoh: Barang cacat, pelanggan berubah pikiran..."
                ></textarea>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-8 pt-4 bg-slate-50 border-t border-slate-100 flex gap-3">
            <button 
                @click="emit('close')"
                class="flex-1 py-4 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-2xl font-bold text-sm transition-all"
            >
                Batal
            </button>
            <button 
                @click="handleSubmit"
                :disabled="!canSubmit"
                class="flex-[2] py-4 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-bold text-sm transition-all shadow-xl shadow-rose-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
                <RotateCcw v-if="!isSubmitting" :size="18" />
                {{ isSubmitting ? 'Memproses...' : 'Proses Retur' }}
            </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
