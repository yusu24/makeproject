<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { BarChart3, FileBarChart, Calendar, Download, Printer, TrendingUp, DollarSign, Wallet, Clock } from 'lucide-vue-next';

const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';
const getAuthHeaders = () => ({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });

const loading = ref(false);
const dateFrom = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0]);
const dateTo = ref(new Date().toISOString().split('T')[0]);
const report = ref<any>(null);

const fetchReport = async () => {
  loading.value = true;
  try {
    const res = await axios.get(`${API_BASE}/jasa/transactions/report/financial`, {
      ...getAuthHeaders(),
      params: { date_from: dateFrom.value, date_to: dateTo.value }
    });
    report.value = res.data.data;
  } catch { report.value = null; } finally { loading.value = false; }
};

onMounted(fetchReport);

const formatCurrency = (val: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val ?? 0)
    .replace('Rp', 'Rp ');
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Business intelligence <BarChart3 class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Laporan finansial dan analisis pertumbuhan bisnis strategis</p>
      </div>
      <div class="flex items-center gap-2 bg-white/50 backdrop-blur-md p-1.5 rounded-[1.25rem] border border-white shadow-sm">
        <div class="flex items-center px-3 py-2 bg-white rounded-xl border border-slate-100 shadow-inner">
            <Calendar :size="14" class="text-slate-400 mr-2" />
            <input v-model="dateFrom" type="date" class="text-xs font-medium text-slate-700 border-0 focus:ring-0 bg-transparent p-0" />
            <span class="mx-2 text-slate-300">—</span>
            <input v-model="dateTo" type="date" class="text-xs font-medium text-slate-700 border-0 focus:ring-0 bg-transparent p-0" />
        </div>
        <button @click="fetchReport" class="btn-primary">
          <span>Analisis</span>
        </button>
      </div>
    </div>

    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-4 gap-4 animate-pulse">
      <div v-for="i in 4" :key="i" class="bg-white p-6 rounded-2xl border border-slate-100 h-24"></div>
    </div>
    <div v-else-if="report" class="space-y-8">
      <!-- High Level Summary -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Revenue Card -->
        <div class="group relative bg-white rounded-[2rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 overflow-hidden">
            <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-emerald-500/5 group-hover:scale-150 transition-transform duration-700"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-emerald-50 text-emerald-600">
                    <TrendingUp :size="20" />
                </div>
            </div>
            <div class="mt-6 relative z-10">
                <p class="text-[10px] font-medium text-slate-400 mb-1">Total pendapatan</p>
                <p class="text-2xl font-medium text-slate-900 tracking-tight">{{ formatCurrency(report.revenue) }}</p>
            </div>
        </div>

        <!-- Expense Card -->
        <div class="group relative bg-white rounded-[2rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 overflow-hidden">
            <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-rose-500/5 group-hover:scale-150 transition-transform duration-700"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-rose-50 text-rose-600">
                    <Wallet :size="20" />
                </div>
            </div>
            <div class="mt-6 relative z-10">
                <p class="text-[10px] font-medium text-slate-400 mb-1">Total pengeluaran</p>
                <p class="text-2xl font-medium text-rose-600 tracking-tight">{{ formatCurrency(report.expenses) }}</p>
            </div>
        </div>

        <!-- Piutang Card -->
        <div class="group relative bg-white rounded-[2rem] p-8 border border-white shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-500 overflow-hidden">
            <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-blue-500/5 group-hover:scale-150 transition-transform duration-700"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-blue-50 text-blue-600">
                    <Clock :size="20" />
                </div>
            </div>
            <div class="mt-6 relative z-10">
                <p class="text-[10px] font-medium text-slate-400 mb-1">Piutang belum lunas</p>
                <p class="text-2xl font-medium text-blue-600 tracking-tight">{{ formatCurrency(report.receivables) }}</p>
            </div>
        </div>

        <!-- Profit Card -->
        <div class="group relative bg-gradient-to-br from-slate-900 to-slate-800 rounded-[2rem] p-8 shadow-2xl shadow-slate-900/10 hover:shadow-slate-900/20 transition-all duration-500 overflow-hidden">
            <div class="absolute -right-12 -top-12 w-32 h-32 rounded-full bg-white/5 group-hover:scale-150 transition-transform duration-700"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-white/10 text-white backdrop-blur-sm">
                    <DollarSign :size="20" />
                </div>
                <div class="bg-emerald-500 text-white text-[10px] font-medium px-3 py-1.5 rounded-full tracking-tighter capitalize">Laba bersih</div>
            </div>
            <div class="mt-6 relative z-10">
                <p class="text-[10px] font-medium text-white/40 mb-1">Laba bersih estimasi</p>
                <p class="text-2xl font-medium text-white tracking-tight">{{ formatCurrency(report.profit) }}</p>
            </div>
        </div>
      </div>

      <!-- Detail breakdowns -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white rounded-[2.5rem] p-8 border border-white shadow-sm overflow-hidden">
          <div class="flex items-center justify-between mb-8">
            <h3 class="text-base font-medium text-slate-900 flex items-center gap-3 tracking-tight">
              <TrendingUp :size="20" class="text-emerald-500" /> Komponen arus kas
            </h3>
            <span class="text-[10px] font-medium text-slate-400">Pusat pendapatan</span>
          </div>
          <div class="space-y-6">
             <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl">
                <span class="text-xs font-medium text-slate-500">Omzet layanan jasa</span>
                <span class="text-base font-medium text-slate-900">{{ formatCurrency(report.revenue) }}</span>
             </div>
             <div class="flex items-center justify-between p-4 bg-rose-50/50 rounded-2xl">
                <span class="text-xs font-medium text-rose-500">Komisi pegawai (Outstanding)</span>
                <span class="text-base font-medium text-rose-600">-{{ formatCurrency(report.expenses_breakdown?.gaji ?? 0) }}</span>
             </div>
          </div>
        </div>

        <div class="bg-white rounded-[2.5rem] p-8 border border-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between mb-8">
                <h3 class="text-base font-medium text-slate-900 flex items-center gap-3 tracking-tight">
                    <BarChart3 :size="20" class="text-violet-500" /> Volume operasional
                </h3>
                <span class="text-[10px] font-medium text-slate-400">Analitik</span>
            </div>
            <div class="space-y-6">
                <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl">
                    <span class="text-xs font-medium text-slate-500">Total transaksi</span>
                    <span class="text-base font-medium text-slate-900">{{ report.transaction_count ?? 0 }} Tx</span>
                </div>
                <div class="flex items-center justify-between p-4 bg-violet-50/50 rounded-2xl">
                    <span class="text-xs font-medium text-violet-500">Ticket size (Avg)</span>
                    <span class="text-base font-medium text-violet-600">{{ formatCurrency(report.revenue / (report.transaction_count || 1)) }}</span>
                </div>
            </div>
        </div>
      </div>

      <!-- Export actions -->
      <div class="flex flex-col sm:flex-row gap-4">
          <button class="flex-1 bg-white border border-slate-100 py-4 rounded-[1.5rem] text-xs font-medium text-slate-900 hover:bg-slate-50 transition-all flex items-center justify-center gap-3 shadow-sm hover:shadow-md">
            <Download :size="16" class="text-violet-600" /> Ekspor PDF intelejen
          </button>
          <button class="flex-1 bg-white border border-slate-100 py-4 rounded-[1.5rem] text-xs font-medium text-slate-900 hover:bg-slate-50 transition-all flex items-center justify-center gap-3 shadow-sm hover:shadow-md">
            <Printer :size="16" class="text-violet-600" /> Cetak cuplikan laporan
          </button>
      </div>
    </div>

    <div v-else class="text-center py-32 bg-white rounded-[3rem] border border-white shadow-sm animate-in zoom-in-95 duration-700">
      <div class="w-24 h-24 bg-slate-50 rounded-[2.5rem] flex items-center justify-center mx-auto mb-8 transform rotate-12 group-hover:rotate-0 transition-transform">
        <FileBarChart :size="48" class="text-slate-200" />
      </div>
      <p class="text-sm font-medium text-slate-400">Pilih rentang tanggal analisis</p>
      <p class="text-xs text-slate-300 mt-2 font-normal">Klik Analisis untuk melihat visualisasi data</p>
    </div>
  </div>
</template>
