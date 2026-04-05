<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { Play, CheckCheck, Info } from 'lucide-vue-next';

const workOrders = ref<any[]>([]);
const loading = ref(false);
const selectedWO = ref<any>(null);
const toast = ref('');
const toastType = ref<'success'|'error'>('success');

const api = () => axios.create({ headers: { Authorization: `Bearer ${localStorage.getItem('token')}` } });
const showToast = (msg: string, type: 'success'|'error' = 'success') => { toast.value = msg; toastType.value = type; setTimeout(() => toast.value = '', 3500); };

const fetchWOs = async () => {
    loading.value = true;
    const r = await api().get('/api/manufaktur/work-orders');
    workOrders.value = r.data.data.filter((wo: any) => ['draft', 'in_progress'].includes(wo.status));
    loading.value = false;
};

onMounted(fetchWOs);

const draftWOs = () => workOrders.value.filter(wo => wo.status === 'draft');
const activeWOs = () => workOrders.value.filter(wo => wo.status === 'in_progress');

const processWO = async (id: string) => {
    try {
        await api().post(`/api/manufaktur/work-orders/${id}/process`);
        await fetchWOs();
        showToast('Produksi dimulai, stok bahan baku dikurangi');
    } catch (e: any) {
        showToast(e.response?.data?.errors?.stock ?? 'Stok tidak mencukupi', 'error');
    }
};

const completeWO = async (wo: any) => {
    const qty = prompt(`Jumlah ${wo.finished_product?.name} yang berhasil diproduksi? (Target: ${wo.target_qty})`);
    if (!qty) return;
    try {
        await api().post(`/api/manufaktur/work-orders/${wo.id}/complete`, { produced_qty: parseFloat(qty) });
        await fetchWOs();
        selectedWO.value = null;
        showToast('Produksi selesai! Stok produk jadi bertambah.');
    } catch (e: any) { showToast(e.response?.data?.message ?? 'Gagal menyelesaikan', 'error'); }
};

const formatCurrency = (v: number) => 'Rp ' + (v ?? 0).toLocaleString('id-ID');
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="premium-title">Produksi</h1>
      <p class="premium-subtitle">Monitor dan eksekusi work order yang sedang berjalan</p>
    </div>

    <Transition name="fade">
      <div v-if="toast" :class="['fixed top-5 right-5 z-50 text-white text-sm px-4 py-3 rounded-xl shadow-lg', toastType==='success' ? 'bg-emerald-600' : 'bg-rose-600']">{{ toast }}</div>
    </Transition>

    <div v-if="loading" class="flex justify-center py-12">
      <div class="w-8 h-8 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <template v-else>
      <div v-if="draftWOs().length > 0">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Menunggu mulai produksi</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <div v-for="wo in draftWOs()" :key="wo.id" class="glass-card p-5">
            <div class="flex items-start justify-between mb-3">
              <div>
                <p class="font-mono text-xs text-blue-600 font-semibold">{{ wo.wo_number }}</p>
                <p class="font-semibold text-slate-800 mt-0.5">{{ wo.finished_product?.name }}</p>
              </div>
              <span class="text-[11px] font-semibold bg-slate-100 text-slate-600 px-2 py-1 rounded-full">Draft</span>
            </div>
            <p class="text-xs text-slate-500 mb-4">Target: <strong>{{ wo.target_qty }} {{ wo.finished_product?.unit }}</strong></p>

            <!-- Material requirements toggle -->
            <div v-if="selectedWO?.id === wo.id" class="mb-4 space-y-1.5">
              <p class="text-xs font-semibold text-slate-600">Kebutuhan bahan</p>
              <div v-for="m in wo.materials" :key="m.id" class="flex justify-between text-xs py-1 border-b border-slate-100">
                <span class="text-slate-600">{{ m.raw_material?.name }}</span>
                <span :class="(m.raw_material?.stock_qty ?? 0) >= m.qty_planned ? 'text-emerald-600 font-medium' : 'text-rose-600 font-semibold'">
                  {{ m.qty_planned }} {{ m.raw_material?.unit }} (stok: {{ m.raw_material?.stock_qty ?? 0 }})
                </span>
              </div>
            </div>

            <div class="flex gap-2">
              <button @click="selectedWO = selectedWO?.id === wo.id ? null : wo" class="flex-1 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-medium hover:bg-slate-50 flex items-center justify-center gap-1">
                <Info :size="13" /> Detail
              </button>
              <button @click="processWO(wo.id)" class="flex-1 py-2 bg-blue-600 text-white rounded-xl text-xs font-semibold hover:bg-blue-700 flex items-center justify-center gap-1">
                <Play :size="13" /> Mulai
              </button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="activeWOs().length > 0">
        <h2 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Sedang diproduksi</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <div v-for="wo in activeWOs()" :key="wo.id" class="glass-card p-5 border border-blue-200">
            <div class="flex items-start justify-between mb-3">
              <div>
                <p class="font-mono text-xs text-blue-600 font-semibold">{{ wo.wo_number }}</p>
                <p class="font-semibold text-slate-800 mt-0.5">{{ wo.finished_product?.name }}</p>
              </div>
              <span class="text-[11px] font-semibold bg-blue-100 text-blue-700 px-2 py-1 rounded-full flex items-center gap-1">
                <span class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-pulse"></span> In progress
              </span>
            </div>
            <p class="text-xs text-slate-500 mb-1">Target: <strong>{{ wo.target_qty }} {{ wo.finished_product?.unit }}</strong></p>
            <p class="text-xs text-slate-500 mb-4">Est. HPP: <strong>{{ formatCurrency(wo.hpp_estimated) }}</strong></p>
            <button @click="completeWO(wo)" class="w-full py-2.5 bg-emerald-600 text-white rounded-xl text-xs font-semibold hover:bg-emerald-700 flex items-center justify-center gap-2">
              <CheckCheck :size="14" /> Selesaikan produksi
            </button>
          </div>
        </div>
      </div>

      <div v-if="draftWOs().length === 0 && activeWOs().length === 0" class="glass-card p-12 text-center text-slate-400">
        <p class="text-sm">Tidak ada work order aktif saat ini.</p>
        <p class="text-xs mt-1">Buat work order dari menu <strong>Work order</strong>.</p>
      </div>
    </template>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
