<script setup lang="ts">
import { 
  X, 
  FileText, 
  User, 
  CheckCircle, 
  Clock, 
  XCircle,
  Printer,
  PackageCheck
} from 'lucide-vue-next';
import { useRouter } from 'vue-router';

const props = defineProps<{
  purchase: any;
  isOpen: boolean;
}>();

const emit = defineEmits(['close']);
const router = useRouter();

const getStatusClass = (status: string) => {
    const s = status?.toLowerCase();
    switch (s) {
        case 'received': return 'bg-emerald-50 text-emerald-600 border-emerald-100';
        case 'pending': return 'bg-amber-50 text-amber-600 border-amber-100';
        case 'cancelled': return 'bg-rose-50 text-rose-600 border-rose-100';
        default: return 'bg-slate-50 text-slate-600 border-slate-100';
    }
};

const getStatusIcon = (status: string) => {
    const s = status?.toLowerCase();
    switch (s) {
        case 'received': return CheckCircle;
        case 'pending': return Clock;
        case 'cancelled': return XCircle;
        default: return FileText;
    }
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};
</script>

<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-10">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center">
            <FileText class="text-indigo-600" :size="20" />
          </div>
          <div>
            <h3 class="font-bold text-slate-800">Detail Pembelian</h3>
            <p class="text-xs text-slate-500">{{ purchase.invoice_number }}</p>
          </div>
        </div>
        <button @click="emit('close')" class="p-2 hover:bg-slate-50 rounded-full text-slate-400 hover:text-slate-600 transition-colors">
          <X :size="20" />
        </button>
      </div>

      <!-- Content -->
      <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
        <!-- Info Cards -->
        <div class="grid grid-cols-2 gap-4">
          <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Supplier</span>
            <div class="flex items-center gap-2">
              <User :size="16" class="text-indigo-600" />
              <span class="font-bold text-slate-800">{{ purchase.supplier?.name || 'Unknown' }}</span>
            </div>
          </div>
          <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Tanggal & Status</span>
            <div class="flex items-center justify-between">
              <span class="text-sm text-slate-600 font-medium">{{ new Date(purchase.created_at).toLocaleDateString('id-ID') }}</span>
              <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border flex items-center gap-1', getStatusClass(purchase.status)]">
                <component :is="getStatusIcon(purchase.status)" :size="10" />
                {{ purchase.status }}
              </span>
            </div>
          </div>
        </div>

        <!-- Items Table -->
        <div class="border border-slate-100 rounded-2xl overflow-hidden">
          <table class="w-full text-left">
            <thead>
              <tr class="bg-slate-50/80 border-b border-slate-100">
                <th class="p-3 text-[10px] font-bold uppercase text-slate-500">Item</th>
                <th class="p-3 text-[10px] font-bold uppercase text-slate-500 text-center w-20">Qty</th>
                <th class="p-3 text-[10px] font-bold uppercase text-slate-500 text-right">Harga</th>
                <th class="p-3 text-[10px] font-bold uppercase text-slate-500 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="item in purchase.items" :key="item.id">
                <td class="p-3">
                  <div class="font-bold text-slate-800">{{ item.product?.name || 'Deleted Product' }}</div>
                  <div class="text-[10px] text-slate-400">{{ item.product?.sku }}</div>
                </td>
                <td class="p-3 text-center text-sm font-medium text-slate-600">{{ item.quantity }}</td>
                <td class="p-3 text-right text-sm text-slate-600">{{ formatCurrency(item.cost) }}</td>
                <td class="p-3 text-right font-bold text-slate-800">{{ formatCurrency(item.subtotal) }}</td>
              </tr>
            </tbody>
            <tfoot>
               <tr class="bg-indigo-50/30">
                  <td colspan="3" class="p-3 text-right text-sm font-bold text-slate-600 uppercase tracking-wider">Total</td>
                  <td class="p-3 text-right font-bold text-indigo-600 text-lg">{{ formatCurrency(purchase.total) }}</td>
               </tr>
            </tfoot>
          </table>
        </div>

        <!-- Notes -->
        <div v-if="purchase.notes" class="p-4 bg-amber-50 rounded-2xl border border-amber-100">
            <h4 class="text-[10px] font-bold uppercase tracking-wider text-amber-600 mb-1 flex items-center gap-1">
                <FileText :size="12" />
                Catatan
            </h4>
            <p class="text-sm text-amber-800 leading-relaxed">{{ purchase.notes }}</p>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-3 sticky bottom-0 z-10">
        <button class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-slate-600 hover:text-indigo-600 transition-colors flex items-center gap-2 text-sm font-medium">
          <Printer :size="16" />
          Cetak PO
        </button>
        <button 
          v-if="purchase.status?.toLowerCase() === 'pending'"
          @click="router.push(`/retail/receiving/${purchase.id}`)"
          class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl shadow-lg shadow-emerald-200 transition-all active:scale-95 text-sm font-medium flex items-center gap-2"
        >
          <PackageCheck :size="18" />
          Terima Barang
        </button>
        <button @click="emit('close')" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-200 transition-all active:scale-95 text-sm font-medium">
          Selesai
        </button>
      </div>
    </div>
  </div>
</template>
