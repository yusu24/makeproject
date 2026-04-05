<script setup lang="ts">
import { ref } from 'vue';
import { Settings, Bell, Palette, Save, Check, Sliders, Loader2 } from 'lucide-vue-next';

const activeTab = ref('general');
const settings = ref({
  business_name: 'JasaPro Laundry & Spa',
  contact_phone: '08123456789',
  address: 'Jl. Merdeka No. 123, Jakarta',
  currency: 'IDR',
  tax_percent: 11,
  timezone: 'Asia/Jakarta',
  booking_auto_confirm: false,
  notification_email: true,
  theme_color: '#8b5cf6',
});

const saving = ref(false);
const saved = ref(false);

const handleSave = () => {
  saving.value = true;
  setTimeout(() => {
    saving.value = false;
    saved.value = true;
    setTimeout(() => saved.value = false, 3000);
  }, 1000);
};
</script>

<template>
  <div class="space-y-8 animate-in fade-in duration-700 font-outfit">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h1 class="premium-title flex items-center gap-3">
          Sistem konfigurasi <Settings class="text-violet-500" :size="20" />
        </h1>
        <p class="premium-subtitle mt-1">Personalisasi identitas bisnis, preferensi sistem, dan otorisasi</p>
      </div>
      <button @click="handleSave" :disabled="saving" class="btn-primary">
        <Loader2 v-if="saving" :size="18" class="animate-spin" />
        <Check v-else-if="saved" :size="18" class="text-emerald-400" />
        <Save v-else :size="18" />
        <span>{{ saving ? 'Sinkronisasi...' : (saved ? 'Tersimpan' : 'Simpan perubahan') }}</span>
      </button>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
      <!-- Sidebar tabs -->
      <aside class="w-full lg:w-72 space-y-2">
        <button
          @click="activeTab = 'general'"
          :class="['w-full flex items-center gap-4 px-6 py-4 rounded-2xl transition-all text-sm font-medium capitalize',
            activeTab === 'general' ? 'bg-white text-violet-600 border border-violet-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)]' : 'text-slate-400 hover:bg-white/50']"
        >
          <Settings :size="20" /> Profil bisnis
        </button>
        <button
          @click="activeTab = 'booking'"
          :class="['w-full flex items-center gap-4 px-6 py-4 rounded-2xl transition-all text-sm font-medium capitalize',
            activeTab === 'booking' ? 'bg-white text-violet-600 border border-violet-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)]' : 'text-slate-400 hover:bg-white/50']"
        >
          <Sliders :size="20" /> Konfigurasi
        </button>
        <button
          @click="activeTab = 'theme'"
          :class="['w-full flex items-center gap-4 px-6 py-4 rounded-2xl transition-all text-sm font-medium capitalize',
            activeTab === 'theme' ? 'bg-white text-violet-600 border border-violet-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)]' : 'text-slate-400 hover:bg-white/50']"
        >
          <Palette :size="20" /> Tema & brand
        </button>
        <button
          @click="activeTab = 'notifications'"
          :class="['w-full flex items-center gap-4 px-6 py-4 rounded-2xl transition-all text-sm font-medium capitalize',
            activeTab === 'notifications' ? 'bg-white text-violet-600 border border-violet-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)]' : 'text-slate-400 hover:bg-white/50']"
        >
          <Bell :size="20" /> Notifikasi
        </button>
      </aside>

      <!-- Settings Content -->
      <div class="flex-1 bg-white border border-white rounded-[2.5rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden p-10 animate-in slide-in-bottom duration-500">
        <div v-if="activeTab === 'general'" class="space-y-6 max-w-2xl">
          <div class="grid grid-cols-1 gap-4">
            <div>
              <label class="block text-xs font-medium text-slate-400 mb-1.5">Nama bisnis jasa</label>
              <input v-model="settings.business_name" type="text" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-4 focus:ring-violet-500/10 outline-none transition-all" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-400 mb-1.5">No. telepon bisnis</label>
              <input v-model="settings.contact_phone" type="text" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-4 focus:ring-violet-500/10 outline-none transition-all" />
            </div>
            <div>
              <label class="block text-xs font-medium text-slate-400 mb-1.5">Alamat lengkap</label>
              <textarea v-model="settings.address" rows="3" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:ring-4 focus:ring-violet-500/10 outline-none transition-all resize-none"></textarea>
            </div>
          </div>
        </div>

        <div v-if="activeTab === 'booking'" class="space-y-6 max-w-2xl">
          <div class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-100">
              <div>
                <p class="text-sm font-medium text-slate-800">Auto-konfirmasi booking</p>
                <p class="text-xs text-slate-500">Konfirmasi booking pelanggan secara otomatis</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" v-model="settings.booking_auto_confirm" class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-violet-600"></div>
              </label>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                 <label class="block text-xs font-medium text-slate-400 mb-1.5">Pajak standar (%)</label>
                 <input v-model="settings.tax_percent" type="number" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl outline-none" />
              </div>
              <div>
                 <label class="block text-xs font-medium text-slate-400 mb-1.5">Zona waktu</label>
                 <select v-model="settings.timezone" class="w-full px-4 py-2.5 border border-slate-200 rounded-xl outline-none">
                    <option value="Asia/Jakarta">WIB (UTC+7)</option>
                    <option value="Asia/Makassar">WITA (UTC+8)</option>
                    <option value="Asia/Jayapura">WIT (UTC+9)</option>
                 </select>
              </div>
            </div>
          </div>
        </div>

        <div v-if="activeTab === 'theme'" class="space-y-6 max-w-2xl">
          <div>
            <label class="block text-xs font-medium text-slate-400 mb-3">Warna aksen brand</label>
            <div class="flex flex-wrap gap-3">
              <button
                v-for="c in ['#8b5cf6', '#6366f1', '#3b82f6', '#10b981', '#f59e0b', '#ef4444']"
                :key="c"
                @click="settings.theme_color = c"
                class="w-10 h-10 rounded-xl border-4 transition-all"
                :style="{ background: c, borderColor: settings.theme_color === c ? 'white' : 'transparent', boxShadow: settings.theme_color === c ? '0 0 0 2px ' + c : 'none' }"
              ></button>
            </div>
          </div>
        </div>

        <div v-if="activeTab === 'notifications'" class="space-y-6 max-w-2xl">
            <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-100">
              <div>
                <p class="text-sm font-medium text-slate-800">Notifikasi email</p>
                <p class="text-xs text-slate-500">Kirim email untuk setiap pesanan baru</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" v-model="settings.notification_email" class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-violet-600"></div>
              </label>
            </div>
        </div>
      </div>
    </div>
  </div>
</template>
