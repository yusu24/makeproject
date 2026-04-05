<script setup lang="ts">
import { ref, computed } from 'vue';
import { RouterView, useRouter, useRoute } from 'vue-router';
import { jasaMenu } from '../config/navigation';
import {
  ChevronLeft,
  ChevronRight,
  LogOut,
  Briefcase,
  Menu,
  X,
  Bell
} from 'lucide-vue-next';

const isCollapsed = ref(false);
const isMobileOpen = ref(false);
const router = useRouter();
const route = useRoute();
const activeMenu = ref(route.path);

const user = computed(() => {
    const json = localStorage.getItem('user');
    return json ? JSON.parse(json) : { name: 'Guest', role: 'staff' };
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
  return jasaMenu.filter(item => {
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
        router.push('/jasa/employees'); 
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
  <div class="flex h-screen bg-slate-50 text-slate-800 overflow-hidden relative">
    <!-- Impersonation banner -->
    <div v-if="isImpersonating" class="fixed top-0 left-0 right-0 h-8 bg-violet-600 text-white z-[100] flex items-center justify-center text-[10px] font-medium gap-4 px-4 shadow-lg">
        <span class="flex items-center gap-2"><ShieldCheck :size="12" /> Sesi impersonasi: pemilik - Jasa Pro</span>
        <button @click="stopImpersonating" class="bg-white/20 hover:bg-white/30 px-3 py-0.5 rounded-full transition-colors backdrop-blur-sm">Berhenti</button>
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
      <!-- Logo -->
      <div class="p-5 flex items-center justify-between border-b border-slate-100">
        <div v-if="!isCollapsed" class="flex items-center gap-3">
          <div class="w-10 h-10 bg-gradient-to-br from-violet-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg shadow-violet-500/25">
            <Briefcase class="text-white" :size="20" />
          </div>
          <div>
            <h1 class="font-bold text-lg tracking-tight text-slate-800">
              Jasa<span class="text-violet-600 italic">Pro</span>
            </h1>
            <p class="text-[10px] text-slate-400 font-medium">Manajemen jasa</p>
          </div>
        </div>
        <div v-else class="mx-auto">
          <div class="w-12 h-12 bg-gradient-to-br from-violet-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-md mb-2">
            <Briefcase class="text-white" :size="28" />
          </div>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto custom-scrollbar">
        <div
          v-for="item in filteredMenu"
          :key="item.name"
          @click="handleMenuClick(item.path)"
          :class="[
            'flex items-center transition-all duration-200 cursor-pointer group',
            isCollapsed && !isMobileOpen ? 'justify-center px-0 py-2' : 'gap-3 px-3 py-2.5 rounded-xl',
            activeMenu === item.path
              ? 'bg-violet-50 text-violet-700 border border-violet-200 shadow-sm'
              : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50'
          ]"
        >
          <div :class="[
            'flex-shrink-0 rounded-lg flex items-center justify-center transition-all',
            isCollapsed && !isMobileOpen ? 'w-12 h-12' : 'w-8 h-8',
            activeMenu === item.path
              ? 'bg-violet-100 text-violet-600'
              : 'text-slate-400 group-hover:text-slate-600'
          ]">
            <component :is="item.icon" :size="isCollapsed && !isMobileOpen ? 28 : 17" />
          </div>
          <span v-if="!isCollapsed || isMobileOpen" class="font-medium text-sm truncate">{{ item.name }}</span>
          <div v-if="activeMenu === item.path && (!isCollapsed || isMobileOpen)" class="ml-auto w-1.5 h-1.5 bg-violet-500 rounded-full"></div>
        </div>
      </nav>

      <!-- User / Logout -->
      <div class="p-3 border-t border-slate-100">
        <button @click="handleLogout" :class="['w-full flex items-center transition-all duration-200 text-rose-500 hover:bg-rose-50 hover:text-rose-600', isCollapsed && !isMobileOpen ? 'justify-center px-0 py-2' : 'gap-3 px-3 py-2.5 rounded-xl']">
          <div :class="['rounded-lg bg-rose-50 flex items-center justify-center transition-all', isCollapsed && !isMobileOpen ? 'w-12 h-12' : 'w-8 h-8']">
            <LogOut :size="isCollapsed && !isMobileOpen ? 28 : 17" />
          </div>
          <span v-if="!isCollapsed" class="font-medium text-sm">Keluar</span>
        </button>
      </div>

      <!-- Collapse Toggle -->
      <button
        @click="toggleSidebar"
        class="absolute -right-3 top-20 w-6 h-6 bg-white border border-slate-200 rounded-full hidden lg:flex items-center justify-center text-slate-400 hover:text-violet-600 transition-colors z-50 shadow-sm"
      >
        <ChevronLeft v-if="!isCollapsed" :size="14" />
        <ChevronRight v-else :size="14" />
      </button>

      <!-- Mobile Close -->
      <button
        @click="isMobileOpen = false"
        class="absolute top-5 right-5 p-2 text-slate-400 lg:hidden"
      >
        <X :size="20" />
      </button>
    </aside>

    <!-- Main Content -->
    <main :class="['flex-1 flex flex-col overflow-hidden relative bg-slate-50', isImpersonating ? 'mt-8 h-[calc(100vh-2rem)]' : 'h-screen']">
      <!-- Header -->
      <header class="h-16 flex items-center justify-between px-4 lg:px-8 bg-white/80 backdrop-blur-md border-b border-slate-200 z-40 sticky top-0">
        <div class="flex items-center gap-4 flex-1">
          <button @click="isMobileOpen = true" class="p-2 -ml-2 text-slate-500 lg:hidden">
            <Menu :size="24" />
          </button>
          <div>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <button class="relative p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
            <Bell :size="20" />
          </button>
          <div class="flex items-center gap-2 pl-3 border-l border-slate-200">
            <div class="text-right hidden sm:block">
              <p class="text-sm font-medium text-slate-800">{{ user.name }}</p>
              <p class="text-[10px] text-violet-500 font-medium capitalize">{{ effectiveRole }}</p>
            </div>
            <div class="w-9 h-9 bg-gradient-to-br from-violet-500 to-indigo-600 rounded-lg flex items-center justify-center font-medium text-white text-xs">
              {{ userInitials }}
            </div>
          </div>
        </div>
      </header>

      <!-- Content Area -->
      <div class="flex-1 overflow-y-auto p-4 lg:p-8 relative custom-scrollbar">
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
  background: #8b5cf6;
  border-radius: 4px;
}
</style>
