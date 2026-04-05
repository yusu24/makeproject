<script setup lang="ts">
import { ref } from 'vue';
import { 
  Settings, 
  Store, 
  Printer, 
  CreditCard, 
   Save,
  Image as ImageIcon,
  Wallet
} from 'lucide-vue-next';

const activeTab = ref('general');

const generalForm = ref({
    storeName: 'Toko Serba Ada',
    phone: '0812-3456-7890',
    address: 'Jl. Raya Darmo No. 12, Surabaya',
    email: 'contact@tokoserbaada.com',
    currency: 'IDR',
    timezone: 'Asia/Jakarta'
});

const printerForm = ref({
    printerName: 'Epson TM-T82',
    paperSize: '80mm',
    autoCut: true,
    printLogo: true,
    headerText: 'Terima Kasih atas Kunjungan Anda',
    footerText: 'Barang yang sudah dibeli tidak dapat ditukar'
});

const taxForm = ref({
    enableTax: true,
    taxName: 'PPN',
    taxRate: 11,
    includeTaxInPrice: false
});

const financeForm = ref({
    initialCash: 5000000,
    initialBank: 25000000,
    bankName: 'BCA',
    accountNumber: '1234567890'
});

const saveSettings = () => {
    // Mock save
    alert('Pengaturan berhasil disimpan!');
};
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
          <Settings class="text-indigo-600" />
          Pengaturan Toko
        </h2>
        <p class="text-slate-500 mt-1">Konfigurasi profil toko, printer struk, dan pajak.</p>
      </div>
      <button @click="saveSettings" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-500/20 flex items-center gap-2 transition-all active:scale-95">
        <Save :size="18" />
        Simpan Perubahan
      </button>
    </div>

    <div class="flex flex-col md:flex-row gap-6">
        <!-- Sidebar Tabs -->
        <div class="w-full md:w-64 shrink-0 space-y-2">
            <button 
                @click="activeTab = 'general'"
                :class="['w-full text-left px-4 py-3 rounded-xl flex items-center gap-3 font-medium transition-colors', activeTab === 'general' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50']"
            >
                <Store :size="18" />
                Informasi Toko
            </button>
             <button 
                @click="activeTab = 'printer'"
                :class="['w-full text-left px-4 py-3 rounded-xl flex items-center gap-3 font-medium transition-colors', activeTab === 'printer' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50']"
            >
                <Printer :size="18" />
                Printer & Struk
            </button>
             <button 
                @click="activeTab = 'tax'"
                :class="['w-full text-left px-4 py-3 rounded-xl flex items-center gap-3 font-medium transition-colors', activeTab === 'tax' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50']"
            >
                <CreditCard :size="18" />
                Pajak & Pembayaran
            </button>
             <button 
                @click="activeTab = 'finance'"
                :class="['w-full text-left px-4 py-3 rounded-xl flex items-center gap-3 font-medium transition-colors', activeTab === 'finance' ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600 hover:bg-slate-50']"
            >
                <Wallet :size="18" />
                Saldo & Keuangan
            </button>
        </div>

        <!-- Content Area -->
        <div class="flex-1 glass-card p-6">
            
            <!-- General Settings -->
            <div v-if="activeTab === 'general'" class="space-y-6 animate-in fade-in duration-300">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-4">Informasi Toko</h3>
                
                <div class="flex items-center gap-6">
                    <div class="w-24 h-24 bg-slate-100 rounded-2xl flex items-center justify-center border-2 border-dashed border-slate-300 text-slate-400 cursor-pointer hover:border-indigo-400 hover:text-indigo-500 transition-colors">
                        <div class="text-center">
                            <ImageIcon :size="24" class="mx-auto mb-1" />
                            <span class="text-xs font-medium">Upload Logo</span>
                        </div>
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Toko</label>
                        <input v-model="generalForm.storeName" type="text" class="input-field w-full" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                        <input v-model="generalForm.phone" type="text" class="input-field w-full" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input v-model="generalForm.email" type="email" class="input-field w-full" />
                    </div>
                </div>

                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea v-model="generalForm.address" rows="3" class="input-field w-full"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Mata Uang</label>
                        <select v-model="generalForm.currency" class="input-field w-full">
                            <option value="IDR">IDR - Rupiah</option>
                            <option value="USD">USD - US Dollar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Zona Waktu</label>
                        <select v-model="generalForm.timezone" class="input-field w-full">
                            <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                            <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                            <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Printer Settings -->
            <div v-if="activeTab === 'printer'" class="space-y-6 animate-in fade-in duration-300">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-4">Pengaturan Printer & Struk</h3>
                
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Printer (Bluetooth/USB)</label>
                    <input v-model="printerForm.printerName" type="text" class="input-field w-full" placeholder="Contoh: Epson TM-T82" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Ukuran Kertas</label>
                         <select v-model="printerForm.paperSize" class="input-field w-full">
                            <option value="58mm">58mm (Kecil)</option>
                            <option value="80mm">80mm (Standar)</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-4 pt-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="printerForm.autoCut" type="checkbox" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                            <span class="text-sm text-slate-700">Auto Cut</span>
                        </label>
                         <label class="flex items-center gap-2 cursor-pointer">
                            <input v-model="printerForm.printLogo" type="checkbox" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                            <span class="text-sm text-slate-700">Cetak Logo</span>
                        </label>
                    </div>
                </div>

                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Header Struk</label>
                    <textarea v-model="printerForm.headerText" rows="2" class="input-field w-full" placeholder="Teks di bagian atas struk"></textarea>
                </div>
                 <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Footer Struk</label>
                    <textarea v-model="printerForm.footerText" rows="2" class="input-field w-full" placeholder="Teks di bagian bawah struk"></textarea>
                </div>
            </div>

             <!-- Tax Settings -->
             <div v-if="activeTab === 'tax'" class="space-y-6 animate-in fade-in duration-300">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-4">Pajak & Biaya Tambahan</h3>
                
                <div class="bg-indigo-50 p-4 rounded-xl flex items-start gap-3">
                     <input v-model="taxForm.enableTax" type="checkbox" class="mt-1 w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                     <div>
                         <label class="font-bold text-slate-800 block">Aktifkan Pajak (PPN)</label>
                         <p class="text-sm text-slate-600">Jika diaktifkan, pajak akan dihitung otomatis saat checkout.</p>
                     </div>
                </div>

                <div v-if="taxForm.enableTax" class="space-y-4 pl-7">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pajak</label>
                            <input v-model="taxForm.taxName" type="text" class="input-field w-full" placeholder="Contoh: PPN" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Persentase (%)</label>
                            <input v-model="taxForm.taxRate" type="number" class="input-field w-full" placeholder="11" />
                        </div>
                    </div>
                     <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="taxForm.includeTaxInPrice" type="checkbox" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                        <span class="text-sm text-slate-700">Harga produk sudah termasuk pajak</span>
                    </label>
                </div>
             </div>
             
             <!-- Finance Settings -->
             <div v-if="activeTab === 'finance'" class="space-y-6 animate-in fade-in duration-300">
                <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-4">Saldo Awal & Rekening</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-5 bg-emerald-50 rounded-2xl border border-emerald-100">
                        <label class="block text-xs font-bold text-emerald-800 uppercase tracking-widest mb-2">Saldo Awal Kas (Tunai)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-emerald-600 font-bold">Rp</span>
                            <input v-model.number="financeForm.initialCash" type="number" class="w-full bg-white border-none rounded-xl pl-10 py-3 text-lg font-black text-emerald-700 focus:ring-2 focus:ring-emerald-500" />
                        </div>
                        <p class="text-[10px] text-emerald-600 mt-2 italic font-medium">Uang fisik yang ada di laci kasir saat ini.</p>
                    </div>
                    <div class="p-5 bg-indigo-50 rounded-2xl border border-indigo-100">
                        <label class="block text-xs font-bold text-indigo-800 uppercase tracking-widest mb-2">Saldo Awal Bank</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-indigo-600 font-bold">Rp</span>
                            <input v-model.number="financeForm.initialBank" type="number" class="w-full bg-white border-none rounded-xl pl-10 py-3 text-lg font-black text-indigo-700 focus:ring-2 focus:ring-indigo-500" />
                        </div>
                        <p class="text-[10px] text-indigo-600 mt-2 italic font-medium">Saldo di rekening bank operasional toko.</p>
                    </div>
                </div>

                <div class="space-y-4 pt-4">
                    <h4 class="text-sm font-bold text-slate-700">Informasi Rekening Utama</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Bank</label>
                            <input v-model="financeForm.bankName" type="text" class="input-field w-full" placeholder="Contoh: BCA" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Rekening</label>
                            <input v-model="financeForm.accountNumber" type="text" class="input-field w-full" placeholder="000-000-000" />
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
  </div>
</template>
