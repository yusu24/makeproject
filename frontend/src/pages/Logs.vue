<script setup lang="ts">
import { ref } from 'vue';
import { ClipboardList, Filter, Download, UserPlus, LogIn, Settings, ShieldCheck, ChevronDown } from 'lucide-vue-next';

const selectedFilter = ref('All Activities');
const filters = ['All Activities', 'Authentication', 'Financials', 'System Config'];

const logs = ref([
  { id: 1, type: 'auth', title: 'Owner Identity Established', user: 'Sanjaya Furniture', time: '2 min ago', detail: 'authenticated into tenant workspace from IP 192.168.1.45' },
  { id: 2, type: 'config', title: 'Configuration Modified', user: 'System Admin', time: '15 min ago', detail: 'updated subscription plan "Pro" pricing values' },
  { id: 3, type: 'user', title: 'New Staff Registered', user: 'AgroKita Farm', time: '1 hour ago', detail: 'added new staff member "Ariel Noah" to the dashboard' },
  { id: 4, type: 'auth', title: 'Session Terminated', user: 'Logos Manufacture', time: '2 hours ago', detail: 'manual logout from regional office workstation' },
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
        case 'auth': return 'text-purple-500 bg-purple-50';
        case 'config': return 'text-blue-500 bg-blue-50';
        case 'user': return 'text-pink-500 bg-pink-50';
        default: return 'text-green-500 bg-green-50';
    }
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <ClipboardList :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">System activity logs</h2>
        </div>
        <div class="ml-auto flex gap-3">
            <div class="relative hidden md:block">
                <select 
                    v-model="selectedFilter"
                    class="bg-white border border-gray-100 rounded-md px-4 py-2.5 text-[10px] font-bold text-gray-500 appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff] pr-10 tracking-widest"
                >
                    <option v-for="f in filters" :key="f" :value="f">{{ f }}</option>
                </select>
                <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none" :size="14" />
            </div>
            <button class="btn-purple !py-2.5 !px-5">
                <Download :size="16" />
                <span class="text-[10px] tracking-widest font-bold">Export logs</span>
            </button>
        </div>
    </div>

    <!-- Activity Stream -->
    <div class="purple-card overflow-hidden">
      <div class="p-6 border-b border-gray-50 bg-gray-50/10">
        <h3 class="text-xs font-bold text-gray-400 tracking-widest">Global activity stream</h3>
      </div>
      
      <div class="p-0">
        <div v-for="log in logs" :key="log.id" class="flex gap-6 p-6 border-b border-gray-50 hover:bg-gray-50/50 transition-colors group">
            <!-- Timeline Icon Column -->
            <div class="flex flex-col items-center gap-2">
                <div :class="['w-10 h-10 rounded-full flex items-center justify-center transition-transform group-hover:scale-110 shadow-sm border border-white', getIconColor(log.type)]">
                    <component :is="getIconForType(log.type)" :size="18" />
                </div>
            </div>

            <!-- Content Column -->
            <div class="flex-1">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-1 gap-2">
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-bold text-gray-700 tracking-tight">{{ log.title }}</span>
                        <span class="badge-soft badge-green !text-[9px]">Verified event</span>
                    </div>
                    <span class="text-[10px] font-bold text-gray-300 tracking-widest shrink-0">{{ log.time }}</span>
                </div>
                <p class="text-xs text-gray-500 font-medium leading-relaxed">
                    User <span class="text-[#b66dff] font-bold">{{ log.user }}</span> {{ log.detail }}
                </p>
            </div>
        </div>
      </div>

      <!-- Footer Action -->
      <div class="p-6 bg-gray-50/30 flex justify-center">
        <button class="text-[10px] font-bold text-[#b66dff] tracking-widest hover:tracking-widest hover:scale-105 transition-all flex items-center gap-2">
            Load historical activities <ChevronDown :size="14" />
        </button>
      </div>
    </div>
  </div>
</template>
