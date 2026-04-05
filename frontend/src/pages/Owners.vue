<script setup lang="ts">
import { ref, computed } from 'vue';
import { 
  Users, 
  Search, 
  Filter, 
  MoreVertical, 
  CheckCircle, 
  AlertCircle,
  Ban,
  X,
  Plus,
  LogIn,
  LayoutDashboard,
  ShieldCheck
} from 'lucide-vue-next';
import { useRouter } from 'vue-router';

const router = useRouter();

const searchQuery = ref('');
const selectedCategory = ref('All');
const selectedStatus = ref('All');
const showAddModal = ref(false);

const categories = ['All', 'Jasa', 'Retail', 'Budidaya', 'Manufaktur'];
const statuses = ['All', 'Active', 'Suspend', 'Trial'];
const plans = ['Basic', 'Pro', 'Enterprise'];

// Form Data
const newOwner = ref({
  name: '',
  email: '',
  password: '',
  category: 'Retail',
  plan: 'Pro'
});

const owners = ref([
  { id: 1, name: 'Sanjaya Furniture', email: 'owner@sanjaya.com', category: 'Retail', plan: 'Enterprise', status: 'Active', userCount: 12, joinDate: '2025-01-15', expiry: '2026-01-15' },
  { id: 2, name: 'CleanUp Services', email: 'contact@cleanup.id', category: 'Jasa', plan: 'Pro', status: 'Active', userCount: 5, joinDate: '2025-02-10', expiry: '2026-02-10' },
  { id: 3, name: 'AgroKita Farm', email: 'admin@agrokita.co', category: 'Budidaya', plan: 'Basic', status: 'Trial', userCount: 2, joinDate: '2026-02-01', expiry: '2026-03-01' },
  { id: 4, name: 'Logos Manufacture', email: 'hr@logos.com', category: 'Manufaktur', plan: 'Enterprise', status: 'Suspend', userCount: 25, joinDate: '2024-11-20', expiry: '2025-11-20' },
  { id: 5, name: 'Bhakti Retail', email: 'bhakti@retail.com', category: 'Retail', plan: 'Pro', status: 'Active', userCount: 8, joinDate: '2025-03-05', expiry: '2026-03-05' },
]);

const filteredOwners = computed(() => {
  return owners.value.filter(owner => {
    const matchesSearch = owner.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                         owner.email.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchesCategory = selectedCategory.value === 'All' || owner.category === selectedCategory.value;
    const matchesStatus = selectedStatus.value === 'All' || owner.status === selectedStatus.value;
    return matchesSearch && matchesCategory && matchesStatus;
  });
});

const getCategoryIcon = (category: string) => {
  switch (category) {
    case 'Retail': return '🛒';
    case 'Jasa': return '🛠️';
    case 'Budidaya': return '🌱';
    case 'Manufaktur': return '🏭';
    default: return '📁';
  }
};

const handleAddOwner = () => {
    owners.value.push({
        id: owners.value.length + 1,
        name: newOwner.value.name,
        email: newOwner.value.email,
        category: newOwner.value.category,
        plan: newOwner.value.plan,
        status: 'Active',
        userCount: 1,
        joinDate: new Date().toISOString().split('T')[0]!,
        expiry: new Date(new Date().setFullYear(new Date().getFullYear() + 1)).toISOString().split('T')[0]!
    });
    showAddModal.value = false;
    newOwner.value = { name: '', email: '', password: '', category: 'Retail', plan: 'Pro' };
};

const handleImpersonate = (owner: any) => {
    const currentUser = localStorage.getItem('user');
    localStorage.setItem('impersonating', 'true');
    localStorage.setItem('original_role', 'super_admin');
    localStorage.setItem('original_user', currentUser || '');
    localStorage.setItem('user', JSON.stringify({
        name: owner.name,
        email: owner.email,
        role: 'owner',
        category: owner.category.toLowerCase()
    }));

    let tenantId = '';
    const cat = owner.category.toLowerCase();
    if (cat === 'retail') tenantId = '9e54a652-944a-4a21-9860-29368d6d6318';
    else if (cat === 'jasa') tenantId = '3c926e4f-2946-4a21-9860-29368d6d6318';
    else if (cat === 'budidaya') tenantId = '460c3bc7-7921-4a65-b2aa-e483006a369c';
    else if (cat === 'manufaktur') tenantId = '4bc6ce66-7b68-43ba-b4fa-c350f7788cb1';
    
    if (tenantId) localStorage.setItem('tenant_id', tenantId);

    if (cat === 'retail') router.push('/retail/dashboard');
    else if (cat === 'budidaya') router.push('/budidaya/dashboard');
    else if (cat === 'jasa') router.push('/jasa/dashboard');
    else if (cat === 'manufaktur') router.push('/manufaktur/dashboard');
    else alert(`Dashboard for ${owner.category} is under construction.`);
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <Users :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">Owner management</h2>
        </div>
        <div class="ml-auto">
            <button @click="showAddModal = true" class="btn-purple">
                <Plus :size="18" />
                Add new owner
            </button>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="purple-card p-5 flex flex-col lg:flex-row items-center gap-4">
      <div class="relative flex-1 w-full group">
        <Search class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-300 group-hover:text-[#b66dff] transition-colors" :size="18" />
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Search by business name or email..." 
          class="w-full bg-gray-50 border border-gray-100 rounded-md pl-11 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all"
        />
      </div>
      
      <div class="flex items-center gap-3 w-full lg:w-auto">
        <div class="relative min-w-[140px]">
          <select 
            v-model="selectedCategory"
            class="w-full bg-white border border-gray-200 rounded-md px-4 py-2.5 text-xs font-bold text-gray-500 appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff]"
          >
            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
          </select>
          <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none" :size="14" />
        </div>

        <div class="relative min-w-[140px]">
          <select 
            v-model="selectedStatus"
            class="w-full bg-white border border-gray-200 rounded-md px-4 py-2.5 text-xs font-bold text-gray-500 appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff]"
          >
            <option v-for="st in statuses" :key="st" :value="st">{{ st }}</option>
          </select>
          <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none" :size="14" />
        </div>
      </div>
    </div>

    <!-- Data Table -->
    <div class="purple-table-container">
      <table class="purple-table">
        <thead>
          <tr>
            <th class="pl-6">Owner Identity</th>
            <th>Industry</th>
            <th>Subscription</th>
            <th>Usage</th>
            <th>Status</th>
            <th>Joined Date</th>
            <th class="text-right pr-6">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="owner in filteredOwners" :key="owner.id">
            <td class="pl-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-purple-50 flex items-center justify-center font-bold text-[#b66dff] shadow-sm text-sm">
                  {{ owner.name.charAt(0) }}
                </div>
                <div>
                  <p class="text-sm font-bold text-gray-700">{{ owner.name }}</p>
                  <p class="text-[10px] text-gray-400 font-bold tracking-tight">{{ owner.email }}</p>
                </div>
              </div>
            </td>
            <td>
              <div class="flex items-center gap-2">
                <span class="text-lg">{{ getCategoryIcon(owner.category) }}</span>
                <span class="text-xs font-bold text-gray-500">{{ owner.category }}</span>
              </div>
            </td>
            <td>
              <span :class="[
                'badge-soft',
                owner.plan === 'Enterprise' ? 'badge-purple' : (owner.plan === 'Pro' ? 'badge-blue' : 'badge-pink')
              ]">
                {{ owner.plan }}
              </span>
            </td>
            <td>
              <div class="flex flex-col">
                <span class="text-xs font-bold text-gray-600">{{ owner.userCount }} Staff</span>
                <span class="text-[10px] font-bold text-gray-300">Active seats</span>
              </div>
            </td>
            <td>
              <span :class="['badge-soft', owner.status === 'Active' ? 'badge-green' : (owner.status === 'Suspend' ? 'badge-pink' : 'badge-blue')]">
                {{ owner.status }}
              </span>
            </td>
            <td>
                <span class="text-xs font-bold text-gray-500">{{ owner.joinDate }}</span>
            </td>
            <td class="pr-6 text-right">
              <div class="flex justify-end gap-2">
                <button class="btn-icon" title="Activate">
                  <CheckCircle :size="16" class="text-green-500" />
                </button>
                <button class="btn-icon" title="Suspend">
                  <Ban :size="16" class="text-pink-500" />
                </button>
                <button @click="handleImpersonate(owner)" class="btn-purple !py-2 !px-2.5" title="Login as tenant">
                  <LogIn :size="16" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      
      <!-- Pagination -->
      <div class="px-6 py-4 border-t border-gray-50 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/30">
        <p class="text-[10px] font-bold text-gray-400 tracking-widest">Showing {{ filteredOwners.length }} items</p>
        <div class="flex gap-1.5">
          <button class="w-8 h-8 flex items-center justify-center bg-white border border-gray-200 text-gray-400 rounded-md hover:border-[#b66dff] hover:text-[#b66dff] transition-all">
            <ChevronLeft :size="14" />
          </button>
          <button class="w-8 h-8 flex items-center justify-center bg-[#b66dff] text-white rounded-md text-xs font-bold shadow-sm">1</button>
          <button class="w-8 h-8 flex items-center justify-center bg-white border border-gray-200 text-gray-500 rounded-md text-xs font-bold hover:border-[#b66dff] hover:text-[#b66dff] transition-all">2</button>
          <button class="w-8 h-8 flex items-center justify-center bg-white border border-gray-200 text-gray-400 rounded-md hover:border-[#b66dff] hover:text-[#b66dff] transition-all">
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </div>

    <!-- Add Owner Modal -->
    <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden animate-in">
            <div class="p-6 border-b border-gray-50 flex items-center justify-between bg-white px-8">
                <h3 class="text-lg font-bold text-gray-800">Provision new tenant</h3>
                <button @click="showAddModal = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Business name</label>
                    <input v-model="newOwner.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="e.g. Maju Jaya Corp" />
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Primary email</label>
                    <input v-model="newOwner.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="owner@company.com" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Industry sector</label>
                        <select v-model="newOwner.category" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all">
                            <option v-for="cat in categories.filter(c => c !== 'All')" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Subscription tier</label>
                        <select v-model="newOwner.plan" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all">
                            <option v-for="plan in plans" :key="plan" :value="plan">{{ plan }}</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="p-6 bg-gray-50 flex gap-3 justify-end px-8">
                <button @click="showAddModal = false" class="btn-secondary !bg-white">Cancel</button>
                <button @click="handleAddOwner" class="btn-purple">Setup instance</button>
            </div>
        </div>
    </div>
  </div>
</template>
