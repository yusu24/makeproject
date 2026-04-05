<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { AlertTriangle } from 'lucide-vue-next';

const activeTab = ref<'raw'|'finished'|'movements'>('raw');
const rawStock = ref<any[]>([]);
const finishedStock = ref<any[]>([]);
const movements = ref<any[]>([]);
const loading = ref(false);

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const fetchAll = async () => {
    loading.value = true;
    const [rm, fp, mv] = await Promise.all([
        api().get('/api/manufaktur/inventory/raw-materials'),
        api().get('/api/manufaktur/inventory/finished-products'),
        api().get('/api/manufaktur/inventory/movements'),
    ]);
    rawStock.value = rm.data.data;
    finishedStock.value = fp.data.data;
    movements.value = mv.data.data;
    loading.value = false;
};
onMounted(fetchAll);

const fc = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
const mvLabel: Record<string, string> = { purchase_in: 'Pembelian masuk', wo_consume: 'Konsumsi produksi', wo_produce: 'Hasil produksi', sale_out: 'Penjualan keluar', adjustment: 'Penyesuaian' };
const mvBadge: Record<string, string> = { purchase_in: 'bg-emerald-100 text-emerald-700', wo_consume: 'bg-blue-100 text-blue-700', wo_produce: 'bg-indigo-100 text-indigo-700', sale_out: 'bg-rose-100 text-rose-600', adjustment: 'bg-slate-100 text-slate-600' };
</script>

<template>
  <div class="space-y-6">
    <div><h1 class="premium-title">Inventori</h1><p class="premium-subtitle">Stok bahan baku, produk jadi, dan riwayat mutasi</p></div>

    <div class="flex gap-1 bg-slate-100 p-1 rounded-xl w-fit">
      <button v-for="(label, key) in {raw:'Bahan baku', finished:'Produk jadi', movements:'Mutasi stok'}" :key="key"
        @click="activeTab = key as any"
        :class="['px-4 py-2 rounded-lg text-sm font-medium transition-all', activeTab===key ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-700']">
        {{ label }}
      </button>
    </div>

    <div v-if="loading" class="flex justify-center py-12"><div class="w-8 h-8 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div></div>

    <!-- Raw Materials Stock -->
    <div v-else-if="activeTab==='raw'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Bahan baku</th><th>Satuan</th><th>Stok saat ini</th><th>Reorder point</th><th>Harga beli terakhir</th><th>Nilai stok</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-if="rawStock.length===0"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Belum ada data bahan baku</td></tr>
            <tr v-for="item in rawStock" :key="item.id">
              <td class="font-medium">{{ item.name }}</td>
              <td>{{ item.unit }}</td>
              <td :class="item.is_low_stock ? 'text-amber-600 font-semibold' : 'text-slate-800'">{{ item.stock_qty }}</td>
              <td class="text-slate-500">{{ item.reorder_point }}</td>
              <td>{{ fc(item.last_purchase_price) }}</td>
              <td class="font-semibold text-slate-700">{{ fc((item.stock_qty ?? 0) * (item.last_purchase_price ?? 0)) }}</td>
              <td>
                <span v-if="item.is_low_stock" class="flex items-center gap-1 text-[11px] font-semibold bg-amber-100 text-amber-700 px-2 py-1 rounded-full w-fit">
                  <AlertTriangle :size="11"/> Rendah
                </span>
                <span v-else class="text-[11px] font-semibold bg-emerald-100 text-emerald-700 px-2 py-1 rounded-full">Aman</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Finished Products Stock -->
    <div v-else-if="activeTab==='finished'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Produk</th><th>SKU</th><th>Satuan</th><th>Stok</th><th>HPP</th><th>Harga jual</th><th>Nilai stok (HPP)</th><th>Margin</th></tr></thead>
          <tbody>
            <tr v-if="finishedStock.length===0"><td colspan="8" class="text-center text-xs text-slate-400 py-8">Belum ada data produk jadi</td></tr>
            <tr v-for="p in finishedStock" :key="p.id">
              <td class="font-medium">{{ p.name }}</td>
              <td class="text-xs text-slate-400">{{ p.sku ?? '-' }}</td>
              <td>{{ p.unit }}</td>
              <td class="font-semibold">{{ p.stock_qty }}</td>
              <td>{{ fc(p.hpp) }}</td>
              <td>{{ fc(p.selling_price) }}</td>
              <td class="font-semibold text-slate-700">{{ fc((p.stock_qty ?? 0) * (p.hpp ?? 0)) }}</td>
              <td :class="p.margin_percent >= 20 ? 'text-emerald-600' : 'text-amber-500'" class="font-semibold text-sm">{{ (p.margin_percent ?? 0).toFixed(1) }}%</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Movements -->
    <div v-else-if="activeTab==='movements'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Tgl</th><th>Jenis</th><th>Tipe item</th><th>Qty</th><th>Stok setelah</th><th>Catatan</th></tr></thead>
          <tbody>
            <tr v-if="movements.length===0"><td colspan="6" class="text-center text-xs text-slate-400 py-8">Belum ada mutasi stok</td></tr>
            <tr v-for="m in movements" :key="m.id">
              <td class="text-xs">{{ new Date(m.created_at).toLocaleDateString('id-ID') }}</td>
              <td><span :class="['text-[11px] font-semibold px-2 py-1 rounded-full', mvBadge[m.movement_type]]">{{ mvLabel[m.movement_type] ?? m.movement_type }}</span></td>
              <td class="text-xs capitalize">{{ m.item_type?.replace('_', ' ') }}</td>
              <td :class="m.qty >= 0 ? 'text-emerald-600 font-semibold' : 'text-rose-500 font-semibold'">{{ m.qty >= 0 ? '+' : '' }}{{ m.qty }}</td>
              <td class="text-slate-600">{{ m.stock_after }}</td>
              <td class="text-xs text-slate-400 max-w-xs truncate">{{ m.notes ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
