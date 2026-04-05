<script setup lang="ts">
import { ref } from 'vue';
import { RouterView, useRouter, useRoute } from 'vue-router';
import { 
  LayoutDashboard, 
  Users, 
  Package, 
  ClipboardList, 
  BarChart3, 
  Settings,
  ShieldCheck,
  LogOut,
  Bell,
  Search,
  Mail,
  Power,
  ChevronDown,
  Menu
} from 'lucide-vue-next';

const isCollapsed = ref(false);
const showNotifications = ref(false);
const router = useRouter();
const route = useRoute();

const notifications = ref([
  { id: 1, title: 'New owner registered', time: '5 min ago', icon: Users, color: 'bg-purple-100 text-[#b66dff]' },
  { id: 2, title: 'Subscription plan updated', time: '1 hour ago', icon: Package, color: 'bg-blue-100 text-blue-500' },
  { id: 3, title: 'Server backup completed', time: '3 hours ago', icon: ShieldCheck, color: 'bg-green-100 text-green-500' },
]);

const toggleNotifications = () => {
  showNotifications.value = !showNotifications.value;
};

const menuItems = [
  { name: 'Dashboard', icon: LayoutDashboard, path: '/', color: 'text-purple-500' },
  { name: 'Owner Management', icon: Users, path: '/owners', color: 'text-blue-500' },
  { name: 'SaaS Admins', icon: ShieldCheck, path: '/saas-admins', color: 'text-pink-500' },
  { name: 'Subscription Plans', icon: Package, path: '/plans', color: 'text-orange-500' },
  { name: 'Activity Logs', icon: ClipboardList, path: '/logs', color: 'text-green-500' },
  { name: 'Category Analytics', icon: BarChart3, path: '/analytics', color: 'text-cyan-500' },
  { name: 'Global Settings', icon: Settings, path: '/settings', color: 'text-red-500' },
];

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};

const handleLogout = () => {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
  router.push('/login');
};

// Get user info from localStorage
const user = JSON.parse(localStorage.getItem('user') || '{"name": "David Greymaax", "email": "david@example.com"}');
</script>

<template>
  <div class="flex h-screen bg-[#f2f2f9] overflow-hidden">
    <!-- Purple Style White Sidebar -->
    <aside 
      :class="[
        'bg-white transition-all duration-300 flex flex-col z-30 shadow-[0_0_20px_rgba(0,0,0,0.05)] border-r border-gray-100',
        isCollapsed ? 'w-20' : 'w-[260px]'
      ]"
    >
      <!-- Logo Section -->
      <div class="h-20 flex items-center px-6 shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 bg-[#b66dff] rounded-lg flex items-center justify-center shadow-md">
            <LayoutDashboard class="text-white" :size="18"/>
          </div>
          <h1 v-if="!isCollapsed" class="font-bold text-2xl tracking-tight text-[#b66dff] font-heading">
            Purple
          </h1>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 px-0 space-y-1 overflow-y-auto custom-scrollbar pt-6">
        <div 
          v-for="item in menuItems" 
          :key="item.name"
          @click="router.push(item.path)"
          :class="[
            'sidebar-link relative group',
            isCollapsed ? 'justify-center' : '',
            route.path === item.path ? 'sidebar-link-active' : ''
          ]"
        >
          <component 
            :is="item.icon" 
            :size="20" 
            :class="[isCollapsed ? '' : 'mr-1', item.color]" 
          />
          <span v-if="!isCollapsed" class="truncate">{{ item.name }}</span>
          
          <!-- Active Indicator -->
          <div v-if="route.path === item.path" class="sidebar-active-indicator"></div>
        </div>
      </nav>

      <!-- Logout Button (Sidebar Bottom) -->
      <div class="p-4 border-t border-gray-50">
        <button 
            @click="handleLogout" 
            :class="[
                'w-full flex items-center gap-3 p-3 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 transition-all duration-300', 
                isCollapsed ? 'justify-center px-0' : 'px-4'
            ]"
        >
          <Power :size="isCollapsed ? 24 : 18" />
          <span v-if="!isCollapsed" class="font-bold text-xs tracking-wider text-inherit">Sign out</span>
        </button>
      </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col min-w-0 overflow-hidden text-roboto">
      
      <!-- Purple Header -->
      <header class="h-20 bg-white flex items-center justify-between px-6 shrink-0 shadow-sm z-20">
        <div class="flex items-center gap-6 flex-1">
          <button @click="toggleSidebar" class="text-gray-400 hover:text-[#b66dff] transition-colors cursor-pointer">
            <Menu :size="20" />
          </button>
        </div>

        <div class="flex items-center gap-2 md:gap-5">
          <!-- Notification Dropdown -->
          <div class="relative">
            <button 
               @click="toggleNotifications"
               class="p-2 text-gray-400 hover:text-[#b66dff] transition-colors relative cursor-pointer"
            >
              <Bell :size="20" />
              <span class="absolute top-2 right-2 w-2 h-2 bg-[#b66dff] rounded-full border-2 border-white shadow-sm"></span>
            </button>

            <!-- Notifications List -->
            <div 
              v-if="showNotifications"
              class="absolute right-0 mt-3 w-80 bg-white rounded-xl shadow-2xl border border-gray-100 overflow-hidden z-50 animate-in fade-in slide-in-from-top-2 duration-200"
            >
              <div class="p-4 border-b border-gray-50 flex items-center justify-between bg-gray-50/50">
                <h4 class="text-xs font-bold text-gray-800 tracking-wider">NOTIFICATIONS</h4>
                <button @click="notifications = []" class="text-[10px] font-bold text-[#b66dff] hover:underline">Clear all</button>
              </div>
              <div class="max-h-[350px] overflow-y-auto">
                <div v-if="notifications.length === 0" class="py-12 text-center">
                    <p class="text-xs text-gray-400 font-bold uppercase tracking-wider">No new alerts</p>
                </div>
                <div 
                  v-for="notif in notifications" 
                  :key="notif.id"
                  class="p-4 flex gap-4 hover:bg-gray-50/80 transition-colors cursor-pointer border-b last:border-0 border-gray-50"
                >
                   <div :class="['w-10 h-10 rounded-lg flex items-center justify-center shrink-0 shadow-sm', notif.color]">
                     <component :is="notif.icon" :size="18" />
                   </div>
                   <div class="flex flex-col">
                      <p class="text-xs font-bold text-gray-700 leading-tight">{{ notif.title }}</p>
                      <p class="text-[10px] text-gray-400 font-medium mt-1">{{ notif.time }}</p>
                   </div>
                </div>
              </div>
              <div class="p-3 border-t border-gray-50 text-center">
                 <button class="text-[10px] font-bold text-gray-400 hover:text-gray-600 tracking-widest uppercase">View all activities</button>
              </div>
            </div>
          </div>

          <!-- User Profile Dropdown -->
          <div 
            @click="router.push('/settings')"
            class="flex items-center gap-2 px-3 py-1 cursor-pointer hover:bg-gray-50 rounded-lg transition-all border border-transparent hover:border-gray-100"
            title="Edit user account"
          >
             <img :src="user.avatar || 'https://i.pravatar.cc/150?u=admin'" alt="User" class="w-8 h-8 rounded-full border border-gray-200 object-cover">
             <span class="text-sm font-bold text-gray-600 hidden sm:block">{{ user.name }}</span>
             <ChevronDown class="text-gray-400" :size="14" />
          </div>


        </div>
      </header>

      <!-- Scrollable Content -->
      <div class="flex-1 overflow-x-hidden overflow-y-auto w-full p-4 md:p-8 custom-scrollbar">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(182, 109, 255, 0.1);
  border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: rgba(182, 109, 255, 0.3);
}
</style>
