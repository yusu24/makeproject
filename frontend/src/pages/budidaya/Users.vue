<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import api from '../../core/api/api';
import { 
  Plus, 
  Users as UsersIcon, 
  ShieldAlert,
  Edit2, 
  Trash2,
  X,
  Check,
  Key,
  LogIn,
  Loader2,
  UserCheck,
  UserX
} from 'lucide-vue-next';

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
    { id: 'dashboard',   name: 'Kontrol panel',        icon: '📊', description: 'Lihat ringkasan dan statistik utama' },
    { id: 'master-data', name: 'Master data',           icon: '🗂️', description: 'Kelola data tipe, lokasi, dan pakan' },
    { id: 'cycles',      name: 'Siklus budidaya',       icon: '🔄', description: 'Atur dan pantau siklus budidaya' },
    { id: 'monitoring',  name: 'Monitoring harian',     icon: '📋', description: 'Input data harian dan kualitas air' },
    { id: 'financials',  name: 'Keuangan & panen',      icon: '💰', description: 'Kelola biaya operasional dan hasil panen' },
    { id: 'reports',     name: 'Analisis & laporan',    icon: '📈', description: 'Lihat analisis performa dan laporan' }
];

const fetchStaff = async () => {
    isLoading.value = true;
    try {
        const response: any = await api.get('/budidaya/staff');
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
        permissions: ['dashboard', 'monitoring']
    };
    showModal.value = true;
};

const openEditModal = (staff: any) => {
    isEditing.value = true;
    editingId.value = staff.id;
    form.value = {
        name: staff.name,
        email: staff.email,
        password: '',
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
        alert('Mohon lengkapi semua data yang wajib diisi.');
        return;
    }

    isSaving.value = true;
    try {
        if (isEditing.value && editingId.value) {
            await api.put(`/budidaya/staff/${editingId.value}`, {
                role: form.value.role,
                permissions: form.value.permissions,
                password: form.value.password || undefined
            });
        } else {
            await api.post('/budidaya/staff', form.value);
        }
        showModal.value = false;
        await fetchStaff();
    } catch (error: any) {
        console.error('Failed to save user:', error);
        const msg = error.response?.data?.message || 'Terjadi kesalahan, coba lagi.';
        alert(msg);
    } finally {
        isSaving.value = false;
    }
};

const deleteStaff = async (id: string, name: string) => {
    if (!confirm(`Hapus pengguna "${name}"? Tindakan ini tidak dapat dibatalkan.`)) return;
    try {
        await api.delete(`/budidaya/staff/${id}`);
        staffList.value = staffList.value.filter(s => s.id !== id);
    } catch (error: any) {
        console.error('Failed to delete user:', error);
        alert('Gagal menghapus pengguna: ' + (error.response?.data?.message || 'Terjadi kesalahan.'));
    }
};

const getRoleBadge = (role: string) => {
    switch(role) {
        case 'owner': return 'bg-purple-50 text-purple-700 border-purple-200';
        case 'admin': return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:      return 'bg-slate-100 text-slate-600 border-slate-200';
    }
};

const getRoleLabel = (role: string) => {
    const map: Record<string, string> = {
        'owner': 'Pemilik',
        'admin': 'Administrator',
        'staff': 'Staf pelaksana',
    };
    return map[role] || role;
};

const handleImpersonate = (staff: any) => {
    const currentUser = localStorage.getItem('user');
    if (currentUser) {
        localStorage.setItem('original_user', currentUser);
        const role = JSON.parse(currentUser).role;
        localStorage.setItem('original_role', role || 'owner');
    }
    localStorage.setItem('impersonating', 'true');
    localStorage.setItem('user', JSON.stringify({ ...staff }));
    window.location.href = '/budidaya/dashboard';
};

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('id-ID', { 
        day: 'numeric', month: 'short', year: 'numeric' 
    });
};

const selectedCount = computed(() => form.value.permissions.length);

const getPermissionName = (permId: string) => {
    return permissionOptions.find(p => p.id === permId)?.name || permId;
};

</script>

<template>
  <div class="space-y-6 animate-in fade-in slide-in-from-bottom-2 duration-500">
    <!-- Header -->
    <div class="flex justify-end gap-4">
      <button 
        @click="openAddModal" 
        class="h-10 px-5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm flex items-center gap-2 transition-colors text-sm font-medium"
      >
        <Plus :size="18" />
        Tambah pengguna
      </button>
    </div>

    <!-- Staff Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
      
      <!-- Loading skeleton -->
      <div v-if="isLoading" class="p-6 space-y-3">
        <div v-for="i in 4" :key="i" class="h-16 bg-slate-50 rounded-xl animate-pulse"></div>
      </div>

      <!-- Empty state -->
      <div v-else-if="staffList.length === 0" class="py-20 flex flex-col items-center justify-center text-center">
        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-5">
          <UsersIcon :size="36" class="text-slate-200" />
        </div>
        <h3 class="text-base font-semibold text-slate-700">Belum ada pengguna lain</h3>
        <p class="text-slate-400 mt-1.5 text-sm max-w-xs">
          Tambahkan staf atau administrator untuk membantu mengelola operasional budidaya.
        </p>
        <button @click="openAddModal" class="mt-5 h-9 px-5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition-colors">
          Tambah pengguna pertama
        </button>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-100">
              <th class="px-5 py-3 text-sm font-medium text-slate-500">Pengguna</th>
              <th class="px-5 py-3 text-sm font-medium text-slate-500">Jabatan</th>
              <th class="px-5 py-3 text-sm font-medium text-slate-500 hidden md:table-cell">Izin akses</th>
              <th class="px-5 py-3 text-sm font-medium text-slate-500 hidden lg:table-cell">Bergabung</th>
              <th class="px-5 py-3 text-sm font-medium text-slate-500 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr 
              v-for="staff in staffList" 
              :key="staff.id" 
              class="hover:bg-slate-50/60 transition-colors group"
            >
              <!-- Pengguna -->
              <td class="px-5 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center font-semibold text-emerald-600 text-sm shrink-0 group-hover:bg-emerald-100 transition-colors">
                    {{ staff.name?.charAt(0)?.toUpperCase() }}
                  </div>
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 truncate">{{ staff.name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ staff.email }}</p>
                  </div>
                </div>
              </td>

              <!-- Jabatan -->
              <td class="px-5 py-4">
                <span :class="['px-2.5 py-1 rounded-md text-xs font-medium border', getRoleBadge(staff.role)]">
                  {{ getRoleLabel(staff.role) }}
                </span>
              </td>

              <!-- Izin Akses -->
              <td class="px-5 py-4 hidden md:table-cell">
                <div class="flex flex-wrap gap-1.5 max-w-[280px]">
                  <span v-if="staff.role === 'owner'" class="text-xs text-slate-400 italic">
                    Akses penuh sistem
                  </span>
                  <template v-else-if="staff.permissions?.length > 0">
                    <span 
                      v-for="perm in staff.permissions.slice(0, 3)" 
                      :key="perm" 
                      class="px-2 py-0.5 bg-slate-50 text-slate-600 rounded-md text-xs border border-slate-100 font-medium"
                    >
                      {{ getPermissionName(perm) }}
                    </span>
                    <span v-if="staff.permissions.length > 3" class="text-xs text-emerald-600 font-semibold self-center">
                      +{{ staff.permissions.length - 3 }} lainnya
                    </span>
                  </template>
                  <span v-else class="flex items-center gap-1 text-xs text-rose-500 font-medium">
                    <UserX :size="12" />
                    Tidak ada izin
                  </span>
                </div>
              </td>

              <!-- Bergabung -->
              <td class="px-5 py-4 text-sm text-slate-400 hidden lg:table-cell">
                {{ formatDate(staff.created_at) }}
              </td>

              <!-- Aksi -->
              <td class="px-5 py-4 text-right">
                <div class="flex justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                  <button 
                    v-if="staff.role !== 'owner'" 
                    @click="openEditModal(staff)" 
                    class="p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-all" 
                    title="Edit pengguna"
                  >
                    <Edit2 :size="16" />
                  </button>
                  <button 
                    v-if="staff.role !== 'owner'" 
                    @click="handleImpersonate(staff)" 
                    class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-all" 
                    title="Masuk sebagai pengguna ini"
                  >
                    <LogIn :size="16" />
                  </button>
                  <button 
                    v-if="staff.role !== 'owner'" 
                    @click="deleteStaff(staff.id, staff.name)" 
                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" 
                    title="Hapus pengguna"
                  >
                    <Trash2 :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Info Card -->
    <div class="p-4 bg-slate-50 border border-slate-100 rounded-xl flex items-start gap-3">
      <div class="w-8 h-8 bg-white border border-slate-200 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
        <ShieldAlert :size="16" class="text-emerald-500" />
      </div>
      <div>
        <p class="text-sm font-semibold text-slate-700">Tentang hak akses</p>
        <p class="text-xs text-slate-400 mt-0.5 leading-relaxed">
          Pemilik memiliki akses penuh ke semua fitur. Administrator dan staf hanya dapat mengakses fitur sesuai izin yang diberikan. 
          Fitur "Masuk sebagai" memungkinkan Anda melihat tampilan dari sudut pandang staf.
        </p>
      </div>
    </div>

    <!-- Modal Tambah / Edit Pengguna -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
      <div class="bg-white rounded-2xl w-full max-w-2xl overflow-hidden shadow-2xl border border-slate-100 animate-in fade-in zoom-in-95 duration-300 flex flex-col max-h-[90vh]">
        
        <!-- Modal Header -->
        <div class="px-7 py-5 border-b border-slate-100 flex items-center justify-between shrink-0">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
              <UserCheck :size="20" />
            </div>
            <div>
              <h3 class="text-base font-semibold text-slate-800">
                {{ isEditing ? 'Edit pengguna' : 'Tambah pengguna baru' }}
              </h3>
              <p class="text-xs text-slate-400 mt-0.5">
                {{ isEditing ? 'Perbarui peran dan hak akses staf.' : 'Berikan akses kepada tim operasional Anda.' }}
              </p>
            </div>
          </div>
          <button 
            @click="showModal = false" 
            class="w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all"
          >
            <X :size="18" />
          </button>
        </div>

        <!-- Modal Body -->
        <div class="p-7 overflow-y-auto flex-1 space-y-6">
          
          <!-- Data Dasar -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
              <label class="block text-sm font-medium text-slate-600 mb-1.5">
                Nama lengkap <span class="text-rose-400">*</span>
              </label>
              <input 
                v-model="form.name" 
                :disabled="isEditing" 
                type="text" 
                class="w-full h-10 px-4 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700 focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all disabled:opacity-60 disabled:cursor-not-allowed" 
                placeholder="Nama staf" 
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-600 mb-1.5">
                Email login <span class="text-rose-400">*</span>
              </label>
              <input 
                v-model="form.email" 
                :disabled="isEditing" 
                type="email" 
                class="w-full h-10 px-4 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700 focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all disabled:opacity-60 disabled:cursor-not-allowed" 
                placeholder="email@contoh.com" 
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-600 mb-1.5">
                Password <span v-if="!isEditing" class="text-rose-400">*</span>
                <span v-else class="text-slate-400 font-normal">(kosongkan jika tidak diubah)</span>
              </label>
              <div class="relative">
                <Key class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-300" :size="16" />
                <input 
                  v-model="form.password" 
                  type="password" 
                  class="w-full h-10 pl-10 pr-4 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700 focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all" 
                  :placeholder="isEditing ? 'Biarkan kosong jika tidak diubah' : 'Min. 8 karakter'" 
                />
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-600 mb-1.5">Peran</label>
              <select 
                v-model="form.role" 
                class="w-full h-10 px-4 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700 focus:bg-white focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 transition-all"
              >
                <option value="staff">Staf pelaksana</option>
                <option value="admin">Administrator</option>
              </select>
            </div>
          </div>

          <!-- Izin Akses -->
          <div>
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-2">
                <ShieldAlert :size="16" class="text-emerald-500" />
                <span class="text-sm font-semibold text-slate-700">Izin akses fitur</span>
              </div>
              <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-md text-xs font-semibold">
                {{ selectedCount }} fitur dipilih
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div 
                v-for="opt in permissionOptions" 
                :key="opt.id"
                @click="togglePermission(opt.id)"
                :class="[
                  'p-4 rounded-xl border-2 transition-all cursor-pointer flex items-center gap-3',
                  form.permissions.includes(opt.id) 
                    ? 'bg-emerald-50/60 border-emerald-400 shadow-sm' 
                    : 'bg-white border-slate-100 hover:border-slate-200'
                ]"
              >
                <div :class="[
                  'w-8 h-8 rounded-lg flex items-center justify-center transition-all shrink-0',
                  form.permissions.includes(opt.id) 
                    ? 'bg-emerald-500 text-white shadow-sm' 
                    : 'bg-slate-50 text-slate-300 border border-slate-100'
                ]">
                  <Check :size="15" stroke-width="2.5" />
                </div>
                <div class="min-w-0 flex-1">
                  <p :class="['text-sm font-semibold leading-none mb-1', form.permissions.includes(opt.id) ? 'text-emerald-800' : 'text-slate-700']">
                    {{ opt.icon }} {{ opt.name }}
                  </p>
                  <p class="text-xs text-slate-400 truncate">{{ opt.description }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-7 py-5 bg-slate-50 border-t border-slate-100 flex items-center justify-between shrink-0">
          <p class="text-xs text-slate-400">
            <span class="text-rose-400">*</span> Wajib diisi
          </p>
          <div class="flex items-center gap-3">
            <button 
              @click="showModal = false" 
              class="h-10 px-5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center"
            >
              Batal
            </button>
            <button 
              @click="saveStaff" 
              :disabled="isSaving"
              class="h-10 px-6 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-all shadow-sm flex items-center justify-center gap-2 disabled:opacity-70"
            >
              <Loader2 v-if="isSaving" :size="16" class="animate-spin" />
              <span>{{ isEditing ? 'Simpan perubahan' : 'Daftarkan pengguna' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Tidak ada style custom — semua menggunakan Tailwind inline untuk konsistensi */
</style>
