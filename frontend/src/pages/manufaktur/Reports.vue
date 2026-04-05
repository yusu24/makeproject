<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';

const activeTab = ref<'pl'|'hpp'|'margin'|'wovar'>('pl');
const loading = ref(false);
const plData = ref<any>(null);
const hppData = ref<any[]>([]);
const marginData = ref<any[]>([]);
const woVar = ref<any[]>([]);
const fromDate = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10));
const toDate = ref(new Date().toISOString().slice(0, 10));

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const fetchPL = async () => { const r = await api().get(`/api/manufaktur/reports/profit-loss?from=${fromDate.value}&to=${toDate.value}`); plData.value = r.data.data; };
const fetchHPP = async () => { const r = await api().get('/api/manufaktur/reports/hpp-per-product'); hppData.value = r.data.data; };
const fetchMargin = async () => { const r = await api().get('/api/manufaktur/reports/margin-analysis'); marginData.value = r.data.data; };
const fetchWOVar = async () => { const r = await api().get('/api/manufaktur/reports/wo-variance'); woVar.value = r.data.data; };

const fetchAll = async () => {
    loading.value = true;
    await Promise.all([fetchPL(), fetchHPP(), fetchMargin(), fetchWOVar()]);
    loading.value = false;
};
onMounted(fetchAll);

const fc = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div><h1 class="premium-title">Laporan</h1><p class="premium-subtitle">Analisis laba, HPP per produk, margin, dan variansi produksi</p></div>

    <div class="flex gap-1 bg-slate-100 p-1 rounded-xl w-fit flex-wrap">
      <button v-for="(label, key) in {pl:'Laba rugi', hpp:'HPP per produk', margin:'Margin analisis', wovar:'Variansi WO'}" :key="key"
        @click="activeTab = key as any"
        :class="['px-4 py-2 rounded-lg text-sm font-medium transition-all', activeTab===key ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-700']">
        {{ label }}
      </button>
    </div>

    <div v-if="loading" class="flex justify-center py-12"><div class="w-8 h-8 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div></div>

    <!-- Profit & Loss -->
    <div v-else-if="activeTab==='pl'" class="space-y-4">
      <div class="flex gap-3">
        <div><label class="block text-xs text-slate-500 mb-1">Dari</label><input v-model="fromDate" @change="fetchPL" type="date" class="px-3 py-2 text-sm border border-slate-200 rounded-xl"/></div>
        <div><label class="block text-xs text-slate-500 mb-1">Sampai</label><input v-model="toDate" @change="fetchPL" type="date" class="px-3 py-2 text-sm border border-slate-200 rounded-xl"/></div>
      </div>
      <div v-if="plData" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="glass-card p-5">
          <p class="text-xs text-slate-500 mb-2">Revenue</p>
          <p class="text-xl font-bold text-slate-800">{{ fc(plData.revenue) }}</p>
        </div>
        <div class="glass-card p-5">
          <p class="text-xs text-slate-500 mb-2">HPP / COGS</p>
          <p class="text-xl font-bold text-rose-600">{{ fc(plData.cogs) }}</p>
        </div>
        <div class="glass-card p-5">
          <p class="text-xs text-slate-500 mb-2">Laba kotor</p>
          <p class="text-xl font-bold" :class="plData.gross_profit >= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ fc(plData.gross_profit) }}</p>
        </div>
        <div class="glass-card p-5">
          <p class="text-xs text-slate-500 mb-2">Margin kotor</p>
          <p class="text-xl font-bold" :class="plData.gross_margin >= 20 ? 'text-emerald-600' : 'text-amber-500'">{{ plData.gross_margin?.toFixed(1) }}%</p>
        </div>
      </div>
    </div>

    <!-- HPP per Product -->
    <div v-else-if="activeTab==='hpp'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Produk</th><th>SKU</th><th>HPP</th><th>Harga jual</th><th>Margin</th><th>Stok</th></tr></thead>
          <tbody>
            <tr v-if="hppData.length===0"><td colspan="6" class="text-center text-xs text-slate-400 py-8">Tidak ada data</td></tr>
            <tr v-for="p in hppData" :key="p.id">
              <td class="font-medium">{{ p.name }}</td>
              <td class="text-xs text-slate-400">{{ p.sku ?? '-' }}</td>
              <td class="font-semibold text-rose-600">{{ fc(p.hpp) }}</td>
              <td class="font-semibold text-slate-800">{{ fc(p.selling_price) }}</td>
              <td :class="p.margin_percent >= 20 ? 'text-emerald-600' : 'text-amber-500'" class="font-bold">{{ (p.margin_percent ?? 0).toFixed(1) }}%</td>
              <td>{{ p.stock_qty }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Margin Analysis -->
    <div v-else-if="activeTab==='margin'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>Produk</th><th>Qty terjual</th><th>Revenue</th><th>HPP total</th><th>Laba kotor</th></tr></thead>
          <tbody>
            <tr v-if="marginData.length===0"><td colspan="5" class="text-center text-xs text-slate-400 py-8">Belum ada data penjualan</td></tr>
            <tr v-for="m in marginData" :key="m.product">
              <td class="font-medium">{{ m.product }}</td>
              <td>{{ m.qty_sold }}</td>
              <td class="font-semibold">{{ fc(m.revenue) }}</td>
              <td class="text-rose-500">{{ fc(m.hpp_total) }}</td>
              <td :class="m.gross_profit >= 0 ? 'text-emerald-600 font-semibold' : 'text-rose-600 font-semibold'">{{ fc(m.gross_profit) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- WO Variance -->
    <div v-else-if="activeTab==='wovar'" class="glass-card overflow-hidden">
      <div class="premium-table-container">
        <table class="premium-table">
          <thead><tr><th>WO</th><th>Produk</th><th>Target</th><th>Produksi aktual</th><th>HPP estimasi</th><th>HPP aktual</th><th>Selisih</th></tr></thead>
          <tbody>
            <tr v-if="woVar.length===0"><td colspan="7" class="text-center text-xs text-slate-400 py-8">Belum ada WO selesai</td></tr>
            <tr v-for="w in woVar" :key="w.wo_number">
              <td class="font-mono text-xs text-blue-700">{{ w.wo_number }}</td>
              <td class="font-medium">{{ w.product }}</td>
              <td>{{ w.target_qty }}</td>
              <td>{{ w.produced_qty }}</td>
              <td>{{ fc(w.hpp_estimate) }}</td>
              <td>{{ fc(w.hpp_actual) }}</td>
              <td :class="w.variance <= 0 ? 'text-emerald-600 font-semibold' : 'text-rose-500 font-semibold'">{{ w.variance >= 0 ? '+' : '' }}{{ fc(w.variance) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
