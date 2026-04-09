<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Plus, X, AlertCircle, CheckCircle2, Sparkles, Trash2, Edit3 } from 'lucide-vue-next';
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
  <div class="space-y-8 pb-12 animate-in mt-2">
    <!-- Header -->
    <div class="flex flex-col items-center justify-center text-center gap-4 py-16 relative overflow-hidden rounded-3xl bg-white border border-gray-100 shadow-sm">
      <div class="absolute -top-24 -left-20 w-64 h-64 bg-purple-100/40 rounded-full blur-3xl -z-10"></div>
      <div class="absolute -bottom-24 -right-20 w-64 h-64 bg-blue-50/40 rounded-full blur-3xl -z-10"></div>
      
      <div class="p-3 bg-purple-50 rounded-2xl mb-2">
          <Sparkles class="text-[#b66dff]" :size="32" />
      </div>
      <div>
        <h2 class="text-3xl font-bold text-gray-800 tracking-tight">
           Paket langganan <span class="text-[#b66dff]">transparan</span>
        </h2>
        <p class="text-xs text-gray-400 mt-2 font-medium max-w-sm mx-auto">Atur konfigurasi harga dan fitur untuk setiap tingkatan paket SaaS yang tersedia untuk tenant</p>
      </div>
      <button @click="openAddModal" class="btn-purple mt-6 shadow-lg shadow-purple-500/20 px-8">
        <Plus :size="18" />
        Konfigurasi tier baru
      </button>
    </div>
    
    <!-- Loading State -->
    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto px-4">
        <div v-for="i in 3" :key="i" class="h-[500px] purple-card animate-pulse"></div>
    </div>
    
    <!-- Cards Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto px-4">
      <div v-for="(plan, index) in plans" :key="plan.id" :class="[
          'purple-card relative flex flex-col p-10 group transition-all duration-500 hover:-translate-y-2',
          index === 1 ? 'ring-2 ring-[#b66dff] shadow-2xl scale-105 z-10' : 'hover:shadow-xl'
      ]">
        
        <div v-if="index === 1" class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-[#b66dff] to-[#8c4eff] text-white text-[9px] font-bold px-5 py-1.5 rounded-full tracking-[0.2em] shadow-lg uppercase">Paling populer</div>
        
        <div class="mb-8">
            <h3 class="text-lg font-bold text-gray-800 tracking-tight">{{ plan.name }}</h3>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-1">Tier level {{ index + 1 }}</p>
        </div>
        
        <div class="flex flex-col mb-10 border-t border-b border-gray-50 py-8">
            <div class="flex items-start">
                <span class="text-sm font-bold text-gray-400 mt-2 mr-1">Rp</span>
                <span class="text-5xl font-bold tracking-tighter text-gray-800">
                    {{ parseInt(plan.price).toLocaleString('id-ID').split(',')[0] }}
                </span>
            </div>
            <span class="text-gray-400 font-bold text-[10px] tracking-[0.1em] uppercase mt-4 italic">BILLING PER {{ plan.duration_days }} HARI</span>
        </div>

        <ul class="space-y-5 mb-12 flex-1">
          <li class="flex items-center gap-3 text-xs text-gray-700 font-bold tracking-tight">
             <div class="w-6 h-6 rounded-lg bg-green-50 flex items-center justify-center text-green-500 shrink-0">
                <CheckCircle2 :size="14" />
             </div>
             Maksimal {{ plan.max_staff }} staff
          </li>
          <li v-for="(feature, idx) in plan.features_json" :key="idx" class="flex items-start gap-3 text-xs text-gray-500 font-medium">
             <div class="w-6 h-6 rounded-lg bg-purple-50 flex items-center justify-center text-[#b66dff] shrink-0 opacity-60">
                <CheckCircle2 :size="14" />
             </div>
             <span class="pt-0.5 leading-relaxed">{{ feature.trim() }}</span>
          </li>
        </ul>
        
        <div class="flex flex-col gap-3">
            <button @click="openEditModal(plan)" class="btn-purple !w-full shadow-md group-hover:shadow-purple-500/25">
               <Edit3 :size="14" />
               Ubah tier
            </button>
            <button @click="deletePlan(plan.id)" class="btn-ghost !text-pink-400 hover:!text-pink-600 hover:!bg-pink-50 !w-full !text-[9px] font-bold uppercase tracking-[0.2em] py-3">
               <Trash2 :size="14" />
               Hapus paket
            </button>
        </div>
      </div>
      
      <!-- Empty state -->
      <div v-if="!isLoading && plans.length === 0" class="col-span-full py-32 text-center purple-card">
          <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-6 text-gray-200">
              <AlertCircle :size="32" stroke-width="1.5" />
          </div>
          <p class="text-xs font-bold text-gray-400 uppercase tracking-[0.3em]">Belum ada paket yang dikonfigurasi</p>
          <button @click="openAddModal" class="btn-purple mt-8">Buat paket pertama</button>
      </div>
    </div>

    <!-- Modal form -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in zoom-in-95 duration-300">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-white">
                <h3 class="text-lg font-bold text-gray-800 tracking-tight">{{ currentPlan.id ? 'Edit pengaturan tier' : 'Buat tier baru' }}</h3>
                <button @click="showModal = false" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Nama tier</label>
                    <input v-model="currentPlan.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="misal: Pro Plan, Premium" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Harga (Rp)</label>
                        <input v-model="currentPlan.price" type="number" min="0" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="250000" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Durasi (Hari)</label>
                        <input v-model="currentPlan.duration_days" type="number" min="1" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="30" />
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Jumlah staff maksimal</label>
                    <input v-model="currentPlan.max_staff" type="number" min="1" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="5" />
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Daftar fitur (Garis baru untuk memisahkan)</label>
                    <textarea v-model="featuresText" rows="5" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all leading-relaxed" placeholder="misal: Support Prioritas&#10;Laporan Lanjutan"></textarea>
                </div>
            </div>
            <div class="p-6 bg-gray-50/50 flex gap-3 justify-end px-8 border-t border-gray-50">
                <button @click="showModal = false" class="btn-secondary !bg-white">Batal</button>
                <button @click="handleSavePlan" class="btn-purple px-8">
                    {{ currentPlan.id ? 'Simpan' : 'Launch' }}
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
