<script setup lang="ts">
import { ref, onMounted } from 'vue';
import api from '../../core/api/api';
import { 
  Plus, 
  Users, 
  ShieldAlert,
  Edit2, 
  Trash2,
  X,
  Check,
  Key,
  LogIn
} from 'lucide-vue-next';

// ... (existing code)

const handleImpersonate = (staff: any) => {
    // 1. Save current user and role
    const currentUser = localStorage.getItem('user');
    if (currentUser) {
        localStorage.setItem('original_user', currentUser);
        const role = JSON.parse(currentUser).role;
        localStorage.setItem('original_role', role || 'owner');
    }
    
    // 2. Set impersonating flag
    localStorage.setItem('impersonating', 'true');
    
    // 3. Set staff user
    const staffUser = { ...staff };
    localStorage.setItem('user', JSON.stringify(staffUser));
    
    // 4. Reload to apply permissions
    window.location.href = '/retail/dashboard';
};

// State
const staffList = ref<any[]>([]);
const isLoading = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const isSaving = ref(false);
const editingId = ref<string | null>(null);

const form = ref({
    name: '',
    email: '',
    password: '',
    role: 'staff',
    permissions: [] as string[]
});

const permissionOptions = [
    { id: 'pos', name: 'Penjualan (POS)', description: 'Akses menu kasir dan transaksi' },
    { id: 'products', name: 'Produk & Kategori', description: 'Kelola data barang dan kategori' },
    { id: 'inventory', name: 'Stok & Gudang', description: 'Lihat dan sesuaikan stok barang' },
    { id: 'purchases', name: 'Pembelian & PO', description: 'Buat PO dan terima barang' },
    { id: 'customers', name: 'Pelanggan', description: 'Kelola data member/pelanggan' },
    { id: 'suppliers', name: 'Supplier', description: 'Kelola data pemasok barang' },
    { id: 'reports', name: 'Laporan Keuangan', description: 'Akses laporan dan analisis data' },
    { id: 'settings', name: 'Pengaturan Toko', description: 'Konfigurasi sistem dan keuangan' }
];

const fetchStaff = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/retail/staff');
        staffList.value = response.data || [];
    } catch (error) {
        console.error('Failed to fetch staff:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchStaff);

const openAddModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.value = {
        name: '',
        email: '',
        password: '',
        role: 'staff',
        permissions: ['pos'] // Default permission
    };
    showModal.value = true;
};

const openEditModal = (staff: any) => {
    isEditing.value = true;
    editingId.value = staff.id;
    form.value = {
        name: staff.name,
        email: staff.email,
        password: '', // Don't show password
        role: staff.role,
        permissions: staff.permissions || []
    };
    showModal.value = true;
};

const togglePermission = (permId: string) => {
    const index = form.value.permissions.indexOf(permId);
    if (index === -1) {
        form.value.permissions.push(permId);
    } else {
        form.value.permissions.splice(index, 1);
    }
};

const saveStaff = async () => {
    if (!form.value.name || !form.value.email || (!isEditing.value && !form.value.password)) {
        alert('Mohon isi semua field yang wajib!');
        return;
    }

    isSaving.value = true;
    try {
        if (isEditing.value && editingId.value) {
            await api.put(`/retail/staff/${editingId.value}`, {
                role: form.value.role,
                permissions: form.value.permissions,
                password: form.value.password || undefined
            });
            alert('Staff berhasil diperbarui');
        } else {
            await api.post('/retail/staff', form.value);
            alert('Staff berhasil ditambahkan');
        }
        
        showModal.value = false;
        await fetchStaff();
    } catch (error: any) {
        console.error('Failed to save staff:', error);
        alert('Gagal menyimpan staff: ' + (error.response?.data?.message || 'Unknown error'));
    } finally {
        isSaving.value = false;
    }
};

const deleteStaff = async (id: string, name: string) => {
    if (confirm(`Apakah Anda yakin ingin menghapus staff "${name}"?`)) {
        try {
            await api.delete(`/retail/staff/${id}`);
            staffList.value = staffList.value.filter(s => s.id !== id);
        } catch (error: any) {
            console.error('Failed to delete staff:', error);
            alert('Gagal menghapus staff: ' + (error.response?.data?.message || 'Unknown error'));
        }
    }
};

const getRoleBadge = (role: string) => {
    switch(role) {
        case 'owner': return 'bg-purple-100 text-purple-700 border-purple-200';
        case 'admin': return 'bg-indigo-100 text-indigo-700 border-indigo-200';
        default: return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-end">
      <button @click="openAddModal" class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium flex items-center gap-2 transition-all shadow-sm">
        <Plus :size="18" />
        Tambah Staff
      </button>
    </div>

    <!-- Staff Table -->
    <div class="glass-card overflow-hidden">
        <div v-if="isLoading" class="p-12 space-y-4">
            <div v-for="i in 5" :key="i" class="h-12 bg-slate-50 rounded-xl animate-pulse"></div>
        </div>

        <div v-else-if="staffList.length === 0" class="py-20 text-center">
            <Users :size="48" class="mx-auto text-slate-200 mb-4" />
            <p class="text-slate-400 font-medium">Belum ada staff terdaftar.</p>
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Staff</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Peran</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden md:table-cell">Izin Akses</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500 hidden lg:table-cell">Dibuat</th>
                        <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="staff in staffList" :key="staff.id" class="hover:bg-slate-50/50 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center font-bold text-indigo-600 border border-indigo-100 group-hover:scale-110 transition-transform uppercase">
                                    {{ staff.name.charAt(0) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800 truncate">{{ staff.name }}</p>
                                    <p class="text-xs text-slate-400 truncate">{{ staff.email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border', getRoleBadge(staff.role)]">
                                {{ staff.role }}
                            </span>
                        </td>
                        <td class="px-6 py-4 hidden md:table-cell">
                            <div class="flex flex-wrap gap-1 max-w-[300px]">
                                <span v-if="staff.role === 'owner'" class="text-[11px] font-medium text-slate-500 italic">Akses Penuh</span>
                                <span v-else v-for="perm in staff.permissions?.slice(0, 3)" :key="perm" class="px-2 py-0.5 bg-slate-50 text-slate-600 rounded-md text-[9px] border border-slate-100">
                                    {{ permissionOptions.find(p => p.id === perm)?.name.split(' ')[0] || perm }}
                                </span>
                                <span v-if="staff.permissions?.length > 3" class="text-[9px] text-slate-400 font-bold">+{{ staff.permissions.length - 3 }}</span>
                                <span v-if="staff.role !== 'owner' && (!staff.permissions || staff.permissions.length === 0)" class="text-[10px] text-rose-400 font-medium">No Access</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-400 hidden lg:table-cell">
                            {{ new Date(staff.created_at).toLocaleDateString() }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-1">
                                <button v-if="staff.role !== 'owner'" @click="openEditModal(staff)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-all" title="Edit">
                                    <Edit2 :size="16" />
                                </button>
                                <button v-if="staff.role !== 'owner'" @click="deleteStaff(staff.id, staff.name)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus">
                                    <Trash2 :size="16" />
                                </button>
                                <button v-if="staff.role !== 'owner'" @click="handleImpersonate(staff)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-all" title="Login Sebagai Staff">
                                    <LogIn :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Staff -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showModal = false"></div>
        <div class="relative bg-white w-full max-w-2xl rounded-[2rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="p-8 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-slate-800">{{ isEditing ? 'Edit Akun Staff' : 'Tambah Staff Baru' }}</h3>
                    <p class="text-sm text-slate-400">{{ isEditing ? 'Perbarui peran dan izin akses staff ini.' : 'Daftarkan pengelola toko baru.' }}</p>
                </div>
                <button @click="showModal = false" class="p-2 bg-slate-50 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                    <X :size="20" />
                </button>
            </div>

            <div class="p-8 overflow-y-auto max-h-[70vh] custom-scrollbar">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                     <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Nama Lengkap</label>
                        <input v-model="form.name" :disabled="isEditing" type="text" class="input-field w-full disabled:bg-slate-50 disabled:text-slate-400" placeholder="Contoh: Budi Rahman" />
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Email Login</label>
                        <input v-model="form.email" :disabled="isEditing" type="email" class="input-field w-full disabled:bg-slate-50 disabled:text-slate-400" placeholder="staff@tokoanda.com" />
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Password Login</label>
                        <div class="relative">
                            <Key class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-300" :size="18" />
                            <input v-model="form.password" type="password" class="input-field w-full pl-10" :placeholder="isEditing ? 'Kosongkan jika tak diubah' : 'Minimal 8 karakter'" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Peran (Role)</label>
                        <select v-model="form.role" class="input-field w-full">
                            <option value="staff">Staff Biasa</option>
                            <option value="admin">Administrator Toko</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="text-sm font-bold text-slate-700 flex items-center gap-2">
                            <ShieldAlert :size="18" class="text-indigo-600" />
                            Izin Akses Menu
                        </label>
                        <span class="text-xs text-indigo-600 font-medium">{{ form.permissions.length }} dipilih</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div 
                            v-for="opt in permissionOptions" 
                            :key="opt.id"
                            @click="togglePermission(opt.id)"
                            :class="[
                                'p-4 rounded-2xl border-2 transition-all cursor-pointer flex items-center gap-3',
                                form.permissions.includes(opt.id) 
                                    ? 'bg-indigo-50 border-indigo-600 ring-4 ring-indigo-50' 
                                    : 'bg-white border-slate-100 hover:border-slate-200'
                            ]"
                        >
                            <div :class="['w-6 h-6 rounded-full flex items-center justify-center transition-colors', form.permissions.includes(opt.id) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-300']">
                                <Check :size="14" />
                            </div>
                            <div class="min-w-0">
                                <p :class="['text-xs font-bold leading-none mb-1', form.permissions.includes(opt.id) ? 'text-indigo-900' : 'text-slate-700']">{{ opt.name }}</p>
                                <p class="text-[10px] text-slate-400 truncate">{{ opt.description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-8 border-t border-slate-100 flex justify-end gap-3 bg-slate-50">
                <button @click="showModal = false" class="px-6 py-2.5 text-sm font-bold text-slate-500 hover:text-slate-700 transition-colors">Batal</button>
                <button @click="saveStaff" :disabled="isSaving" class="px-8 py-2.5 bg-slate-900 hover:bg-black text-white rounded-2xl font-bold text-sm shadow-xl shadow-slate-200 flex items-center gap-2 transition-all active:scale-95 disabled:opacity-50">
                    <span v-if="isSaving">Menyimpan...</span>
                    <span v-else>{{ isEditing ? 'Simpan Perubahan' : 'Buat Akun Staff' }}</span>
                </button>
            </div>
        </div>
    </div>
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
  background: #cbd5e1;
  border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>
