<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { ShieldCheck, Plus, Search, MoreVertical, X, AlertCircle, Pencil, Trash2 } from 'lucide-vue-next';
import api from '../core/api/api';

const admins = ref<any[]>([]);
const searchQuery = ref('');
const showAddModal = ref(false);
const showEditModal = ref(false);

const currentAdmin = ref({
    id: null,
    name: '',
    email: '',
    password: ''
});

const isLoading = ref(true);

const fetchAdmins = async () => {
    isLoading.value = true;
    try {
        const res: any = await api.get('/admin/saas-admins');
        admins.value = res || [];
    } catch (e) {
        console.error(e);
    } finally {
        isLoading.value = false;
    }
};

const handleSaveAdmin = async () => {
    try {
        if (currentAdmin.value.id) {
            await api.put(`/admin/saas-admins/${currentAdmin.value.id}`, currentAdmin.value);
        } else {
            await api.post('/admin/saas-admins', currentAdmin.value);
        }
        showAddModal.value = false;
        showEditModal.value = false;
        fetchAdmins();
    } catch (e) {
        console.error(e);
        alert('Gagal menyimpan admin');
    }
};

const openAddModal = () => {
    currentAdmin.value = { id: null, name: '', email: '', password: '' };
    showAddModal.value = true;
};

const openEditModal = (admin: any) => {
    currentAdmin.value = { ...admin, password: '' };
    showEditModal.value = true;
};

const deleteAdmin = async (id: number) => {
    if (!confirm('Yakin ingin menghapus admin ini?')) return;
    try {
        await api.delete(`/admin/saas-admins/${id}`);
        fetchAdmins();
    } catch (e: any) {
        if (e.response?.status === 403) {
            alert('Anda tidak bisa menghapus akun Anda sendiri.');
        } else {
            alert('Gagal menghapus admin.');
        }
    }
};

onMounted(() => {
    fetchAdmins();
});
</script>

<template>
  <div class="space-y-8 pb-12 animate-in">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <ShieldCheck :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">SaaS administrators</h2>
        </div>
        <div class="ml-auto">
            <button @click="openAddModal" class="btn-purple">
                <Plus :size="18" />
                Add new admin
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="purple-table-container">
      <table class="purple-table">
        <thead>
          <tr>
            <th class="pl-6">Administrator Identity</th>
            <th>Role Assignment</th>
            <th>Joined Date</th>
            <th class="text-right pr-6">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
              <td colspan="4" class="py-16 text-center text-gray-400 animate-pulse font-bold text-xs uppercase tracking-widest">
                  Fetching system records...
              </td>
          </tr>
          <tr v-for="admin in admins" :key="admin.id">
            <td class="pl-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-pink-50 flex items-center justify-center font-bold text-pink-500 shadow-sm text-sm">
                  {{ admin.name.charAt(0) }}
                </div>
                <div>
                  <p class="text-sm font-bold text-gray-700">{{ admin.name }}</p>
                  <p class="text-[10px] text-gray-400 font-bold tracking-tight">{{ admin.email }}</p>
                </div>
              </div>
            </td>
            <td>
              <span class="badge-soft badge-purple">Super Admin</span>
            </td>
            <td>
              <span class="text-xs font-bold text-gray-500">{{ new Date(admin.created_at).toLocaleDateString() }}</span>
            </td>
            <td class="pr-6 text-right">
              <div class="flex justify-end gap-2 text-roboto">
                <button @click="openEditModal(admin)" class="btn-icon" title="Edit Admin">
                  <Pencil :size="16" />
                </button>
                <button @click="deleteAdmin(admin.id)" class="btn-icon !text-pink-500 hover:!bg-pink-50" title="Delete Admin">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!isLoading && admins.length === 0">
            <td colspan="4" class="py-16 text-center">
              <div class="flex flex-col items-center justify-center gap-2">
                  <AlertCircle :size="48" class="text-gray-200" stroke-width="1.5" />
                  <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">No administrators found</p>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Admin Form Modal -->
    <div v-if="showAddModal || showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden animate-in">
            <div class="p-6 border-b border-gray-50 flex items-center justify-between bg-white px-8">
                <h3 class="text-lg font-bold text-gray-800">{{ showAddModal ? 'Provision new admin' : 'Edit admin identity' }}</h3>
                <button @click="showAddModal = false; showEditModal = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Full legal name</label>
                    <input v-model="currentAdmin.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="e.g. John Doe" />
                </div>
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Corporate email address</label>
                    <input v-model="currentAdmin.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="admin@example.com" />
                </div>
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1">Secure password <span class="text-[9px] text-gray-300 font-bold ml-1" v-if="showEditModal">(Leave blank if unchanged)</span></label>
                    <input v-model="currentAdmin.password" type="password" class="w-full bg-gray-50 border border-gray-100 rounded-md px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#b66dff]/10 focus:border-[#b66dff] transition-all" placeholder="At least 8 characters" />
                </div>
            </div>
            <div class="p-6 bg-gray-50 flex gap-3 justify-end px-8">
                <button @click="showAddModal = false; showEditModal = false" class="btn-secondary !bg-white">Cancel</button>
                <button @click="handleSaveAdmin" class="btn-purple">
                    {{ showAddModal ? 'Create admin' : 'Save changes' }}
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
