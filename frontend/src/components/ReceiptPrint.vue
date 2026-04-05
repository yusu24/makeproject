<script setup lang="ts">
import { computed } from 'vue';

interface ReceiptItem {
  name: string;
  quantity: number;
  price: number;
  total: number;
}

interface ReceiptData {
  invoiceNumber: string;
  date: string;
  time: string;
  cashier: string;
  items: ReceiptItem[];
  subtotal: number;
  discount: number;
  tax: number;
  total: number;
  paymentMethod: string;
  cashReceived?: number;
  change?: number;
}

const props = defineProps<{
  data: ReceiptData;
  width?: '58mm' | '80mm';
  storeName?: string;
  storeAddress?: string;
  storePhone?: string;
  footerMessage?: string;
}>();

const widthClass = computed(() => {
  return props.width === '58mm' ? 'width-58mm' : 'width-80mm';
});

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat('id-ID', { 
    style: 'currency', 
    currency: 'IDR', 
    minimumFractionDigits: 0 
  }).format(value);
};

const formatDate = (dateStr: string) => {
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  });
};

const formatTime = (timeStr: string) => {
  return new Date(timeStr).toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit'
  });
};

const printReceipt = () => {
  window.print();
};

defineExpose({
  printReceipt
});
</script>

<template>
  <div id="thermal-receipt" :class="widthClass">
    <!-- Header -->
    <div class="receipt-header">
      <div class="store-name">{{ storeName || 'TOKO RETAIL' }}</div>
      <div class="store-info">
        <div>{{ storeAddress || 'Alamat Toko' }}</div>
        <div>Telp: {{ storePhone || '021-XXXXXXX' }}</div>
      </div>
    </div>

    <!-- Meta Information -->
    <div class="receipt-meta">
      <div class="meta-row">
        <span>No. Invoice:</span>
        <span class="text-bold">{{ data.invoiceNumber }}</span>
      </div>
      <div class="meta-row">
        <span>Tanggal:</span>
        <span>{{ formatDate(data.date) }}</span>
      </div>
      <div class="meta-row">
        <span>Waktu:</span>
        <span>{{ formatTime(data.time) }}</span>
      </div>
      <div class="meta-row">
        <span>Kasir:</span>
        <span>{{ data.cashier }}</span>
      </div>
    </div>

    <!-- Items -->
    <div class="receipt-items">
      <div class="item-header">
        <span>Item</span>
        <span>Total</span>
      </div>
      
      <div v-for="(item, index) in data.items" :key="index" class="item-row">
        <div class="item-name">{{ item.name }}</div>
        <div class="item-details">
          <span class="item-qty-price">
            {{ item.quantity }} x {{ formatCurrency(item.price) }}
          </span>
          <span class="item-total">{{ formatCurrency(item.total) }}</span>
        </div>
      </div>
    </div>

    <!-- Totals -->
    <div class="receipt-totals">
      <div class="total-row">
        <span>Subtotal:</span>
        <span>{{ formatCurrency(data.subtotal) }}</span>
      </div>
      
      <div v-if="data.discount > 0" class="total-row">
        <span>Diskon:</span>
        <span>-{{ formatCurrency(data.discount) }}</span>
      </div>
      
      <div v-if="data.tax > 0" class="total-row">
        <span>Pajak:</span>
        <span>{{ formatCurrency(data.tax) }}</span>
      </div>
      
      <div class="total-row grand-total">
        <span>TOTAL:</span>
        <span>{{ formatCurrency(data.total) }}</span>
      </div>
    </div>

    <!-- Payment -->
    <div class="receipt-payment">
      <div class="payment-row">
        <span>Metode Bayar:</span>
        <span class="payment-method">{{ data.paymentMethod }}</span>
      </div>
      
      <div v-if="data.cashReceived" class="payment-row">
        <span>Tunai:</span>
        <span>{{ formatCurrency(data.cashReceived) }}</span>
      </div>
      
      <div v-if="data.change" class="payment-row">
        <span>Kembali:</span>
        <span class="text-bold">{{ formatCurrency(data.change) }}</span>
      </div>
    </div>

    <!-- Footer -->
    <div class="receipt-footer">
      <div class="thank-you">{{ footerMessage || 'TERIMA KASIH' }}</div>
      <div class="footer-info">Barang yang sudah dibeli tidak dapat dikembalikan</div>
    </div>

    <!-- Barcode (Optional) -->
    <!-- <div class="receipt-barcode">{{ data.invoiceNumber }}</div> -->
  </div>
</template>

<style>
/* Thermal Receipt Print Styles - Embedded */

/* Print-specific styles */
/* Print-specific styles */
@media print {
  @page {
    size: 80mm auto;
    margin: 0;
  }

  body {
    margin: 0;
    padding: 0;
    width: 80mm;
  }

  /* Hide everything by default */
  body * {
    visibility: hidden;
  }

  /* Only show the receipt and its children */
  #thermal-receipt,
  #thermal-receipt * {
    visibility: visible;
  }

  /* Position receipt at top-left of page */
  #thermal-receipt {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    padding: 0;
    margin: 0;
    background: white;
    /* Ensure it sits on top of everything else */
    z-index: 9999;
  }

  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}

/* Receipt Container */
#thermal-receipt {
  font-family: 'Courier New', Courier, monospace;
  font-size: 12px;
  line-height: 1.4;
  color: #000;
  background: #fff;
  padding: 8px;
}

#thermal-receipt.width-58mm {
  max-width: 220px;
  margin: 0 auto;
}

#thermal-receipt.width-80mm {
  max-width: 302px;
  margin: 0 auto;
}

/* Receipt Sections */
.receipt-header {
  text-align: center;
  margin-bottom: 12px;
  border-bottom: 1px dashed #000;
  padding-bottom: 8px;
}

.receipt-header .store-name {
  font-size: 16px;
  font-weight: bold;
  text-transform: uppercase;
  margin-bottom: 4px;
}

.receipt-header .store-info {
  font-size: 10px;
  line-height: 1.3;
}

.receipt-meta {
  font-size: 10px;
  margin-bottom: 8px;
  border-bottom: 1px dashed #000;
  padding-bottom: 8px;
}

.receipt-meta .meta-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 2px;
}

/* Items */
.receipt-items {
  margin-bottom: 8px;
  border-bottom: 1px dashed #000;
  padding-bottom: 8px;
}

.receipt-items .item-header {
  display: flex;
  justify-content: space-between;
  font-weight: bold;
  font-size: 10px;
  margin-bottom: 4px;
  border-bottom: 1px solid #000;
  padding-bottom: 2px;
}

.receipt-items .item-row {
  margin-bottom: 4px;
}

.receipt-items .item-name {
  font-size: 11px;
  font-weight: bold;
  margin-bottom: 2px;
}

.receipt-items .item-details {
  display: flex;
  justify-content: space-between;
  font-size: 10px;
}

.receipt-items .item-qty-price {
  text-align: left;
}

.receipt-items .item-total {
  text-align: right;
  font-weight: bold;
}

/* Totals */
.receipt-totals {
  margin-bottom: 8px;
  font-size: 11px;
}

.receipt-totals .total-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 3px;
}

.receipt-totals .total-row.grand-total {
  font-size: 14px;
  font-weight: bold;
  border-top: 2px solid #000;
  border-bottom: 2px solid #000;
  padding: 4px 0;
  margin-top: 6px;
}

/* Payment */
.receipt-payment {
  margin-bottom: 8px;
  font-size: 11px;
  border-bottom: 1px dashed #000;
  padding-bottom: 8px;
}

.receipt-payment .payment-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 3px;
}

.receipt-payment .payment-method {
  font-weight: bold;
  text-transform: uppercase;
}

/* Footer */
.receipt-footer {
  text-align: center;
  font-size: 11px;
  margin-top: 12px;
}

.receipt-footer .thank-you {
  font-weight: bold;
  margin-bottom: 4px;
}

.receipt-footer .footer-info {
  font-size: 9px;
  line-height: 1.3;
}

/* Utility */
.text-bold {
  font-weight: bold;
}

/* Screen preview styles */
@media screen {
  #thermal-receipt {
    border: 1px solid #ddd;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin: 20px auto;
  }
}
</style>
