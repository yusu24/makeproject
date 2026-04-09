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
  ShieldCheck,
  Search,
  Settings,
  ChevronDown
} from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';
import api from '../core/api/api';

const isCollapsed = ref(false);
const isMobileOpen = ref(false);
const router = useRouter();
const route = useRoute();

const activeMenuObj = computed(() => {
  const sortedMenu = [...retailMenu].sort((a, b) => b.path.length - a.path.length);
  return sortedMenu.find(item => route.path.startsWith(item.path));
});

const pageTitle = computed(() => activeMenuObj.value ? activeMenuObj.value.name : 'Retail');
const pageIcon = computed(() => activeMenuObj.value ? activeMenuObj.value.icon : null);

const userData = computed(() => {
  const json = localStorage.getItem('user');
  return json ? JSON.parse(json) : {};
});

const userInitials = computed(() => {
  const name = userData.value?.name || 'U';
  return name.split(' ').map((n: string) => n[0]).join('').toUpperCase().substring(0, 2);
});

const effectiveRole = computed(() => {
  const globalRole = userData.value.role;
  if (globalRole === 'super_admin') return 'super_admin';
  const tenantId = localStorage.getItem('tenant_id');
  if (tenantId && userData.value.tenants) {
    const tenant = userData.value.tenants.find((t: any) => String(t.id) === String(tenantId));
    if (tenant?.pivot?.role_in_tenant) return tenant.pivot.role_in_tenant;
  }
  return globalRole || 'staff';
});

const roleLabelMap: Record<string, string> = {
  owner: 'Pemilik Toko',
  super_admin: 'Super Admin',
  admin: 'Admin',
  staff: 'Staff',
  manager: 'Manager',
  cashier: 'Kasir',
};
const roleLabel = computed(() => roleLabelMap[effectiveRole.value] || effectiveRole.value);

const filteredMenu = computed(() => {
  const role = effectiveRole.value.toLowerCase();
  if (role === 'owner' || role === 'super_admin' || role === 'admin') return retailMenu;
  const userPermissions = userData.value.permissions || [];
  return retailMenu.filter(item => {
    if (!item.permission || item.permission === 'dashboard') return true;
    return userPermissions.includes(item.permission);
  });
});

// Group menu for visual separation
const menuGroups = computed(() => [
  {
    label: 'Utama',
    items: filteredMenu.value.filter(i => ['dashboard', 'pos', 'reports'].includes(i.permission || ''))
      .concat(filteredMenu.value.filter(i => i.path === '/retail/dashboard' || i.path === '/retail/pos' || i.path === '/retail/reports'))
      .filter((v, i, a) => a.findIndex(t => t.path === v.path) === i)
  },
  {
    label: 'Katalog',
    items: filteredMenu.value.filter(i => ['products', 'inventory', 'suppliers', 'purchases'].some(p => i.path.includes(p)))
  },
  {
    label: 'Operasional',
    items: filteredMenu.value.filter(i => ['customers', 'staff', 'activity', 'discounts', 'categories', 'receiving'].some(p => i.path.includes(p)))
  }
]);

const toggleSidebar = () => { isCollapsed.value = !isCollapsed.value; };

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
    router.push('/retail/staff');
  }
};

const notifications = ref<any[]>([]);
const isNotificationOpen = ref(false);
const fetchNotifications = async () => {
  try {
    const response: any = await api.get('/retail/reports/notifications');
    notifications.value = response.data || [];
  } catch {}
};

let notificationInterval: any = null;
onMounted(() => {
  fetchNotifications();
  notificationInterval = setInterval(fetchNotifications, 60000);
});
onUnmounted(() => { if (notificationInterval) clearInterval(notificationInterval); });

const getSeverityIcon = (n: any) => {
  if (n.severity === 'error') return AlertCircle;
  if (n.severity === 'warning') return AlertTriangle;
  return Info;
};

const getSeverityColors = (severity: string) => {
  if (severity === 'error') return 'bg-red-500/10 text-red-400';
  if (severity === 'warning') return 'bg-amber-500/10 text-amber-400';
  return 'bg-indigo-500/10 text-indigo-400';
};

const handleNotificationClick = (n: any) => {
  isNotificationOpen.value = false;
  router.push(n.link);
};

const isActive = (path: string) => route.path === path || route.path.startsWith(path + '/');
</script>

<template>
  <div class="retail-scope flex h-screen overflow-hidden" style="background: #f1f5f9;">
    <!-- Impersonation Banner -->
    <div v-if="isImpersonating" class="fixed top-0 left-0 right-0 z-[200] h-9 flex items-center justify-center gap-3 text-xs font-semibold text-white" style="background: linear-gradient(90deg,#4f46e5,#7c3aed);">
      <ShieldCheck :size="14" />
      <span>Anda sedang mengakses sebagai Retail Owner (Impersonasi)</span>
      <button @click="stopImpersonating" class="ml-4 px-3 py-0.5 rounded-full bg-white/20 hover:bg-white/30 transition-colors text-[11px] font-bold">
        Akhiri Sesi
      </button>
    </div>

    <!-- Mobile Backdrop -->
    <div v-if="isMobileOpen" @click="isMobileOpen = false" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[90] lg:hidden" />

    <!-- ─────────── SIDEBAR ─────────── -->
    <aside
      :style="{ width: isCollapsed ? '64px' : '240px', marginTop: isImpersonating ? '36px' : '0' }"
      :class="[
        'flex flex-col flex-shrink-0 transition-all duration-300 z-[100]',
        'fixed inset-y-0 left-0 lg:static lg:flex',
        isMobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isImpersonating ? 'h-[calc(100vh-36px)]' : 'h-screen'
      ]"
      style="background: #0f172a;"
    >
      <!-- Logo -->
      <div class="flex items-center h-14 px-4 border-b flex-shrink-0" style="border-color: rgba(255,255,255,0.06);">
        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background: #6366f1;">
          <Store :size="16" class="text-white" />
        </div>
        <transition name="fade-slide">
          <div v-if="!isCollapsed" class="ml-3 overflow-hidden">
            <h1 class="text-sm font-bold text-white leading-none tracking-tight">RetailOS</h1>
            <p class="text-[10px] mt-0.5" style="color: #64748b;">Manajemen Toko</p>
          </div>
        </transition>
        <!-- Mobile Close -->
        <button @click="isMobileOpen = false" class="ml-auto p-1 text-slate-500 hover:text-white lg:hidden transition-colors">
          <X :size="16" />
        </button>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto retail-scrollbar py-3 px-3">
        <template v-for="group in menuGroups" :key="group.label">
          <div v-if="!isCollapsed && group.items.length > 0" class="px-2 mb-1 mt-3 first:mt-0">
            <span class="text-[10px] font-semibold uppercase tracking-widest" style="color: #334155;">{{ group.label }}</span>
          </div>
          <div v-if="isCollapsed && group.items.length > 0" class="my-1.5 mx-2 border-t" style="border-color: rgba(255,255,255,0.05);"></div>

          <div
            v-for="item in group.items"
            :key="item.path"
            @click="router.push(item.path); isMobileOpen = false;"
            :class="['retail-sidebar-item', isActive(item.path) ? 'active' : '', isCollapsed ? 'justify-center' : '']"
            :title="isCollapsed ? item.name : ''"
          >
            <component :is="item.icon" :size="18" class="flex-shrink-0" />
            <span v-if="!isCollapsed" class="truncate text-[13px]">{{ item.name }}</span>
          </div>
        </template>
      </nav>

      <!-- User Section -->
      <div class="flex-shrink-0 border-t px-3 py-3" style="border-color: rgba(255,255,255,0.06);">
        <!-- Settings shortcut -->
        <div
          @click="router.push('/retail/settings')"
          :class="['retail-sidebar-item mb-1', isActive('/retail/settings') ? 'active' : '', isCollapsed ? 'justify-center' : '']"
          :title="isCollapsed ? 'Pengaturan' : ''"
        >
          <Settings :size="18" class="flex-shrink-0" />
          <span v-if="!isCollapsed" class="truncate text-[13px]">Pengaturan</span>
        </div>

        <!-- User info & logout -->
        <div v-if="!isCollapsed" class="flex items-center gap-2.5 mt-2 px-2">
          <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold text-white flex-shrink-0" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
            {{ userInitials }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-[12px] font-semibold text-white leading-none truncate">{{ userData.name || 'User' }}</p>
            <p class="text-[10px] mt-0.5 truncate" style="color: #475569;">{{ roleLabel }}</p>
          </div>
          <button @click="handleLogout" class="p-1.5 rounded-lg transition-colors flex-shrink-0" style="color: #475569;" title="Logout" @mouseenter="($event.target as HTMLElement).style.color='#ef4444'" @mouseleave="($event.target as HTMLElement).style.color='#475569'">
            <LogOut :size="14" />
          </button>
        </div>
        <div v-else class="flex justify-center mt-2">
          <button @click="handleLogout" class="p-2 rounded-lg transition-colors" style="color:#475569" title="Logout" @mouseenter="($event.target as HTMLElement).style.color='#ef4444'" @mouseleave="($event.target as HTMLElement).style.color='#475569'">
            <LogOut :size="16" />
          </button>
        </div>
      </div>

      <!-- Collapse Toggle (Desktop) -->
      <button
        @click="toggleSidebar"
        class="absolute -right-3 top-16 w-6 h-6 rounded-full hidden lg:flex items-center justify-center transition-colors z-50 shadow-md"
        style="background: #1e293b; border: 1px solid rgba(255,255,255,0.1); color: #64748b;"
        @mouseenter="($event.target as HTMLElement).style.color='#a5b4fc'"
        @mouseleave="($event.target as HTMLElement).style.color='#64748b'"
      >
        <ChevronLeft v-if="!isCollapsed" :size="12" />
        <ChevronRight v-else :size="12" />
      </button>
    </aside>

    <!-- ─────────── MAIN CONTENT ─────────── -->
    <main
      :class="['flex-1 flex flex-col overflow-hidden min-w-0', isImpersonating ? 'mt-9' : '']"
      style="background: #f1f5f9;"
    >
      <!-- Header -->
      <header class="h-14 flex items-center justify-between px-5 flex-shrink-0 z-50 border-b" style="background: #fff; border-color: #e2e8f0;">
        <div class="flex items-center gap-3">
          <!-- Mobile hamburger -->
          <button @click="isMobileOpen = true" class="p-1.5 rounded-lg lg:hidden" style="color: #64748b;">
            <Menu :size="20" />
          </button>
          <!-- Desktop collapse toggle (visible in collapsed mode only on small) -->
          <div class="flex items-center gap-2">
            <component v-if="pageIcon" :is="pageIcon" :size="17" style="color: #6366f1;" />
            <h2 class="text-[15px] font-semibold" style="color: #0f172a; font-family: 'Inter', sans-serif;">{{ pageTitle }}</h2>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <!-- Search (visual) -->
          <button class="hidden md:flex items-center gap-2 px-3 h-8 rounded-lg border text-xs transition-colors" style="color:#94a3b8; border-color:#e2e8f0; background:#f8fafc; font-family:'Inter',sans-serif;">
            <Search :size="13" />
            <span>Cari...</span>
            <kbd class="ml-2 text-[10px] px-1.5 py-0.5 rounded" style="background:#e2e8f0; color:#94a3b8;">⌘K</kbd>
          </button>

          <!-- Notification Bell -->
          <div class="relative">
            <button
              @click="isNotificationOpen = !isNotificationOpen"
              class="relative w-8 h-8 rounded-lg flex items-center justify-center transition-colors"
              style="color:#64748b; background:#f8fafc; border:1px solid #e2e8f0;"
            >
              <Bell :size="16" />
              <span v-if="notifications.length > 0" class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center">
                {{ notifications.length > 9 ? '9+' : notifications.length }}
              </span>
            </button>

            <!-- Notification Dropdown -->
            <div v-if="isNotificationOpen" class="absolute right-0 mt-2 w-80 rounded-xl shadow-xl z-50 overflow-hidden" style="background:#fff; border:1px solid #e2e8f0;">
              <div class="flex items-center justify-between px-4 py-3 border-b" style="border-color:#f1f5f9;">
                <h3 class="text-sm font-semibold" style="color:#0f172a; font-family:'Inter',sans-serif;">Notifikasi</h3>
                <button @click="isNotificationOpen = false" class="text-xs" style="color:#94a3b8;">Tutup</button>
              </div>
              <div class="max-h-72 overflow-y-auto retail-scrollbar divide-y" style="divide-color:#f8fafc;">
                <div v-if="notifications.length === 0" class="py-10 text-center">
                  <Bell :size="24" class="mx-auto mb-2" style="color:#e2e8f0;" />
                  <p class="text-xs" style="color:#94a3b8; font-family:'Inter',sans-serif;">Tidak ada notifikasi baru</p>
                </div>
                <div
                  v-for="(n, i) in notifications" :key="i"
                  @click="handleNotificationClick(n)"
                  class="flex gap-3 px-4 py-3 cursor-pointer transition-colors hover:bg-slate-50"
                >
                  <div :class="['w-8 h-8 rounded-lg flex-shrink-0 flex items-center justify-center', getSeverityColors(n.severity)]">
                    <component :is="getSeverityIcon(n)" :size="15" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-[12.5px] font-medium" style="color:#0f172a; font-family:'Inter',sans-serif;">{{ n.title }}</p>
                    <p class="text-[11px] mt-0.5 line-clamp-2" style="color:#64748b; font-family:'Inter',sans-serif;">{{ n.message }}</p>
                  </div>
                </div>
              </div>
              <div class="px-4 py-2.5 border-t text-center" style="border-color:#f1f5f9;">
                <button @click="router.push('/retail/inventory'); isNotificationOpen=false" class="text-[11px] font-semibold" style="color:#6366f1; font-family:'Inter',sans-serif;">
                  Lihat Semua Inventori →
                </button>
              </div>
            </div>
          </div>

          <!-- Backdrop for notifications -->
          <div v-if="isNotificationOpen" class="fixed inset-0 z-40" @click="isNotificationOpen = false" />

          <!-- User Avatar -->
          <button @click="router.push('/retail/settings')" class="flex items-center gap-2 pl-2 rounded-lg transition-colors" style="font-family:'Inter',sans-serif;">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold text-white flex-shrink-0" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
              {{ userInitials }}
            </div>
            <ChevronDown :size="13" style="color:#94a3b8;" />
          </button>
        </div>
      </header>

      <!-- Page Content -->
      <div class="flex-1 overflow-y-auto retail-scrollbar p-5 lg:p-6">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
.fade-slide-enter-active, .fade-slide-leave-active {
  transition: opacity 0.2s ease, width 0.3s ease;
}
.fade-slide-enter-from, .fade-slide-leave-to {
  opacity: 0;
}
</style>
