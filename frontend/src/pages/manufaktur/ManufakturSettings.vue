<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Save } from 'lucide-vue-next';

const form = ref({ business_name: '', currency: 'IDR', timezone: 'Asia/Jakarta', low_stock_notification: true, notes: '' });
const toast = ref(''); const toastType = ref<'success'|'error'>('success');

const tenant = JSON.parse(localStorage.getItem('user') || '{}');

const showToast = (msg: string, type: 'success'|'error' = 'success') => { toast.value = msg; toastType.value = type; setTimeout(() => toast.value = '', 3000); };

const save = async () => {
    showToast('Pengaturan (demo) – simpan ke backend sesuai kebutuhan tenant');
};

onMounted(() => {
    form.value.business_name = tenant.tenant_name ?? tenant.name ?? '';
});
</script>

<template>
  <div class="space-y-6 max-w-2xl">
    <div><h1 class="premium-title">Pengaturan</h1><p class="premium-subtitle">Konfigurasi modul manufaktur untuk usaha Anda</p></div>

    <Transition name="fade">
      <div v-if="toast" :class="['fixed top-5 right-5 z-50 text-white text-sm px-4 py-3 rounded-xl shadow-lg', toastType==='success'?'bg-emerald-600':'bg-rose-600']">{{ toast }}</div>
    </Transition>

    <div class="glass-card p-6 space-y-5">
      <h2 class="text-sm font-semibold text-slate-700 border-b border-slate-100 pb-3">Informasi usaha</h2>
      <div>
        <label class="form-label">Nama usaha</label>
        <input v-model="form.business_name" class="form-input" placeholder="Nama UMKM Anda"/>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="form-label">Mata uang</label>
          <select v-model="form.currency" class="form-input">
            <option value="IDR">IDR – Rupiah</option>
            <option value="USD">USD – Dolar</option>
          </select>
        </div>
        <div>
          <label class="form-label">Timezone</label>
          <select v-model="form.timezone" class="form-input">
            <option value="Asia/Jakarta">WIB (UTC+7)</option>
            <option value="Asia/Makassar">WITA (UTC+8)</option>
            <option value="Asia/Jayapura">WIT (UTC+9)</option>
          </select>
        </div>
      </div>
    </div>

    <div class="glass-card p-6 space-y-5">
      <h2 class="text-sm font-semibold text-slate-700 border-b border-slate-100 pb-3">Notifikasi & preferensi</h2>
      <div class="flex items-center justify-between">
        <div>
          <p class="text-sm font-medium text-slate-700">Notifikasi stok rendah</p>
          <p class="text-xs text-slate-400 mt-0.5">Tampilkan peringatan saat stok bahan baku di bawah reorder point</p>
        </div>
        <button @click="form.low_stock_notification = !form.low_stock_notification"
          :class="['w-11 h-6 rounded-full transition-colors relative', form.low_stock_notification ? 'bg-blue-600' : 'bg-slate-200']">
          <span :class="['absolute top-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform', form.low_stock_notification ? 'translate-x-5' : 'translate-x-0.5']"></span>
        </button>
      </div>
    </div>

    <div class="glass-card p-6 space-y-5">
      <h2 class="text-sm font-semibold text-slate-700 border-b border-slate-100 pb-3">Catatan tambahan</h2>
      <div><label class="form-label">Catatan konfigurasi</label><textarea v-model="form.notes" class="form-input" rows="3" placeholder="Catatan internal untuk konfigurasi modul..."></textarea></div>
    </div>

    <button @click="save" class="btn-primary flex items-center gap-2"><Save :size="16"/> Simpan pengaturan</button>
  </div>
</template>

<style scoped>
@reference "../../index.css";
.form-label { @apply block text-xs font-medium text-slate-600 mb-1.5; }
.form-input { @apply w-full px-3 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-400 transition-all; }
.fade-enter-active,.fade-leave-active{transition:opacity .2s}.fade-enter-from,.fade-leave-to{opacity:0}
</style>
