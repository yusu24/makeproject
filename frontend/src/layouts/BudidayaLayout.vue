<script setup lang="ts">
import { ref, computed } from 'vue';
import { RouterView, useRouter, useRoute } from 'vue-router';
import { budidayaMenu } from '../config/navigation';
import { 
  ChevronLeft,
  ChevronRight,
  LogOut,
  Sprout,
  Menu,
  X,
  ShieldCheck,
  Bell,
  Settings as SettingsIcon
} from 'lucide-vue-next';
import api from '../core/api/api';

const isCollapsed = ref(false);
const isMobileOpen = ref(false);
const router = useRouter();
const route = useRoute();
const activeMenu = ref(route.path);
const showNotifications = ref(false);
const showProfileMenu = ref(false);
const notifications = ref<any[]>([]);
const unreadCount = computed(() => notifications.value.filter(n => !n.read).length);

import { onMounted } from 'vue';

onMounted(async () => {
    try {
        const res: any = await api.get('/budidaya/cycles');
        const cycles = res.data.data || res.data;
        const activeCycles = cycles.filter((c: any) => c.status === 'active');
        
        const generatedNotifs: any[] = [];
        
        activeCycles.forEach((cycle: any) => {
            if (cycle.estimated_harvest_date) {
                const harvestDate: any = new Date(cycle.estimated_harvest_date);
                const daysLeft = Math.ceil((harvestDate - new Date().getTime()) / (1000 * 3600 * 24));
                
                if (daysLeft <= 7 && daysLeft > 0) {
                    generatedNotifs.push({
                        id: 'harv_' + cycle.id,
                        title: 'Persiapan Panen',
                        message: `Siklus ${cycle.name} mendekati masa panen dalam ${daysLeft} hari.`,
                        time: 'Baru saja',
                        type: 'warning',
                        read: false
                    });
                } else if (daysLeft <= 0) {
                    generatedNotifs.push({
                        id: 'harv_' + cycle.id,
                        title: 'Waktunya Panen!',
                        message: `Siklus ${cycle.name} sudah memasuki estimasi masa panen.`,
                        time: 'Hari ini',
                        type: 'success',
                        read: false
                    });
                }
            }
        });
        
        if (generatedNotifs.length === 0 && activeCycles.length > 0) {
            generatedNotifs.push({
                id: 'daily_1',
                title: 'Pengingat Harian',
                message: 'Jangan lupa untuk mencatat pemberian pakan hari ini.',
                time: '2 jam lalu',
                type: 'info',
                read: false
            });
        }
        
        notifications.value = generatedNotifs;
    } catch(err) {
        console.error(err);
    }
});

const markAllRead = () => {
    notifications.value.forEach(n => n.read = true);
};

const goToSettings = () => {
    router.push('/budidaya/settings');
    showProfileMenu.value = false;
};


const activeMenuObj = computed(() => {
    const sortedMenu = [...budidayaMenu].sort((a, b) => b.path.length - a.path.length);
    return sortedMenu.find(item => route.path.startsWith(item.path));
});

const pageTitle = computed(() => {
    if (route.path.startsWith('/budidaya/settings')) return 'Pengaturan Profil';
    return activeMenuObj.value ? activeMenuObj.value.name : 'Budidaya Management';
});

const pageIcon = computed(() => {
    if (route.path.startsWith('/budidaya/settings')) return SettingsIcon;
    return activeMenuObj.value ? activeMenuObj.value.icon : null;
});

const user = computed(() => {
    const userJson = localStorage.getItem('user');
    return userJson ? JSON.parse(userJson) : { name: 'Guest', role: 'staff' };
});

const effectiveRole = computed(() => {
    const globalRole = user.value.role;
    if (globalRole === 'super_admin') return 'super_admin';

    const tenantId = localStorage.getItem('tenant_id');
    if (tenantId && user.value.tenants) {
        const tenant = user.value.tenants.find((t: any) => t.id === tenantId);
        if (tenant?.pivot?.role_in_tenant) {
            return tenant.pivot.role_in_tenant;
        }
    }

    return globalRole || 'staff';
});

const filteredMenu = computed(() => {
  return budidayaMenu.filter(item => {
    const role = effectiveRole.value.toLowerCase();
    if (role === 'super_admin' || role === 'owner') return true;
    if (!item.allowedRoles) return true;
    return item.allowedRoles.includes(effectiveRole.value.toLowerCase());
  });
});

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};

const isImpersonating = ref(localStorage.getItem('impersonating') === 'true');

const stopImpersonating = () => {
    const originalRole = localStorage.getItem('original_role');
    const originalUser = localStorage.getItem('original_user');

    if (originalUser) {
        localStorage.setItem('user', originalUser);
        localStorage.removeItem('original_user');
    } else {
        localStorage.setItem('user', JSON.stringify({ role: 'super_admin' }));
    }

    localStorage.removeItem('impersonating');
    localStorage.removeItem('original_role');
    
    if (originalRole === 'super_admin') {
        localStorage.removeItem('tenant_id');
        router.push('/owners');
    } else {
        router.push('/budidaya/users'); 
    }
};

const handleLogout = () => {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
  localStorage.removeItem('tenant_id');
  router.push('/login');
};

const handleMenuClick = (path: string) => {
    activeMenu.value = path;
    router.push(path);
    isMobileOpen.value = false;
};

const userInitials = computed(() => {
    return user.value.name.split(' ').map((n: string) => n[0]).join('').toUpperCase().substring(0, 2);
});
</script>

<template>
  <div class="flex h-screen bg-slate-50 text-slate-800 overflow-hidden relative font-outfit">
    <!-- Impersonation Banner -->
    <div v-if="isImpersonating" class="fixed top-0 left-0 right-0 h-8 bg-emerald-600 text-white z-[100] flex items-center justify-center text-[10px] font-black uppercase tracking-widest gap-4 px-4 shadow-lg">
        <span class="flex items-center gap-2"><ShieldCheck :size="12" /> Viewing as Budidaya Owner (Impersonated)</span>
        <button @click="stopImpersonating" class="bg-white/20 hover:bg-white/30 px-3 py-0.5 rounded-full transition-colors backdrop-blur-sm">Stop Session</button>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div 
      v-if="isMobileOpen" 
      class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[50] lg:hidden"
      @click="isMobileOpen = false"
    ></div>

    <!-- Sidebar -->
    <aside 
      :class="[
        'bg-white border-r border-slate-200 transition-all duration-300 flex flex-col z-[60] shadow-xl lg:shadow-none',
        'fixed inset-y-0 left-0 lg:static lg:flex',
        isMobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isCollapsed ? 'lg:w-20' : 'lg:w-72 w-72',
        isImpersonating ? 'mt-8 h-[calc(100vh-2rem)]' : 'h-screen'
      ]"
    >
      <div class="p-6 flex items-center justify-between">
        <div v-if="!isCollapsed" class="flex items-center gap-3">
          <div class="w-10 h-10 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
            <Sprout class="text-white" :size="20" />
          </div>
          <h1 class="font-bold text-xl tracking-tight text-slate-800 italic">
            Budi<span class="text-emerald-600">daya</span>
          </h1>
        </div>
        <div v-else class="mx-auto">
          <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-md">
            <Sprout class="text-white" :size="28" />
          </div>
        </div>
      </div>

      <nav class="flex-1 px-4 py-4 space-y-2 overflow-y-auto custom-scrollbar">
        <div 
          v-for="item in filteredMenu" 
          :key="item.name"
          @click="handleMenuClick(item.path)"
          :class="[
            'relative flex items-center transition-all duration-200 cursor-pointer',
            (isCollapsed && !isMobileOpen) ? 'justify-center px-0 py-3' : 'gap-3 px-4 py-3 rounded-xl',
            activeMenu === item.path 
                ? 'bg-emerald-50 text-emerald-600 border border-emerald-200 shadow-sm font-medium' 
                : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'
          ]"
        >
          <component :is="item.icon" :size="(isCollapsed && !isMobileOpen) ? 28 : 20" />
          <span v-if="!isCollapsed || isMobileOpen" class="font-medium truncate lg:inline lowercase first-letter:uppercase">{{ item.name }}</span>
          <div v-if="activeMenu === item.path" :class="(isCollapsed && !isMobileOpen) ? 'absolute right-2.5 top-1/2 -translate-y-1/2 w-1.5 h-1.5 bg-emerald-500 rounded-full' : 'ml-auto w-1.5 h-1.5 bg-emerald-500 rounded-full'"></div>
        </div>
      </nav>

      <button 
        @click="toggleSidebar"
        class="absolute -right-3 top-20 w-6 h-6 bg-white border border-slate-200 rounded-full hidden lg:flex items-center justify-center text-slate-400 hover:text-emerald-600 transition-colors z-50 shadow-sm"
      >
        <ChevronLeft v-if="!isCollapsed" :size="14" />
        <ChevronRight v-else :size="14" />
      </button>

      <!-- Sidebar Close (Mobile) -->
      <button 
        @click="isMobileOpen = false"
        class="absolute top-6 right-6 p-2 text-slate-400 lg:hidden"
      >
        <X :size="20" />
      </button>
    </aside>

    <!-- Main Content -->
    <main :class="['flex-1 flex flex-col overflow-hidden relative bg-slate-50', isImpersonating ? 'mt-8 h-[calc(100vh-2rem)]' : 'h-screen']">
      <!-- Header -->
      <header class="h-16 flex items-center justify-between px-4 lg:px-8 bg-white/80 backdrop-blur-md border-b border-slate-200 z-40 sticky top-0">
         <div class="flex items-center gap-4 flex-1 max-w-xl">
           <button @click="isMobileOpen = true" class="p-2 -ml-2 text-slate-500 lg:hidden">
             <Menu :size="24" />
           </button>
           <div class="flex items-center gap-2.5">
             <component v-if="pageIcon" :is="pageIcon" :size="20" class="text-emerald-600 hidden lg:block" />
             <h2 class="text-base lg:text-lg font-bold text-slate-800 truncate tracking-tight capitalize">{{ pageTitle }}</h2>
           </div>
        </div>

        <div class="flex items-center gap-4 lg:gap-6">
          
          <!-- Notifications -->
          <div class="relative">
             <button @click="showNotifications = !showNotifications; showProfileMenu = false" class="relative p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors focus:outline-none">
                <Bell :size="20" />
                <span v-if="unreadCount > 0" class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full animate-pulse border border-white"></span>
             </button>
             
             <!-- Notification Dropdown -->
             <div v-if="showNotifications" class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] border border-slate-100 py-2 z-50 animate-in slide-in-from-top-2 fade-in duration-200">
                <div class="px-4 py-2 border-b border-slate-100 flex justify-between items-center">
                    <span class="font-semibold text-slate-800 text-sm">Notifikasi</span>
                    <button v-if="unreadCount > 0" @click="markAllRead" class="text-xs text-emerald-600 hover:text-emerald-700 font-medium focus:outline-none">Tandai sudah dibaca</button>
                </div>
                <div class="max-h-80 overflow-y-auto custom-scrollbar">
                    <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada notifikasi baru.
                    </div>
                    <div v-else class="flex flex-col">
                        <div v-for="notif in notifications" :key="notif.id" :class="['px-4 py-3 hover:bg-slate-50 transition-colors border-b border-slate-50 last:border-0 relative cursor-pointer', notif.read ? 'opacity-70' : 'bg-emerald-50/30']">
                            <div v-if="!notif.read" class="absolute left-2 top-4 w-1.5 h-1.5 bg-emerald-500 rounded-full"></div>
                            <div class="pl-3">
                                <p class="text-sm font-semibold text-slate-800 mb-0.5">{{ notif.title }}</p>
                                <p class="text-xs text-slate-500 leading-relaxed">{{ notif.message }}</p>
                                <span class="text-[10px] text-slate-400 mt-1 block">{{ notif.time }}</span>
                            </div>
                        </div>
                    </div>
                </div>
             </div>
          </div>

          <!-- Profile -->
          <div class="relative flex items-center gap-2 lg:gap-3 lg:pl-6 lg:border-l lg:border-slate-200">
            <div class="text-right hidden sm:block cursor-pointer" @click="showProfileMenu = !showProfileMenu; showNotifications = false">
              <p class="text-sm font-bold text-slate-800 hover:text-emerald-600 transition-colors">{{ user.name }}</p>
              <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">{{ effectiveRole }}</p>
            </div>
            <button @click="showProfileMenu = !showProfileMenu; showNotifications = false" class="w-8 h-8 lg:w-10 lg:h-10 bg-emerald-50 hover:bg-emerald-100 rounded-lg border border-emerald-100 flex items-center justify-center font-bold text-emerald-600 text-xs lg:text-base transition-colors focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
               {{ userInitials }}
            </button>
            
            <!-- Profile Dropdown -->
            <div v-if="showProfileMenu" class="absolute right-0 top-full mt-2 w-56 bg-white rounded-2xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] border border-slate-100 py-2 z-50 animate-in slide-in-from-top-2 fade-in duration-200">
                <div class="px-4 py-3 border-b border-slate-100 mb-2">
                    <p class="text-sm font-bold text-slate-800 truncate">{{ user.name }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ user.email || 'user@example.com' }}</p>
                </div>
                <button @click="goToSettings" class="w-full flex items-center gap-3 px-4 py-2 hover:bg-slate-50 text-slate-700 text-sm transition-colors text-left focus:outline-none">
                    <SettingsIcon :size="16" class="text-slate-400" />
                    Pengaturan Profil
                </button>
                <button @click="handleLogout" class="w-full flex items-center gap-3 px-4 py-2 hover:bg-rose-50 text-rose-600 text-sm transition-colors mt-1 text-left focus:outline-none">
                    <LogOut :size="16" />
                    Keluar (Logout)
                </button>
            </div>
          </div>
        </div>

        <!-- Transparent overlay to close dropdowns -->
        <div v-if="showNotifications || showProfileMenu" @click="showNotifications = false; showProfileMenu = false" class="fixed inset-0 z-40"></div>
      </header>

      <!-- Content Area -->
      <div class="flex-1 overflow-y-auto p-4 lg:p-8 relative custom-scrollbar">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
.font-outfit {
  font-family: 'Outfit', sans-serif;
}
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #10b981;
  border-radius: 4px;
}
</style>
