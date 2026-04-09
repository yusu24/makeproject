<script setup lang="ts">
import { ref } from 'vue';
import { ClipboardList, Download, UserPlus, LogIn, Settings, ShieldCheck, ChevronDown, Activity, Clock, MoreVertical } from 'lucide-vue-next';

const selectedFilter = ref('Semua aktivitas');
const filters = ['Semua aktivitas', 'Otentikasi', 'Finansial', 'Konfigurasi sistem'];

const logs = ref([
  { id: 1, type: 'auth', title: 'Identitas owner diverifikasi', user: 'Sanjaya Furniture', time: '2 menit yang lalu', detail: 'melakukan otentikasi ke dalam workspace dari IP 192.168.1.45' },
  { id: 2, type: 'config', title: 'Konfigurasi diubah', user: 'Admin sistem', time: '15 menit yang lalu', detail: 'memperbarui pengaturan harga pada paket berlangganan "Pro"' },
  { id: 3, type: 'user', title: 'Staff baru terdaftar', user: 'AgroKita Farm', time: '1 jam yang lalu', detail: 'menambahkan anggota staff baru "Ariel Noah" ke dalam dashboard' },
  { id: 4, type: 'auth', title: 'Sesi berakhir', user: 'Logos Manufacture', time: '2 jam yang lalu', detail: 'logout manual dari workstation kantor regional' },
]);

const getIconForType = (type: string) => {
    switch (type) {
        case 'auth': return LogIn;
        case 'config': return Settings;
        case 'user': return UserPlus;
        default: return ShieldCheck;
    }
};

const getIconColor = (type: string) => {
    switch (type) {
        case 'auth': return 'text-purple-500 bg-purple-50 border-purple-100';
        case 'config': return 'text-blue-500 bg-blue-50 border-blue-100';
        case 'user': return 'text-pink-500 bg-pink-50 border-pink-100';
        default: return 'text-green-500 bg-green-50 border-green-100';
    }
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in mt-2">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <ClipboardList :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800 tracking-tight">Log aktivitas sistem</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium italic">Rekaman seluruh kejadian penting yang terjadi di platform</p>
        </div>
        <div class="ml-auto flex gap-3">
            <div class="relative hidden md:block">
                <select 
                    v-model="selectedFilter"
                    class="bg-white border border-gray-100 rounded-xl px-4 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff] pr-12 transition-all shadow-sm"
                >
                    <option v-for="f in filters" :key="f" :value="f">{{ f }}</option>
                </select>
                <ChevronDown class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none" :size="14" />
            </div>
            <button class="btn-purple !py-2.5 !px-6 shadow-lg shadow-purple-500/20">
                <Download :size="16" />
                <span>Export logs</span>
            </button>
        </div>
    </div>

    <!-- Activity Stream -->
    <div class="purple-card overflow-hidden">
      <div class="p-8 border-b border-gray-50 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-gray-50 rounded-lg text-gray-400">
                <Activity :size="16" />
            </div>
            <h3 class="text-sm font-bold text-gray-700 tracking-tight">Alur aktivitas global</h3>
        </div>
        <div class="flex items-center gap-2 text-[10px] font-bold text-gray-300 uppercase tracking-[0.2em]">
            <Clock :size="12" /> Real-time monitoring
        </div>
      </div>
      
      <div class="divide-y divide-gray-50/50">
        <div v-for="log in logs" :key="log.id" class="flex gap-8 p-8 hover:bg-gray-50/30 transition-all duration-300 group relative">
            <!-- Left border accent on hover -->
            <div class="absolute left-0 top-0 bottom-0 w-1 bg-[#b66dff] scale-y-0 group-hover:scale-y-100 transition-transform origin-top duration-300"></div>

            <!-- Timeline Icon Column -->
            <div class="flex flex-col items-center gap-2 relative z-10">
                <div :class="['w-12 h-12 rounded-2xl flex items-center justify-center transition-all duration-500 group-hover:rotate-6 shadow-sm border', getIconColor(log.type)]">
                    <component :is="getIconForType(log.type)" :size="20" />
                </div>
            </div>

            <!-- Content Column -->
            <div class="flex-1">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-2 gap-4">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold text-gray-700 tracking-tight group-hover:text-[#b66dff] transition-colors">{{ log.title }}</span>
                        <span class="badge-soft badge-green !text-[9px] uppercase font-bold tracking-widest px-2 py-0.5">Verified event</span>
                    </div>
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest shrink-0 italic">{{ log.time }}</span>
                </div>
                <p class="text-xs text-gray-500 font-medium leading-relaxed max-w-2xl">
                    User <span class="text-[#b66dff] font-bold">{{ log.user }}</span> {{ log.detail }}
                </p>
            </div>
            
            <!-- Context Action -->
            <div class="hidden lg:flex items-center">
                <button class="p-2 text-gray-300 hover:text-gray-500 hover:bg-gray-100 rounded-lg transition-all opacity-0 group-hover:opacity-100">
                    <MoreVertical :size="16" />
                </button>
            </div>
        </div>
      </div>

      <!-- Footer Action -->
      <div class="p-8 bg-gray-50/30 flex justify-center border-t border-gray-50">
        <button class="text-[10px] font-bold text-gray-400 uppercase tracking-[0.3em] hover:text-[#b66dff] transition-all flex items-center gap-2 group">
            Muat aktivitas sebelumnya 
            <ChevronDown :size="14" class="group-hover:translate-y-1 transition-transform" />
        </button>
      </div>
    </div>
  </div>
</template>
