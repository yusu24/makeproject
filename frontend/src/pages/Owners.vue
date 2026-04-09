<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { 
  Users, 
  Search, 
  CheckCircle, 
  Ban,
  X,
  Plus,
  LogIn,
  ShieldCheck,
  ChevronDown,
  ChevronLeft,
  ChevronRight
} from 'lucide-vue-next';
import { useRouter } from 'vue-router';
import api from '../core/api/api';

const router = useRouter();

const isLoading = ref(true);
const tenantsList = ref<any[]>([]);
const availablePlans = ref<any[]>([]);
const searchQuery = ref('');
const selectedCategory = ref('All');
const selectedStatus = ref('All');
const showAddModal = ref(false);
const showEditModal = ref(false);

const categories = ['All', 'Jasa', 'Retail', 'Budidaya', 'Manufaktur'];
const statuses = ['All', 'Active', 'Suspended', 'Trial', 'Expired'];

// Form Data - Changed field names to match backend expectations
const newOwner = ref({
  name: '',
  owner_name: '',
  email: '',
  password: '',
  category: 'Retail',
  subscription_plan_id: ''
});

const currentTenant = ref<any>(null);

const fetchData = async () => {
    isLoading.value = true;
    try {
        const [tenantsRes, plansRes] = await Promise.all([
            api.get('/admin/tenants'),
            api.get('/admin/subscription-plans')
        ]);
        tenantsList.value = (tenantsRes as any).data || tenantsRes;
        availablePlans.value = (plansRes as any).data || plansRes || [];
        
        // Default plan for new tenant
        if (availablePlans.value.length > 0) {
            newOwner.value.subscription_plan_id = availablePlans.value[0].id;
        }
    } catch (e) {
        console.error('Fetch data error:', e);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);

const filteredOwners = computed(() => {
  const list = Array.isArray(tenantsList.value) ? tenantsList.value : [];
  return list.filter(tenant => {
    const matchesSearch = tenant.name?.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                         tenant.owner?.email?.toLowerCase().includes(searchQuery.value.toLowerCase());
    const matchesCategory = selectedCategory.value === 'All' || tenant.category?.toLowerCase() === selectedCategory.value.toLowerCase();
    const matchesStatus = selectedStatus.value === 'All' || tenant.status?.toLowerCase() === selectedStatus.value.toLowerCase();
    return matchesSearch && matchesCategory && matchesStatus;
  });
});

const getCategoryIcon = (category: string) => {
  switch (category?.toLowerCase()) {
    case 'retail': return '🛒';
    case 'jasa': return '🛠️';
    case 'budidaya': return '🌱';
    case 'manufaktur': return '🏭';
    default: return '📁';
  }
};

const handleImpersonate = (tenant: any) => {
    const currentUser = localStorage.getItem('user');
    localStorage.setItem('impersonating', 'true');
    localStorage.setItem('original_role', 'super_admin');
    localStorage.setItem('original_user', currentUser || '');
    
    localStorage.setItem('user', JSON.stringify({
        name: tenant.owner?.name || tenant.name,
        email: tenant.owner?.email,
        role: 'owner',
        category: tenant.category?.toLowerCase()
    }));

    if (tenant.id) localStorage.setItem('tenant_id', tenant.id);

    const cat = tenant.category?.toLowerCase();
    if (cat === 'retail') router.push('/retail/dashboard');
    else if (cat === 'budidaya') router.push('/budidaya/dashboard');
    else if (cat === 'jasa') router.push('/jasa/dashboard');
    else if (cat === 'manufaktur') router.push('/manufaktur/dashboard');
    else alert(`Dashboard for ${tenant.category} is under construction.`);
};

const handleAddOwner = async () => {
    try {
        await api.post('/admin/tenants', newOwner.value);
        showAddModal.value = false;
        fetchData();
        // Reset form
        newOwner.value = {
            name: '',
            owner_name: '',
            email: '',
            password: '',
            category: 'Retail',
            subscription_plan_id: availablePlans.value[0]?.id || ''
        };
    } catch (e: any) {
        console.error(e);
        alert(e.response?.data?.message || 'Gagal membuat tenant baru');
    }
};

const openEditModal = (tenant: any) => {
    currentTenant.value = {
        id: tenant.id,
        name: tenant.name,
        category: tenant.category,
        subscription_plan_id: tenant.subscription_plan_id,
        status: tenant.status
    };
    showEditModal.value = true;
};

const handleUpdateTenant = async () => {
    try {
        await api.put(`/admin/tenants/${currentTenant.value.id}`, currentTenant.value);
        showEditModal.value = false;
        fetchData();
    } catch (e: any) {
        console.error(e);
        alert(e.response?.data?.message || 'Gagal memperbarui tenant');
    }
};

const updateStatus = async (tenant: any, status: string) => {
    try {
        await api.put(`/admin/tenants/${tenant.id}`, { status });
        fetchData();
    } catch (e: any) {
        console.error(e);
        alert('Gagal mengubah status tenant');
    }
};
</script>

<template>
  <div class="space-y-8 pb-12 animate-in mt-2">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <Users :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800 tracking-tight">Manajemen owner</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium italic">Kelola seluruh tenant dan langganan bisnis yang aktif</p>
        </div>
        <div class="ml-auto">
            <button @click="showAddModal = true" class="btn-purple">
                <Plus :size="18" />
                Tambah tenant baru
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
          placeholder="Cari berdasarkan nama bisnis atau email..." 
          class="w-full bg-gray-50 border border-gray-100 rounded-md pl-11 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all"
        />
      </div>
      
      <div class="flex items-center gap-3 w-full lg:w-auto">
        <div class="relative min-w-[140px]">
          <select 
            v-model="selectedCategory"
            class="w-full bg-white border border-gray-200 rounded-md px-4 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff]"
          >
            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
          </select>
          <ChevronDown class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 pointer-events-none" :size="14" />
        </div>

        <div class="relative min-w-[140px]">
          <select 
            v-model="selectedStatus"
            class="w-full bg-white border border-gray-200 rounded-md px-4 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest appearance-none cursor-pointer focus:outline-none focus:border-[#b66dff]"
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
            <th class="pl-8 font-bold uppercase tracking-widest">Identitas unit</th>
            <th class="font-bold uppercase tracking-widest">Sektor industri</th>
            <th class="font-bold uppercase tracking-widest">Paket langganan</th>
            <th class="font-bold uppercase tracking-widest">Status</th>
            <th class="font-bold uppercase tracking-widest">Terdaftar</th>
            <th class="text-right pr-8 font-bold uppercase tracking-widest">Aksi</th>
          </tr>
        </thead>
        <tbody v-if="!isLoading">
          <tr v-for="tenant in filteredOwners" :key="tenant.id">
            <td class="pl-8 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center font-bold text-[#b66dff] shadow-sm text-sm border border-purple-100">
                  {{ (tenant.name || 'T').charAt(0).toUpperCase() }}
                </div>
                <div>
                  <p class="text-xs font-bold text-gray-800 tracking-tight">{{ tenant.name }}</p>
                  <p class="text-[10px] text-gray-400 font-bold italic">{{ tenant.owner?.email || 'No email' }}</p>
                </div>
              </div>
            </td>
            <td>
              <div class="flex items-center gap-2">
                <span class="text-lg">{{ getCategoryIcon(tenant.category) }}</span>
                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">{{ tenant.category }}</span>
              </div>
            </td>
            <td>
              <span :class="[
                'badge-soft text-[10px] uppercase font-bold',
                tenant.subscription_plan?.name === 'Enterprise' ? 'badge-purple' : (tenant.subscription_plan?.name === 'Pro' ? 'badge-blue' : 'badge-pink')
              ]">
                {{ tenant.subscription_plan?.name || 'No Plan' }}
              </span>
            </td>
            <td>
              <span :class="['badge-soft text-[10px] uppercase font-bold', tenant.status?.toLowerCase() === 'active' ? 'badge-green' : (tenant.status?.toLowerCase() === 'suspended' ? 'badge-pink' : 'badge-blue')]">
                {{ tenant.status }}
              </span>
            </td>
            <td>
                <span class="text-[10px] font-bold text-gray-400 italic">
                    {{ tenant.created_at ? new Date(tenant.created_at).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '-' }}
                </span>
            </td>
            <td class="pr-8 text-right">
              <div class="flex justify-end gap-2">
                <button @click="updateStatus(tenant, 'active')" class="btn-icon bg-green-50/50 hover:bg-green-100/50" title="Aktifkan">
                  <CheckCircle :size="16" class="text-green-500" />
                </button>
                <button @click="updateStatus(tenant, 'suspended')" class="btn-icon bg-pink-50/50 hover:bg-pink-100/50" title="Suspend">
                  <Ban :size="16" class="text-pink-500" />
                </button>
                <button @click="openEditModal(tenant)" class="btn-icon bg-blue-50/50 hover:bg-blue-100/50" title="Edit Tenant">
                  <Pencil :size="16" class="text-blue-500" />
                </button>
                <button @click="handleImpersonate(tenant)" class="btn-purple !py-2 !px-2.5 shadow-lg shadow-purple-500/20" title="Login sebagai tenant">
                  <LogIn :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="filteredOwners.length === 0">
              <td colspan="6" class="text-center py-20">
                  <div class="flex flex-col items-center opacity-30">
                      <ShieldCheck :size="48" class="mb-4" />
                      <p class="text-xs font-bold uppercase tracking-[0.3em]">Tidak ada tenant yang ditemukan</p>
                  </div>
              </td>
          </tr>
        </tbody>
        <tbody v-else>
            <tr v-for="i in 5" :key="i">
                <td colspan="6" class="p-6">
                    <div class="h-10 bg-gray-50 rounded-xl animate-pulse"></div>
                </td>
            </tr>
        </tbody>
      </table>
      
      <!-- Pagination -->
      <div class="px-8 py-5 border-t border-gray-50 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/20">
        <p class="text-[10px] font-bold text-gray-400 tracking-[0.2em] uppercase italic">Menampilkan {{ filteredOwners.length }} unit bisnis</p>
        <div class="flex gap-2">
          <button class="w-8 h-8 flex items-center justify-center bg-white border border-gray-100 text-gray-400 rounded-xl hover:border-[#b66dff] hover:text-[#b66dff] transition-all">
            <ChevronLeft :size="14" />
          </button>
          <button class="w-8 h-8 flex items-center justify-center bg-[#b66dff] text-white rounded-xl text-xs font-bold shadow-lg shadow-purple-500/20">1</button>
          <button class="w-8 h-8 flex items-center justify-center bg-white border border-gray-100 text-gray-400 rounded-xl hover:border-[#b66dff] hover:text-[#b66dff] transition-all">
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>
    </div>

    <!-- Add Owner Modal -->
    <div v-if="showAddModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in zoom-in-95 duration-300">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-white">
                <h3 class="text-lg font-bold text-gray-800 tracking-tight">Provision unit baru</h3>
                <button @click="showAddModal = false" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Nama bisnis</label>
                    <input v-model="newOwner.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="misal: Maju Jaya Corp" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Sektor</label>
                        <select v-model="newOwner.category" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all cursor-pointer">
                            <option v-for="cat in categories.filter(c => c !== 'All')" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Tier paket</label>
                        <select v-model="newOwner.subscription_plan_id" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all cursor-pointer">
                            <option v-for="plan in availablePlans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Nama Owner</label>
                    <input v-model="newOwner.owner_name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="misal: Nama Pemilik" />
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Email owner</label>
                    <input v-model="newOwner.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="owner@company.com" />
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Password default</label>
                    <input v-model="newOwner.password" type="password" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="••••••••" />
                </div>
            </div>
            <div class="p-6 bg-gray-50/50 flex gap-3 justify-end px-8 border-t border-gray-50">
                <button @click="showAddModal = false" class="btn-secondary !bg-white">Batal</button>
                <button @click="handleAddOwner" class="btn-purple px-8">Setup instance</button>
            </div>
        </div>
    </div>
    <!-- Edit Owner Modal -->
    <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in zoom-in-95 duration-300">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-white">
                <h3 class="text-lg font-bold text-gray-800 tracking-tight">Edit Unit Bisnis</h3>
                <button @click="showEditModal = false" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Nama bisnis</label>
                    <input v-model="currentTenant.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Sektor</label>
                        <select v-model="currentTenant.category" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all cursor-pointer">
                            <option v-for="cat in categories.filter(c => c !== 'All')" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Tier paket</label>
                        <select v-model="currentTenant.subscription_plan_id" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all cursor-pointer">
                            <option v-for="plan in availablePlans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Status</label>
                    <select v-model="currentTenant.status" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all cursor-pointer">
                        <option v-for="st in statuses.filter(s => s !== 'All')" :key="st" :value="st.toLowerCase()">{{ st }}</option>
                    </select>
                </div>
            </div>
            <div class="p-6 bg-gray-50/50 flex gap-3 justify-end px-8 border-t border-gray-50">
                <button @click="showEditModal = false" class="btn-secondary !bg-white">Batal</button>
                <button @click="handleUpdateTenant" class="btn-purple px-8">Simpan Perubahan</button>
            </div>
        </div>
    </div>
  </div>
</template>
