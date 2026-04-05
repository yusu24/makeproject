<script setup lang="ts">
import { ref, computed } from 'vue';
import { RouterView, useRouter, useRoute } from 'vue-router';
import { retailMenu } from '../config/navigation';
import { 
  ChevronLeft,
  ChevronRight,
  LogOut,
  Bell,
  Store,
  Menu,
  X,
  AlertTriangle,
  Info,
  AlertCircle,
  Clock,
  ShieldCheck
} from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';
import api from '../core/api/api';

const isCollapsed = ref(false);
const isMobileOpen = ref(false);
const router = useRouter();
const route = useRoute();
const activeMenu = ref(route.path);

const activeMenuObj = computed(() => {
    const sortedMenu = [...retailMenu].sort((a, b) => b.path.length - a.path.length);
    return sortedMenu.find(item => route.path.startsWith(item.path));
});

const pageTitle = computed(() => activeMenuObj.value ? activeMenuObj.value.name : 'Retail Management');
const pageIcon = computed(() => activeMenuObj.value ? activeMenuObj.value.icon : null);

// RBAC Logic
const userData = computed(() => {
    const json = localStorage.getItem('user');
    return json ? JSON.parse(json) : {};
});
const userPermissions = computed(() => userData.value.permissions || []);

const effectiveRole = computed(() => {
    const globalRole = userData.value.role;
    if (globalRole === 'super_admin') return 'super_admin';

    // Check for tenant-specific role
    const tenantId = localStorage.getItem('tenant_id');
    if (tenantId && userData.value.tenants) {
        const tenant = userData.value.tenants.find((t: any) => t.id === tenantId);
        if (tenant?.pivot?.role_in_tenant) {
            return tenant.pivot.role_in_tenant;
        }
    }

    return globalRole || 'staff';
});

const filteredMenu = computed(() => {
  // Owners and super admins get everything
  const role = effectiveRole.value.toLowerCase();
  if (role === 'owner' || role === 'super_admin' || role === 'admin') {
      return retailMenu;
  }
  
  // Filter for staff based on permissions array
  return retailMenu.filter(item => {
      // If no permission specified, show it (e.g. dashboard)
      if (!item.permission || item.permission === 'dashboard') return true;
      return userPermissions.value.includes(item.permission);
  });
});

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};

const handleLogout = () => {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
  localStorage.removeItem('tenant_id');
  router.push('/login');
};

const isImpersonating = ref(localStorage.getItem('impersonating') === 'true');

const stopImpersonating = () => {
    const originalRole = localStorage.getItem('original_role');
    const originalUser = localStorage.getItem('original_user');

    // Restore user
    if (originalUser) {
        localStorage.setItem('user', originalUser);
        localStorage.removeItem('original_user');
    } else {
        // Fallback for Super Admin
        localStorage.setItem('user', JSON.stringify({ role: 'super_admin' }));
    }

    localStorage.removeItem('impersonating');
    localStorage.removeItem('original_role');
    
    // Only remove tenant_id if we are going back to Super Admin
    if (originalRole === 'super_admin') {
        localStorage.removeItem('tenant_id');
        router.push('/owners');
    } else {
        // We are Owner (or other) impersonating Staff
        // Go back to Staff list
        router.push('/retail/staff');
    }
};

// Notifications Logic
const notifications = ref<any[]>([]);
const isNotificationOpen = ref(false);
const fetchNotifications = async () => {
    try {
        const response: any = await api.get('/retail/reports/notifications');
        notifications.value = response.data || [];
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    }
};

let notificationInterval: any = null;

onMounted(() => {
    fetchNotifications();
    notificationInterval = setInterval(fetchNotifications, 60000); // Check every minute
});

onUnmounted(() => {
    if (notificationInterval) clearInterval(notificationInterval);
});

const getSeverityClass = (severity: string) => {
    switch (severity) {
        case 'error': return 'bg-rose-100 text-rose-600';
        case 'warning': return 'bg-orange-100 text-orange-600';
        case 'info': return 'bg-blue-100 text-blue-600';
        default: return 'bg-slate-100 text-slate-600';
    }
};

const getSeverityIcon = (notification: any) => {
    switch (notification.severity) {
        case 'error': return AlertCircle;
        case 'warning': return AlertTriangle;
        default: return Info;
    }
};

const handleNotificationClick = (notification: any) => {
    isNotificationOpen.value = false;
    router.push(notification.link);
};
</script>

<template>
  <div class="flex h-screen bg-slate-50 text-slate-800 overflow-hidden relative font-outfit">
    <!-- Impersonation Banner -->
    <div v-if="isImpersonating" class="fixed top-0 left-0 right-0 h-8 bg-indigo-600 text-white z-[100] flex items-center justify-center text-[10px] font-black uppercase tracking-widest gap-4 px-4 shadow-lg">
        <span class="flex items-center gap-2"><ShieldCheck :size="12" /> Viewing as Retail Owner (Impersonated)</span>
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
          <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-violet-600 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-500/20">
            <Store class="text-white" :size="20" />
          </div>
          <h1 class="font-bold text-xl tracking-tight text-slate-800">
            Retail<span class="text-indigo-600">POS</span>
          </h1>
        </div>
        <div v-else class="mx-auto">
          <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-violet-600 rounded-xl flex items-center justify-center shadow-md mb-2">
            <Store class="text-white" :size="28" />
          </div>
        </div>
      </div>

      <nav class="flex-1 px-4 py-4 space-y-2 overflow-y-auto custom-scrollbar">
        <div 
          v-for="item in filteredMenu" 
          :key="item.name"
          @click="activeMenu = item.path; router.push(item.path); isMobileOpen = false"
          :class="[
            'flex items-center transition-all duration-200 cursor-pointer',
            isCollapsed && !isMobileOpen ? 'justify-center px-0 py-3' : 'gap-3 px-4 py-3 rounded-xl',
            activeMenu === item.path 
                ? 'bg-indigo-50 text-indigo-600 border border-indigo-200 shadow-sm font-medium' 
                : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'
          ]"
        >
          <component :is="item.icon" :size="isCollapsed && !isMobileOpen ? 28 : 20" />
          <span v-if="!isCollapsed || isMobileOpen" class="font-medium truncate lg:inline">{{ item.name }}</span>
          <div v-if="activeMenu === item.path && (!isCollapsed || isMobileOpen)" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-1.5 h-1.5 bg-indigo-500 rounded-full"></div>
        </div>
      </nav>

      <div class="p-4 border-t border-slate-100">
        <button @click="handleLogout" :class="['w-full flex items-center transition-all duration-200 text-rose-500 hover:bg-rose-50 hover:text-rose-600', isCollapsed && !isMobileOpen ? 'justify-center px-0 py-3' : 'gap-3 px-4 py-3 rounded-xl']">
          <LogOut :size="isCollapsed && !isMobileOpen ? 28 : 20" />
          <span v-if="!isCollapsed" class="font-medium">Logout</span>
        </button>
      </div>

      <button 
        @click="toggleSidebar"
        class="absolute -right-3 top-20 w-6 h-6 bg-white border border-slate-200 rounded-full hidden lg:flex items-center justify-center text-slate-400 hover:text-indigo-600 transition-colors z-50 shadow-sm"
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
             <component v-if="pageIcon" :is="pageIcon" :size="20" class="text-indigo-600 hidden lg:block" />
             <h2 class="text-base lg:text-lg font-bold text-slate-800 truncate tracking-tight capitalize">{{ pageTitle }}</h2>
           </div>
        </div>

        <div class="flex items-center gap-6">
          <!-- Notification Bell & Dropdown -->
          <div class="relative">
            <button 
                @click="isNotificationOpen = !isNotificationOpen"
                class="relative p-2 text-slate-400 hover:text-slate-600 transition-colors bg-slate-50 rounded-xl hover:bg-slate-100"
            >
              <Bell :size="20" />
              <span v-if="notifications.length > 0" class="absolute -top-1 -right-1 w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full border-2 border-white flex items-center justify-center animate-bounce">
                {{ notifications.length }}
              </span>
            </button>

            <!-- Notification Dropdown -->
            <div 
                v-if="isNotificationOpen" 
                class="absolute right-0 mt-4 w-80 sm:w-96 bg-white border border-slate-200 rounded-3xl shadow-2xl z-50 overflow-hidden animate-in fade-in slide-in-from-top-4 duration-300"
            >
                <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <h3 class="font-bold text-slate-800 flex items-center gap-2">
                        Notifikasi
                        <span class="px-2 py-0.5 bg-indigo-100 text-indigo-600 rounded-full text-[10px]">{{ notifications.length }} Baru</span>
                    </h3>
                    <button @click="isNotificationOpen = false" class="text-[10px] font-bold text-slate-400 hover:text-indigo-600 transition-colors">Tutup</button>
                </div>

                <div class="max-h-[400px] overflow-y-auto custom-scrollbar">
                    <div v-if="notifications.length === 0" class="p-10 text-center flex flex-col items-center">
                        <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4">
                            <Bell :size="24" class="text-slate-300" />
                        </div>
                        <p class="text-sm font-bold text-slate-400">Tidak ada notifikasi baru</p>
                        <p class="text-[10px] text-slate-300 mt-1">Semua aman terkendali</p>
                    </div>

                    <div 
                        v-for="(n, idx) in notifications" 
                        :key="idx"
                        @click="handleNotificationClick(n)"
                        class="p-4 border-b border-slate-50 hover:bg-slate-50 transition-colors cursor-pointer group"
                    >
                        <div class="flex gap-4">
                            <div :class="['w-10 h-10 rounded-xl shrink-0 flex items-center justify-center', getSeverityClass(n.severity)]">
                                <component :is="getSeverityIcon(n)" :size="18" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-0.5">
                                    <p class="text-xs font-bold text-slate-800">{{ n.title }}</p>
                                    <span class="text-[9px] text-slate-400 flex items-center gap-1 shrink-0">
                                        <Clock :size="10" />
                                        Tadi
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 leading-relaxed line-clamp-2">{{ n.message }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 text-center">
                    <button @click="router.push('/retail/inventory')" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest hover:text-indigo-700 transition-colors">
                        Lihat Data Inventori
                    </button>
                </div>
            </div>
          </div>
          
          <!-- Backdrop for dropdown -->
          <div v-if="isNotificationOpen" class="fixed inset-0 z-40" @click="isNotificationOpen = false"></div>
          <div class="flex items-center gap-2 lg:gap-3 lg:pl-6 lg:border-l lg:border-slate-200">
            <div class="text-right hidden sm:block">
              <p class="text-sm font-semibold text-slate-800">{{ userData.value?.name || userData.name }}</p>
              <p class="text-xs text-slate-500 uppercase">{{ effectiveRole }}</p>
            </div>
            <div class="w-8 h-8 lg:w-10 lg:h-10 bg-indigo-50 rounded-lg border border-indigo-100 flex items-center justify-center font-bold text-indigo-600 text-xs lg:text-base">
               {{ userData.name?.split(' ').map((n: string) => n[0]).join('').toUpperCase().substring(0, 2) }}
            </div>
          </div>
        </div>
      </header>

      <!-- Content Area -->
      <div class="flex-1 overflow-y-auto p-4 lg:p-8 relative">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #334155;
  border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #475569;
}
</style>
