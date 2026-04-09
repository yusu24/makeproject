<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { ShieldCheck, Plus, X, Pencil, Trash2, Loader2, Shield } from 'lucide-vue-next';
import api from '../core/api/api';

const admins = ref<any[]>([]);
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
  <div class="space-y-8 pb-12 animate-in mt-2">
    <!-- Header Section -->
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-[#b66dff] rounded-lg flex items-center justify-center text-white shadow-md">
            <ShieldCheck :size="20" />
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800 tracking-tight">Administrator SaaS</h2>
            <p class="text-xs text-gray-400 mt-1 font-medium italic">Kelola akun pengelola platform dengan hak akses penuh</p>
        </div>
        <div class="ml-auto">
            <button @click="openAddModal" class="btn-purple group">
                <Plus :size="18" class="group-hover:rotate-90 transition-transform duration-300" />
                Tambah admin baru
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="purple-table-container">
      <table class="purple-table">
        <thead>
          <tr>
            <th class="pl-8 font-bold uppercase tracking-widest text-[10px]">Identitas administrator</th>
            <th class="font-bold uppercase tracking-widest text-[10px]">Penugasan role</th>
            <th class="font-bold uppercase tracking-widest text-[10px]">Tanggal bergabung</th>
            <th class="text-right pr-8 font-bold uppercase tracking-widest text-[10px]">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="isLoading">
              <td colspan="4" class="py-20 text-center">
                  <div class="flex flex-col items-center gap-3">
                      <Loader2 :size="32" class="animate-spin text-[#b66dff] opacity-40" />
                      <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Mengambil data sistem...</p>
                  </div>
              </td>
          </tr>
          <tr v-for="admin in admins" :key="admin.id" class="group">
            <td class="pl-8 py-5">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center font-bold text-[#b66dff] shadow-sm text-sm border border-purple-100 group-hover:bg-[#b66dff] group-hover:text-white transition-all duration-300">
                  {{ admin.name.charAt(0).toUpperCase() }}
                </div>
                <div>
                  <p class="text-xs font-bold text-gray-800 tracking-tight">{{ admin.name }}</p>
                  <p class="text-[10px] text-gray-400 font-bold italic">{{ admin.email }}</p>
                </div>
              </div>
            </td>
            <td>
              <span class="badge-soft badge-purple text-[10px] uppercase font-bold tracking-widest">Super admin</span>
            </td>
            <td>
              <span class="text-[10px] font-bold text-gray-400 italic">
                  {{ admin.created_at ? new Date(admin.created_at).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '-' }}
              </span>
            </td>
            <td class="pr-8 text-right">
              <div class="flex justify-end gap-2">
                <button @click="openEditModal(admin)" class="btn-icon bg-gray-50/50 hover:bg-purple-50 hover:text-[#b66dff]" title="Ubah Admin">
                  <Pencil :size="16" />
                </button>
                <button @click="deleteAdmin(admin.id)" class="btn-icon bg-gray-50/50 text-pink-400 hover:bg-pink-50 hover:text-pink-600" title="Hapus Admin">
                  <Trash2 :size="16" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!isLoading && admins.length === 0">
            <td colspan="4" class="py-24 text-center">
              <div class="flex flex-col items-center justify-center gap-4 opacity-30">
                  <Shield :size="48" stroke-width="1.5" />
                  <p class="text-[10px] font-bold uppercase tracking-[0.3em]">Tidak ada administrator ditemukan</p>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Admin Form Modal -->
    <div v-if="showAddModal || showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in zoom-in-95 duration-300">
            <div class="p-8 border-b border-gray-50 flex items-center justify-between bg-white">
                <h3 class="text-lg font-bold text-gray-800 tracking-tight">{{ showAddModal ? 'Tambah admin baru' : 'Ubah identitas admin' }}</h3>
                <button @click="showAddModal = false; showEditModal = false" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <X :size="20" />
                </button>
            </div>
            <div class="p-8 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Nama lengkap</label>
                    <input v-model="currentAdmin.name" type="text" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="misal: Bagus Pratama" />
                </div>
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Email korporat</label>
                    <input v-model="currentAdmin.email" type="email" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="admin@example.com" />
                </div>
                <div>
                     <label class="block text-[10px] font-bold text-gray-400 tracking-widest mb-2 ml-1 uppercase">Kata sandi <span class="text-[8px] text-gray-300 font-bold ml-1 normal-case" v-if="showEditModal">(Biarkan kosong jika tidak diubah)</span></label>
                    <input v-model="currentAdmin.password" type="password" class="w-full bg-gray-50 border border-gray-100 rounded-xl px-4 py-3.5 text-sm focus:outline-none focus:ring-4 focus:ring-[#b66dff]/5 focus:border-[#b66dff] transition-all" placeholder="Minimal 8 karakter" />
                </div>
            </div>
            <div class="p-6 bg-gray-50/50 flex gap-3 justify-end px-8 border-t border-gray-50">
                <button @click="showAddModal = false; showEditModal = false" class="btn-secondary !bg-white">Batal</button>
                <button @click="handleSaveAdmin" class="btn-purple px-8">
                    {{ showAddModal ? 'Buat admin' : 'Simpan perubahan' }}
                </button>
            </div>
        </div>
    </div>
  </div>
</template>
