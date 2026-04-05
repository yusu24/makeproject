<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import api from '../../core/api/api';
import ReceiptPrint from '../../components/ReceiptPrint.vue';

import { 
  Search, 
  ShoppingCart, 
  Plus, 
  Minus, 
  CreditCard,
  Banknote,
  QrCode,
  Clock,
  X,
  Printer,
  CheckCircle,
  User,
  Box,
  ChevronRight
} from 'lucide-vue-next';

// State
const products = ref<any[]>([]);
const categories = ref<string[]>(['All']);
const isLoading = ref(false);
const cart = ref<any[]>([]);
const searchQuery = ref('');
const selectedCategory = ref('All');
const customers = ref<any[]>([]);
const selectedCustomerId = ref<any>(null);
const customerSearch = ref('');
const showCustomerDropdown = ref(false);
const displayAmountPaid = ref('');


// Payment Modal State
const showPaymentModal = ref(false);
const showReceipt = ref(false);
const amountPaid = ref<number | null>(null);
const lastTransaction = ref<any>(null);
const isProcessing = ref(false);
const selectedPaymentMethod = ref('Cash');
const activeMobileTab = ref<'products' | 'cart'>('products');
const receiptRef = ref<InstanceType<typeof ReceiptPrint> | null>(null);

// Tax State
const taxEnabled = ref(true);
const userData = computed(() => {
    const json = localStorage.getItem('user');
    return json ? JSON.parse(json) : { name: 'Kasir' };
});

const receiptData = computed(() => {
    if (!lastTransaction.value) return null;
    
    return {
        invoiceNumber: lastTransaction.value.invoice_number || '',
        date: lastTransaction.value.created_at || new Date().toISOString(),
        time: lastTransaction.value.created_at || new Date().toISOString(),
        cashier: userData.value.name || 'Kasir 1', 
        items: (lastTransaction.value.items || []).map((item: any) => ({

            name: item.product_name || item.name || 'Unknown',
            quantity: item.quantity || item.qty || 0,
            price: item.price || 0,
            total: (item.quantity || item.qty || 0) * (item.price || 0)
        })),
        subtotal: lastTransaction.value.subtotal || 0,
        discount: 0,
        tax: lastTransaction.value.tax || 0,
        total: lastTransaction.value.total || 0,
        paymentMethod: lastTransaction.value.payment_method || 'Cash',
        cashReceived: lastTransaction.value.amount_paid || 0,
        change: lastTransaction.value.change || 0
    };
});

const fetchData = async () => {
    isLoading.value = true;
    try {
        // Fetch products (get up to 100 for POS)
        const prodResponse: any = await api.get('/retail/products?per_page=100');
        
        // Correctly handle paginated response
        const prodItems = prodResponse.data?.data || [];
        
        products.value = prodItems.map((p: any) => {
            let finalPrice = parseFloat(p.price);
            let originalPrice = finalPrice;
            const discount = p.active_discount;
            
            if (discount) {
                if (discount.type === 'fixed') {
                    finalPrice = Math.max(0, originalPrice - parseFloat(discount.value));
                } else if (discount.type === 'percent') {
                     finalPrice = Math.max(0, originalPrice - (originalPrice * (parseFloat(discount.value) / 100)));
                }
            }
            
            return {
                ...p,
                original_price: originalPrice,
                price: finalPrice,
                discount_info: discount,
                color: getRandomColor(p.category_id || 'default')
            };
        });

        // Fetch categories
        // Fetch categories
        const catResponse: any = await api.get('/retail/categories');
        const catItems = catResponse.data || [];
        const catNames = catItems.map((c: any) => c.name);
        categories.value = ['All', ...catNames];

        // Fetch customers
        const custResponse: any = await api.get('/retail/customers?per_page=100');
        customers.value = (custResponse.data?.data || []).map((c: any) => ({
            ...c,
            searchLabel: `${c.name} (${c.phone || ''})`.toLowerCase()
        }));
    } catch (error) {

        console.error('Failed to fetch POS data:', error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchData);

const getRandomColor = (id: string | number) => {
    const colors = [
        'bg-orange-100 text-orange-600',
        'bg-blue-100 text-blue-600',
        'bg-yellow-100 text-yellow-600',
        'bg-amber-100 text-amber-600',
        'bg-stone-100 text-stone-600',
        'bg-sky-100 text-sky-600',
        'bg-emerald-100 text-emerald-600',
        'bg-indigo-100 text-indigo-600'
    ];
    const index = typeof id === 'number' ? id % colors.length : id.length % colors.length;
    return colors[index];
};

// Cart Logic
const addToCart = (product: any) => {
    const existing = cart.value.find(item => item.id === product.id);
    if (existing) {
        existing.qty++;
    } else {
        cart.value.push({ ...product, qty: 1 });
    }
};

const updateQty = (item: any, delta: number) => {
    item.qty += delta;
    if (item.qty <= 0) {
        removeFromCart(item);
    }
};

const removeFromCart = (item: any) => {
    cart.value = cart.value.filter(i => i.id !== item.id);
};

// Computed
const filteredProducts = computed(() => {
    return products.value.filter(p => {
        const matchesSearch = p.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                              p.sku.toLowerCase().includes(searchQuery.value.toLowerCase());
        const matchesCategory = selectedCategory.value === 'All' || 
                               (p.category && p.category.name === selectedCategory.value);
        return matchesSearch && matchesCategory;
    });
});

const filteredCustomers = computed(() => {
    if (!customerSearch.value) return customers.value;
    const query = customerSearch.value.toLowerCase();
    return customers.value.filter(c => c.searchLabel.includes(query));
});

const selectedCustomerName = computed(() => {
    const cust = customers.value.find(c => c.id === selectedCustomerId.value);
    return cust ? cust.name : 'Pelanggan Umum (Cash)';
});

const selectCustomer = (cust: any) => {

    selectedCustomerId.value = cust?.id || null;
    customerSearch.value = cust ? cust.name : '';
    showCustomerDropdown.value = false;
};


const subtotal = computed(() => {
    return cart.value.reduce((sum, item) => sum + (item.price * item.qty), 0);
});


const tax = computed(() => taxEnabled.value ? subtotal.value * 0.11 : 0);
const total = computed(() => subtotal.value + tax.value);

const change = computed(() => {
    if (!amountPaid.value || amountPaid.value < total.value) return 0;
    return amountPaid.value - total.value;
});

const openPaymentModal = () => {
    if (cart.value.length === 0) return;
    amountPaid.value = null;
    displayAmountPaid.value = '';
    selectedCustomerId.value = null;
    customerSearch.value = '';
    showCustomerDropdown.value = false;
    showPaymentModal.value = true;
};


const handleAmountInput = (e: any) => {
    const val = e.target.value.replace(/\D/g, '');
    amountPaid.value = val ? parseInt(val) : null;
    displayAmountPaid.value = amountPaid.value ? new Intl.NumberFormat('id-ID').format(amountPaid.value) : '';
};

const processSale = async () => {
    if (cart.value.length === 0 || isProcessing.value) return;
    
    // Validation for cash
    if (selectedPaymentMethod.value === 'Cash' && (!amountPaid.value || amountPaid.value < total.value)) {
        alert('Jumlah uang cash tidak mencukupi!');
        return;
    }

    // Validation for Tempo (Credit)
    if (selectedPaymentMethod.value === 'Tempo' && !selectedCustomerId.value) {
        alert('Pelanggan harus dipilih untuk transaksi Tempo!');
        return;
    }

    // Default amount_paid for non-cash methods if not manually entered
    let finalAmountPaid = amountPaid.value;
    if (selectedPaymentMethod.value !== 'Cash' && selectedPaymentMethod.value !== 'Tempo') {
        finalAmountPaid = total.value;
    } else if (selectedPaymentMethod.value === 'Tempo' && finalAmountPaid === null) {
        finalAmountPaid = 0; // Default to 0 for debt
    }

    isProcessing.value = true;
    try {
        const payload = {
            items: cart.value.map(item => ({
                product_id: item.id,
                product_name: item.name,
                qty: item.qty,
                price: item.price
            })),
            subtotal: subtotal.value,
            tax: tax.value,
            total: total.value,
            customer_id: selectedCustomerId.value,
            status: 'COMPLETED',
            payment_method: selectedPaymentMethod.value,
            amount_paid: finalAmountPaid,
            change: selectedPaymentMethod.value === 'Cash' ? change.value : 0
        };

        const response = await api.post('/retail/sales', payload);
        
        lastTransaction.value = response.data; // Use .data from axios response
        showPaymentModal.value = false;
        showReceipt.value = true;
        
        cart.value = [];
        await fetchData(); // Refresh products to update stock
    } catch (error: any) {
        console.error('Failed to process sale:', error);
        alert('Gagal memproses transaksi: ' + (error.response?.data?.message || error.message));
    } finally {
        isProcessing.value = false;
    }
};

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

const printReceipt = () => {
    if (receiptRef.value) {
        receiptRef.value.printReceipt();
    }
};

const closeReceipt = () => {
    showReceipt.value = false;
    lastTransaction.value = null;
};
</script>

<template>
  <div class="flex flex-col lg:flex-row h-full lg:h-[calc(100vh-2rem)] gap-4 lg:gap-6 overflow-hidden bg-slate-50 p-4 lg:p-6 pb-24 md:pb-6 -m-4 md:-m-8 relative">
    
    <!-- Left: Cart Column (Fixed Card) -->
    <div 
        :class="[
            'w-full lg:w-[400px] flex flex-col lg:h-full shrink-0 transition-all duration-300',
            activeMobileTab === 'cart' ? 'flex flex-1 h-full' : 'hidden lg:flex h-[500px]'
        ]"
    >
        <div class="glass-card flex flex-col h-full overflow-hidden">
            <!-- Cart Header -->

            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <ShoppingCart class="text-indigo-600" :size="24" />
                        <h2 class="text-xl font-bold text-slate-800">Keranjang</h2>
                    </div>
                    <p class="text-xs text-slate-400 font-medium">{{ cart.length }} Item</p>
                </div>
            </div>

            <!-- Cart Table Header -->
            <div class="grid grid-cols-12 gap-2 px-6 py-4 bg-slate-50/50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                <div class="col-span-6">PRODUK</div>
                <div class="col-span-2 text-center">QTY</div>
                <div class="col-span-4 text-right">TOTAL</div>
            </div>

            <!-- Cart Items (Scrollable) -->
            <div class="flex-1 overflow-y-auto custom-scrollbar p-0">
                 <div v-if="cart.length === 0" class="flex flex-col items-center justify-center h-full text-slate-400 p-10 text-center">
                    <div class="w-20 h-20 rounded-full bg-slate-50 flex items-center justify-center mb-4">
                        <ShoppingCart :size="10" class="opacity-10" />
                    </div>
                    <p class="font-bold text-slate-400">Keranjang Kosong</p>
                    <p class="text-[10px] mt-1">Pilih produk di sebelah kanan</p>
                </div>
                
                <div v-for="item in cart" :key="item.id" class="grid grid-cols-12 gap-2 px-6 py-4 border-b border-slate-50 items-center hover:bg-slate-50/30 transition-all">
                    <div class="col-span-6 min-w-0">
                        <p class="font-bold text-slate-700 truncate text-xs">{{ item.name }}</p>
                        <p class="text-[10px] text-slate-400">{{ formatCurrency(item.price) }}</p>
                    </div>
                    <div class="col-span-2 flex items-center justify-center gap-1">
                        <button @click="updateQty(item, -1)" class="w-6 h-6 flex items-center justify-center rounded-lg bg-slate-50 text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition-all active:scale-95">
                            <Minus :size="14" />
                        </button>
                        <input 
                            type="number" 
                            :value="item.qty" 
                            @input="(e: any) => { const val = parseInt(e.target.value) || 1; item.qty = Math.max(1, val); }"
                            class="w-12 h-6 text-xs font-bold text-slate-700 text-center border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 transition-all"
                            min="1"
                        />
                        <button @click="updateQty(item, 1)" class="w-6 h-6 flex items-center justify-center rounded-lg bg-slate-50 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-all active:scale-95">
                            <Plus :size="14" />
                        </button>
                    </div>
                    <div class="col-span-4 text-right flex flex-col items-end">
                        <p class="text-xs font-bold text-slate-800 mb-1">{{ formatCurrency(item.price * item.qty) }}</p>
                        <button @click="removeFromCart(item)" class="text-[10px] text-slate-300 hover:text-rose-500 font-medium transition-colors">Hapus</button>
                    </div>
                </div>
            </div>

            <!-- Checkout Section (Fixed at bottom) -->
            <div class="p-6 bg-white border-t border-slate-200">

                <div class="space-y-3 mb-6">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500 font-medium">Subtotal</span>
                        <span class="font-bold text-slate-800">{{ formatCurrency(subtotal) }}</span>
                    </div>
                    

                    <!-- PPN Toggle -->
                    <div class="flex justify-between text-sm items-center">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-500 font-medium">PPN (11%)</span>
                            <button 
                                @click="taxEnabled = !taxEnabled"
                                :class="[
                                    'relative w-10 h-5 rounded-full transition-colors',
                                    taxEnabled ? 'bg-indigo-600' : 'bg-slate-200'
                                ]"
                            >
                                <span 
                                    :class="[
                                        'absolute top-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform',
                                        taxEnabled ? 'left-5' : 'left-0.5'
                                    ]"
                                ></span>
                            </button>
                        </div>
                        <span class="font-bold text-slate-800">{{ formatCurrency(tax) }}</span>
                    </div>
                    
                    <div class="flex justify-between items-end pt-4 border-t border-slate-100">
                        <span class="text-sm font-bold text-slate-500">Total Bayar</span>
                        <span class="text-2xl font-black text-slate-900 leading-none">{{ formatCurrency(total) }}</span>
                    </div>
                </div>
                
                <div class="flex flex-col gap-3">
                     <button 
                        @click="openPaymentModal"
                        :disabled="cart.length === 0 || isProcessing"
                        class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold text-sm lg:text-base transition-all shadow-xl shadow-indigo-200 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-3"
                    >
                        <CreditCard v-if="!isProcessing" :size="20" />
                        <span class="hidden xs:inline">{{ isProcessing ? 'Memproses...' : 'Bayar Sekarang' }}</span>
                        <span class="xs:hidden">{{ isProcessing ? '...' : 'Bayar' }}</span>
                    </button>
                    <p class="text-[10px] text-center text-slate-400 font-medium tracking-wide uppercase">Tekan tombol di atas untuk masuk ke pembayaran</p>
                </div>
            </div>
        </div>
    </div>


    <!-- Right: Product Column (Scrollable Card Area) -->
    <div 
        :class="[
            'flex-1 flex flex-col h-full transition-all duration-300',
            activeMobileTab === 'products' ? 'flex' : 'hidden lg:flex'
        ]"
    >
        <div class="glass-card flex flex-col h-full overflow-hidden">
            <!-- Toolbar -->

            <div class="p-6 border-b border-slate-100 flex flex-col gap-5">
                <div class="flex gap-4">
                    <div class="relative flex-1">
                        <Search class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" :size="20" />
                        <input 
                          v-model="searchQuery"
                          type="text" 
                          placeholder="Cari produk / Scan barcode (F2)..." 
                          class="w-full bg-slate-50 border border-transparent rounded-2xl pl-12 pr-4 py-4 text-base focus:outline-none focus:bg-white focus:border-indigo-500 transition-all placeholder-slate-400"
                          autofocus
                      />
                  </div>
              </div>
                
                <!-- Category Pills -->
                <div class="flex gap-2 overflow-x-auto pb-1 custom-scrollbar scroll-smooth">
                    <button 
                        v-for="cat in categories" 
                        :key="cat"
                        @click="selectedCategory = cat"
                        :class="[
                            'px-6 py-3 rounded-xl whitespace-nowrap transition-all text-xs font-bold border-2',
                            selectedCategory === cat 
                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-lg shadow-indigo-500/30' 
                                : 'bg-white text-slate-400 border-slate-50 hover:border-indigo-100 hover:text-indigo-600'
                        ]"
                    >
                        {{ cat }}
                    </button>
                </div>
            </div>

            <!-- Product Grid -->
            <div class="flex-1 overflow-y-auto custom-scrollbar p-4 lg:p-6">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-4 lg:gap-6">
                    <div 
                        v-for="product in filteredProducts" 
                        :key="product.id"
                        @click="addToCart(product)"
                        class="relative bg-white border border-slate-100 rounded-3xl overflow-hidden cursor-pointer hover:shadow-2xl hover:border-indigo-400 transition-all duration-500 group aspect-square flex flex-col active:scale-[0.97]"
                    >
                        <!-- Image/Initials Layer -->
                        <div class="absolute inset-0 z-0">
                            <img 
                                v-if="product.image_url" 
                                :src="product.image_url" 
                                class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110"
                                @error="(e: any) => e.target.style.display = 'none'"
                            />
                            <div v-else :class="['w-full h-full flex items-center justify-center text-4xl font-black opacity-30', product.color]">
                                {{ product.name.charAt(0) }}
                            </div>
                            <!-- Overlay Gradient -->
                            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent"></div>
                        </div>
                        
                        <!-- Stock Badge -->
                        <div class="absolute top-4 right-4 w-7 h-7 bg-orange-500 text-white text-[11px] font-black rounded-full flex items-center justify-center shadow-lg z-10 transition-transform duration-300 group-hover:rotate-12 group-hover:scale-110">
                            {{ product.stock || 0 }}
                        </div>

                        <!-- Info Layer -->
                        <div class="relative z-10 mt-auto p-5 flex flex-col justify-end h-full text-white">
                            <div class="mb-1">
                                <p class="font-bold text-[11px] leading-tight line-clamp-2 tracking-tight transition-colors drop-shadow-sm group-hover:text-indigo-300 uppercase">{{ product.name }}</p>
                            </div>
                            <div v-if="product.original_price > product.price" class="flex flex-col">
                                <span class="text-[10px] line-through text-slate-300 opacity-80">{{ formatCurrency(product.original_price) }}</span>
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-black text-white drop-shadow-md tracking-tight">{{ formatCurrency(product.price) }}</p>
                                    <span class="text-[9px] bg-rose-500 text-white px-1.5 py-0.5 rounded-full font-bold">
                                        {{ product.discount_info.type === 'percent' ? `-${parseInt(product.discount_info.value)}%` : 'SALE' }}
                                    </span>
                                </div>
                            </div>
                            <p v-else class="text-sm font-black text-white drop-shadow-md tracking-tight">{{ formatCurrency(product.price) }}</p>
                        </div>
                        
                        <!-- Selection Glow -->
                        <div class="absolute inset-0 ring-2 ring-inset ring-indigo-500/0 group-hover:ring-indigo-500/100 transition-all rounded-3xl pointer-events-none"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation / Floating Checkout Bar -->
    <div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/80 backdrop-blur-xl border-t border-slate-100 p-4 z-50 flex items-center justify-between gap-4 shadow-[0_-8px_30px_rgb(0,0,0,0.04)]">
        <button 
            @click="activeMobileTab = 'products'"
            :class="[
                'flex-1 flex flex-col items-center justify-center gap-1 py-1 rounded-2xl transition-all',
                activeMobileTab === 'products' ? 'text-indigo-600 bg-indigo-50' : 'text-slate-400'
            ]"
        >
            <Box v-if="activeMobileTab === 'products'" :size="20" />
            <Search v-else :size="20" />
            <span class="text-[10px] font-bold uppercase tracking-wider">Produk</span>
        </button>

        <!-- Floating Total Button -->
        <button 
            @click="activeMobileTab = 'cart'"
            class="flex-[2] bg-slate-900 text-white rounded-2xl p-3 flex items-center justify-between px-5 shadow-xl shadow-slate-200 active:scale-95 transition-all"
        >
            <div class="flex items-center gap-3">
                <div class="relative">
                    <ShoppingCart :size="20" />
                    <span class="absolute -top-2 -right-2 bg-indigo-500 text-white text-[9px] font-bold w-4 h-4 rounded-full flex items-center justify-center">{{ cart.length }}</span>
                </div>
                <div class="text-left">
                    <p class="text-[8px] font-bold uppercase tracking-widest opacity-60 leading-none mb-1 text-white">Total</p>
                    <p class="text-xs font-black leading-none text-white">{{ formatCurrency(total) }}</p>
                </div>
            </div>
            <div class="bg-white/20 p-1.5 rounded-lg">
                <ChevronRight :size="16" />
            </div>
        </button>

        <button 
            @click="openPaymentModal"
            :disabled="cart.length === 0"
            class="hidden sm:flex flex-1 flex-col items-center justify-center gap-1 py-1 text-emerald-600 rounded-2xl bg-emerald-50 active:scale-95 transition-all disabled:opacity-50"
        >
            <CreditCard :size="20" />
            <span class="text-[10px] font-bold uppercase tracking-wider">Bayar</span>
        </button>
    </div>
  </div>

  <!-- Teleport Modals to Body for isolation -->
  <Teleport to="body">
    <!-- Payment Modal -->
    <div v-if="showPaymentModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showPaymentModal = false"></div>
        
        <!-- Modal Content -->
        <div class="relative bg-white w-full h-full sm:h-auto sm:max-w-lg sm:rounded-[2.5rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300 flex flex-col">
            <div class="p-6 sm:p-8 flex flex-col h-full overflow-y-auto custom-scrollbar">
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-2xl font-black text-slate-800">Pembayaran</h3>
                        <p class="text-sm text-slate-400 font-medium">Pilih metode dan selesaikan transaksi</p>
                    </div>
                    <button @click="showPaymentModal = false" class="p-3 bg-slate-50 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                        <X :size="20" />
                    </button>
                </div>

                <!-- Total Summary -->
                <div class="bg-indigo-600 rounded-2xl p-5 text-white mb-6 shadow-lg shadow-indigo-200">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] opacity-80 mb-1">Total Tagihan</p>
                    <h4 class="text-2xl font-black">{{ formatCurrency(total) }}</h4>
                </div>

                <div class="mb-6 relative">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mb-2 block">Pelanggan: {{ selectedCustomerName }}</label>
                    <div class="relative">

                        <User class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" :size="18" />
                        <input 
                            v-model="customerSearch"
                            type="text"
                            @focus="showCustomerDropdown = true"
                            placeholder="Cari pelanggan..."
                            class="w-full bg-slate-50 border border-slate-100 rounded-xl pl-12 pr-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:border-indigo-500 transition-all"
                        />
                        <div v-if="showCustomerDropdown" class="absolute z-[110] left-0 right-0 mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl max-h-48 overflow-y-auto custom-scrollbar animate-in fade-in slide-in-from-top-2">
                             <div 
                                @click="selectCustomer(null)"
                                class="p-3 hover:bg-slate-50 cursor-pointer text-sm font-bold border-b border-slate-50 flex items-center justify-between"
                             >
                                <span>Pelanggan Umum (Cash)</span>
                                <CheckCircle v-if="selectedCustomerId === null" :size="14" class="text-indigo-600" />
                             </div>
                             <div 
                                v-for="c in filteredCustomers" :key="c.id"
                                @click="selectCustomer(c)"
                                class="p-3 hover:bg-slate-50 cursor-pointer text-sm font-medium border-b border-slate-50 flex items-center justify-between"
                             >
                                 <div>
                                     <p class="font-bold text-slate-700">{{ c.name }}</p>
                                     <p class="text-[10px] text-slate-400">{{ c.phone || '-' }}</p>
                                 </div>
                                 <CheckCircle v-if="selectedCustomerId === c.id" :size="14" class="text-indigo-600" />
                             </div>
                             <div v-if="filteredCustomers.length === 0" class="p-4 text-center text-xs text-slate-400">
                                 Tidak ditemukan.
                             </div>
                        </div>
                    </div>
                </div>


                <!-- Payment Methods -->
                <div class="mb-6">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mb-4 block">Pilih Metode</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <button 
                            v-for="method in ['Cash', 'Qris', 'Transfer', 'Tempo']" 
                            :key="method"
                            @click="selectedPaymentMethod = method"
                            :class="[
                                'flex flex-col items-center justify-center py-5 rounded-3xl border-2 transition-all gap-2',
                                selectedPaymentMethod === method 
                                    ? 'bg-indigo-50 border-indigo-600 text-indigo-700 shadow-sm' 
                                    : 'bg-white border-slate-100 text-slate-400 hover:border-slate-200'
                            ]"
                        >
                            <Banknote v-if="method === 'Cash'" :size="20" />
                            <QrCode v-else-if="method === 'Qris'" :size="20" />
                            <CreditCard v-else-if="method === 'Transfer'" :size="20" />
                            <Clock v-else :size="20" />
                            <span class="text-[10px] font-bold uppercase tracking-widest text-slate-700">{{ method === 'Tempo' ? 'Tempo / Piutang' : method }}</span>
                        </button>
                    </div>
                </div>

                <!-- Cash Input (Conditional) -->
                <div v-if="selectedPaymentMethod === 'Cash'" class="space-y-4 animate-in slide-in-from-top-4 duration-300">
                    <div>
                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mb-2 block">Jumlah Uang Cash (IDR)</label>
                        <div class="relative">
                            <Banknote class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-300" :size="20" />
                            <input 
                                :value="displayAmountPaid"
                                @input="handleAmountInput"
                                type="text" 
                                placeholder="Masukkan jumlah uang..." 
                                class="w-full bg-slate-50 border-2 border-transparent rounded-2xl pl-12 pr-6 py-4 text-xl font-bold text-slate-800 placeholder:text-slate-300 focus:outline-none focus:bg-white focus:border-indigo-500 transition-all"
                                autofocus
                            />
                        </div>
                    </div>

                    <!-- Change (Kembalian) display -->
                    <div v-if="amountPaid && amountPaid >= total" class="bg-emerald-50 rounded-2xl p-5 border border-emerald-100 flex items-center justify-between animate-in zoom-in duration-300">
                        <p class="text-sm font-bold text-emerald-800 uppercase tracking-wider">Kembalian</p>
                        <p class="text-2xl font-black text-emerald-600">{{ formatCurrency(change) }}</p>
                    </div>
                    <div v-else-if="amountPaid && amountPaid < total" class="text-center">
                        <p class="text-xs font-bold text-rose-500 uppercase tracking-widest">Uang Kurang {{ formatCurrency(total - amountPaid) }}</p>
                    </div>
                </div>

                <!-- Footer Action -->
                <div class="mt-8">
                    <button 
                        @click="processSale"
                        :disabled="isProcessing"
                        class="w-full py-4 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl font-bold text-base transition-all shadow-2xl disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-4"
                    >
                        <CreditCard v-if="!isProcessing" :size="20" />
                        {{ isProcessing ? 'Memproses...' : selectedPaymentMethod === 'Tempo' ? 'Simpan sebagai Piutang' : 'Konfirmasi & Bayar' }}
                    </button>
                    <p class="text-center text-[10px] text-slate-400 mt-4 uppercase font-medium tracking-[0.1em]">Klik untuk memproses pembayaran permanen</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt / Success Modal -->
    <div v-if="showReceipt" class="fixed inset-0 z-[110] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/80 backdrop-blur-md"></div>
        
        <div class="relative bg-white w-full max-w-2xl rounded-[2rem] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-500">
            <div class="p-8 flex flex-col">
                <!-- Success Header -->
                <div class="flex items-center justify-center mb-6">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center animate-bounce">
                        <CheckCircle :size="32" />
                    </div>
                </div>
                
                <h4 class="text-2xl font-black text-slate-800 mb-2 text-center">Transaksi Berhasil!</h4>
                <p class="text-sm text-slate-400 mb-6 text-center">Struk siap dicetak</p>
                
                <!-- Thermal Receipt Preview -->
                <div class="bg-slate-50 rounded-2xl p-6 mb-6 max-h-[60vh] overflow-y-auto">
                    <ReceiptPrint 
                        v-if="receiptData"
                        ref="receiptRef"
                        :data="receiptData"
                        width="80mm"
                        store-name="TOKO RETAIL"
                        store-address="Jl. Contoh No. 123, Jakarta"
                        store-phone="021-12345678"
                        footer-message="Terima Kasih Atas Kunjungan Anda"
                    />
                </div>

                <!-- Action Buttons -->
                <div class="grid grid-cols-2 gap-4">
                    <button @click="printReceipt" class="flex items-center justify-center gap-2 py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-all shadow-lg">
                        <Printer :size="18" />
                        CETAK STRUK
                    </button>
                    <button @click="closeReceipt" class="py-4 bg-slate-900 text-white rounded-xl text-sm font-bold hover:bg-black transition-all shadow-lg">
                        SELESAI
                    </button>
                </div>
            </div>
        </div>
    </div>
  </Teleport>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
  height: 4px;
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
