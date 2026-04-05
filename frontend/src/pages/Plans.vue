<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Plus, X, AlertCircle, CheckCircle2, ChevronDown } from 'lucide-vue-next';
import api from '../core/api/api';

const plans = ref<any[]>([]);
const isLoading = ref(true);

const showModal = ref(false);
const currentPlan = ref({
    id: null,
    name: '',
    duration_days: 30,
    price: 0,
    max_staff: 1,
    features_json: [] as string[],
});
const featuresText = ref('');

const fetchPlans = async () => {
    isLoading.value = true;
    try {
        const res: any = await api.get('/admin/subscription-plans');
        plans.value = res || [];
    } catch (e) {
        console.error(e);
    } finally {
        isLoading.value = false;
    }
};

const openAddModal = () => {
    currentPlan.value = { id: null, name: '', duration_days: 30, price: 0, max_staff: 5, features_json: [] };
    featuresText.value = '';
    showModal.value = true;
};

const openEditModal = (plan: any) => {
    currentPlan.value = { ...plan };
    featuresText.value = plan.features_json ? plan.features_json.join('\n') : '';
    showModal.value = true;
};

const handleSavePlan = async () => {
    currentPlan.value.features_json = featuresText.value.split('\n').map(s => s.trim()).filter(s => s.length > 0);
    try {
        if (currentPlan.value.id) await api.put(`/admin/subscription-plans/${currentPlan.value.id}`, currentPlan.value);
        else await api.post('/admin/subscription-plans', currentPlan.value);
        showModal.value = false;
        fetchPlans();
    } catch (e) {
        console.error(e);
        alert('Gagal menyimpan plan.');
    }
};

const deletePlan = async (id: number) => {
    if(!confirm('Yakin ingin menghapus package ini?')) return;
    try {
        await api.delete(`/admin/subscription-plans/${id}`);
        fetchPlans();
    } catch (e: any) {
        alert(e.response?.data.message || 'Gagal menghapus plan');
    }
};

onMounted(() => {
    fetchPlans();
});
</script>

<template>
  <div class="space-y-8 pb-12 animate-in">
    <!-- Header -->
    <div class="flex flex-col items-center justify-center text-center gap-4 py-10 relative overflow-hidden">
      <div class="absolute top-0 w-64 h-64 bg-purple-100/50 rounded-full blur-3xl -z-10"></div>
      
      <div>
        <h2 class="text-3xl font-bold text-gray-800">
           Simple, transparent <span class="text-[#b66dff]">pricing</span>
        </h2>
      </div>
      <button @click="openAddModal" class="btn-purple mt-4">
        <Plus :size="18" />
        Configure new tier
      </button>
    </div>
    
    <div v-if="isLoading" class="flex flex-col items-center justify-center py-20 text-gray-400 animate-pulse">
        <p class="font-bold text-xs tracking-widest">Fetching pricing tariffs...</p>
    </div>
    
    <!-- Cards Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto px-4">
      <div v-for="(plan, index) in plans" :key="plan.id" :class="[
          'purple-card relative flex flex-col p-8 group',
          index === 1 ? 'ring-2 ring-[#b66dff] shadow-xl scale-105' : ''
      ]">
        
        <div v-if="index === 1" class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-[#b66dff] text-white text-[9px] font-bold px-4 py-1.5 rounded-full tracking-widest shadow-md">Most popular</div>
        
        <h3 class="text-lg font-bold mb-1 text-center text-gray-700 tracking-widest">{{ plan.name }}</h3>
        
        <div class="flex flex-col items-center mt-6 mb-8 border-b border-gray-50 pb-8">
            <div class="flex items-start">
                <span class="text-base font-bold text-gray-400 mt-2 mr-1">Rp</span>
                <span class="text-5xl font-bold tracking-tight text-gray-800">{{ parseInt(plan.price).toLocaleString('id-ID') }}</span>
            </div>
            <span class="text-gray-400 font-bold text-[10px] tracking-widest mt-2">/ {{ plan.duration_days }} days billing</span>
        </div>

        <ul class="space-y-4 mb-10 flex-1">
          <li class="flex items-center gap-3 text-xs text-gray-600 font-bold tracking-tight">
             <CheckCircle2 :size="16" class="text-green-500" />
             Max {{ plan.max_staff }} staff members
          </li>
          <li v-for="(feature, idx) in plan.features_json" :key="idx" class="flex items-start gap-3 text-xs text-gray-500 font-medium">
             <CheckCircle2 :size="16" class="text-[#b66dff] opacity-50 shrink-0" />
             <span class="pt-0.5">{{ feature.trim() }}</span>
          </li>
        </ul>
        
        <div class="flex flex-col gap-2.5">
            <button @click="openEditModal(plan)" class="btn-purple !w-full">
                Edit tier settings
            </button>
            <button @click="deletePlan(plan.id)" class="btn-secondary !bg-transparent !text-pink-500 hover:!bg-pink-50 !w-full !text-[10px] uppercase tracking-widest">
                Delete package
            </button>
        </div>
      </div>
      
      <!-- Empty state -->
      <div v-if="!isLoading && plans.length === 0" class="col-span-full py-24 text-center purple-card">
          <AlertCircle :size="48" class="mx-auto text-gray-200 mb-2" stroke-width="1.5" />
          <p class="text-sm font-bold text-gray-400 tracking-widest">No tiers configured yet</p>
      </div>
    </div>

    <!-- Modal form -->
     <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden animate-in">
            <div class="p-6 border-b border-gray-50 flex items-center justify-between bg-white px-8">
                <h3 class="text-lg font-bold text-gray-800">{{ currentPlan.id ? 'Edit tier settings' : 'Create pricing tier' }}</h3>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Tier name</label>
                    <input v-model="currentPlan.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="e.g. Pro Plan, Premium" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Price (Rp)</label>
                        <input v-model="currentPlan.price" type="number" min="0" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="250000" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Duration (days)</label>
                        <input v-model="currentPlan.duration_days" type="number" min="1" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="30" />
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Maximum staff count</label>
                    <input v-model="currentPlan.max_staff" type="number" min="1" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="5" />
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Included capabilities (New line to separate)</label>
                    <textarea v-model="featuresText" rows="5" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="e.g. Prioritized Support&#10;Advanced Reporting"></textarea>
                </div>
            </div>
            <div class="p-6 bg-gray-50 flex gap-3 justify-end px-8">
                <button @click="showModal = false" class="btn-secondary !bg-white">Cancel</button>
                <button @click="handleSavePlan" class="btn-purple">
                    {{ currentPlan.id ? 'Save changes' : 'Launch tier' }}
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
