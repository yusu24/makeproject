<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Save, Settings, User, Globe, Mail, CreditCard, Palette, ShieldCheck, Camera } from 'lucide-vue-next';

const activeTab = ref('Profile');
const tabs = [
  { name: 'Profile', icon: User },
  { name: 'General', icon: Settings },
  { name: 'Appearance', icon: Palette },
  { name: 'Localization', icon: Globe },
  { name: 'SMTP', icon: Mail },
  { name: 'Payment', icon: CreditCard }
];

const settings = ref({
  appName: 'MakeProject',
  themeColor: '#b66dff',
  taxDefault: 10,
  maintenanceMode: false,
  smtpHost: 'smtp.mailtrap.io',
  paymentProvider: 'Stripe'
});

const profile = ref({
  name: 'David Greymaax',
  email: 'david@example.com',
  avatar: 'https://i.pravatar.cc/150?u=admin'
});

const isSaving = ref(false);

onMounted(() => {
  const storedUser = localStorage.getItem('user');
  if (storedUser) {
    profile.value = { ...profile.value, ...JSON.parse(storedUser) };
  }
});

const handleAvatarUpload = (event: any) => {
  const file = event.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = (e: any) => {
      profile.value.avatar = e.target.result;
    };
    reader.readAsDataURL(file);
  }
};

const saveAll = () => {
  isSaving.value = true;
  
  // Save profile to localStorage for immediate UI update in header
  localStorage.setItem('user', JSON.stringify(profile.value));
  
  setTimeout(() => {
    isSaving.value = false;
    // Special event or refresh might be needed for header to update if it's not reactive to localStorage
    // For now, we assume simple re-render or layout will pick it up on next load/navigation
    // In a real app, use a store (Pinia/Vuex)
    window.location.reload(); // Simple way to ensure header updates
  }, 1000);
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in text-roboto">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <component :is="tabs.find(t => t.name === activeTab)?.icon" :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">{{ activeTab }} settings</h2>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
      <!-- Tabs Navigation (Purple Style) -->
      <div class="lg:col-span-1 space-y-1">
        <button 
          v-for="tab in tabs" 
          :key="tab.name"
          @click="activeTab = tab.name"
          :class="[
            'w-full flex items-center gap-3 px-5 py-3.5 rounded-lg transition-all duration-300 font-bold text-xs tracking-wider border',
            activeTab === tab.name 
              ? 'bg-white border-gray-100 text-[#b66dff] shadow-sm translate-x-1' 
              : 'bg-transparent border-transparent text-gray-400 hover:text-gray-600 hover:bg-white/50'
          ]"
        >
          <component :is="tab.icon" :size="16" />
          {{ tab.name }}
        </button>
      </div>

      <!-- Settings Form -->
      <div class="lg:col-span-3 purple-card p-8">
        
        <!-- Profile Settings Tab -->
        <div v-if="activeTab === 'Profile'" class="space-y-10">
            <div class="flex flex-col items-center sm:flex-row gap-8 pb-8 border-b border-gray-50">
                <div class="relative group">
                    <div class="w-24 h-24 rounded-2xl border-4 border-white shadow-lg overflow-hidden bg-gray-100">
                        <img :src="profile.avatar" class="w-full h-full object-cover" alt="Profile" />
                    </div>
                    <label class="absolute -bottom-2 -right-2 w-10 h-10 bg-[#b66dff] text-white rounded-xl shadow-lg flex items-center justify-center cursor-pointer hover:scale-110 transition-transform border-4 border-white">
                        <Camera :size="16" />
                        <input type="file" class="hidden" @change="handleAvatarUpload" accept="image/*" />
                    </label>
                </div>
                <div class="text-center sm:text-left">
                    <h3 class="text-lg font-bold text-gray-800">Profile picture</h3>
                    <p class="text-xs text-gray-400 font-medium mt-1">PNG, JPG or GIF. Max size 2MB.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">Display name</label>
                    <input v-model="profile.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="Enter Full Name" />
                </div>
                <div class="space-y-2">
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">Email address</label>
                    <input v-model="profile.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="name@example.com" />
                </div>
            </div>
        </div>

        <!-- General Settings Tab -->
        <div v-if="activeTab === 'General'" class="space-y-10">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-2">
              <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">Application name</label>
              <input v-model="settings.appName" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="Enter App Name" />
            </div>
            <div class="space-y-2">
              <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">Support email</label>
              <input type="email" value="support@makeproject.com" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="support@example.com" />
            </div>
          </div>
          
          <div class="pt-8 border-t border-gray-50 space-y-6">
             <div class="flex items-center justify-between p-5 bg-purple-50/30 rounded-xl border border-purple-50">
               <div>
                 <p class="text-sm font-bold text-gray-700">Maintenance Mode</p>
                 <p class="text-[10px] text-gray-400 font-bold tracking-wider mt-0.5">Restrict access to super admins only</p>
               </div>
               <div 
                 @click="settings.maintenanceMode = !settings.maintenanceMode"
                 :class="['w-12 h-6 rounded-full p-1 cursor-pointer transition-all duration-300', settings.maintenanceMode ? 'bg-[#b66dff]' : 'bg-gray-200']"
               >
                 <div :class="['w-4 h-4 bg-white rounded-full transition-all duration-300 shadow-sm', settings.maintenanceMode ? 'translate-x-6' : 'translate-x-0']"></div>
               </div>
             </div>
          </div>
        </div>

        <!-- SMTP Tab -->
        <div v-if="activeTab === 'SMTP'" class="space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-2">
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">SMTP host</label>
                    <input v-model="settings.smtpHost" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" />
                </div>
                <div class="space-y-2">
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest ml-1">SMTP port</label>
                    <input type="text" value="2525" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" />
                </div>
            </div>
        </div>

        <!-- Under Construction Tabs -->
        <div v-if="!['General', 'SMTP', 'Profile'].includes(activeTab)" class="py-20 text-center flex flex-col items-center">
            <div class="w-12 h-12 bg-gray-50 rounded-xl flex items-center justify-center mb-4 border border-gray-100">
                <ShieldCheck class="text-gray-200" :size="24" />
            </div>
           <p class="text-sm font-bold text-gray-700 tracking-widest">Module under development</p>
           <p class="text-[10px] text-gray-400 font-bold tracking-widest mt-1">Configuring {{ activeTab }}... please wait.</p>
        </div>

        <!-- Action Button -->
        <div class="mt-12 pt-8 border-t border-gray-50 flex justify-end">
          <button @click="saveAll" :disabled="isSaving" class="btn-purple min-w-[200px]">
             <div v-if="isSaving" class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin mr-2"></div>
             <Save v-else :size="16" />
             <span class="text-[11px] tracking-widest">{{ isSaving ? 'Processing...' : 'Save changes' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

