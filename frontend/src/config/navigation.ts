import {
    LayoutDashboard,
    Users,
    Package,
    ClipboardList,
    BarChart3,
    Settings,
    Tags,
    Warehouse,
    Truck,
    Receipt,
    Monitor,
    FileBarChart,
    Activity,
    Database,
    RefreshCw,
    DollarSign,
    CalendarDays,
    Wrench,
    UserCheck,
    Wallet,
    Star,
    Factory,
    Boxes,
    ShoppingCart,
    FlaskConical,
    TrendingUp
} from 'lucide-vue-next';

export const coreMenu = [
    { name: 'Dashboard', icon: LayoutDashboard, path: '/' },
    { name: 'Owner Management', icon: Users, path: '/owners' },
    { name: 'Subscription Plans', icon: Package, path: '/plans' },
    { name: 'Activity Logs', icon: ClipboardList, path: '/logs' },
    { name: 'Category Analytics', icon: BarChart3, path: '/analytics' },
    { name: 'Global Settings', icon: Settings, path: '/settings' },
];

export const retailMenu = [
    { name: 'Dashboard', icon: LayoutDashboard, path: '/retail/dashboard', permission: 'dashboard' },
    { name: 'Produk', icon: Package, path: '/retail/products', permission: 'products' },
    { name: 'Kategori Produk', icon: Tags, path: '/retail/categories', permission: 'products' },
    { name: 'Diskon & Promosi', icon: Tags, path: '/retail/discounts', permission: 'products' },
    { name: 'Stok & Gudang', icon: Warehouse, path: '/retail/inventory', permission: 'inventory' },
    { name: 'Supplier', icon: Truck, path: '/retail/suppliers', permission: 'suppliers' },
    { name: 'Pembelian (PO)', icon: Receipt, path: '/retail/purchases', permission: 'purchases' },
    { name: 'Penerimaan Pesanan', icon: Warehouse, path: '/retail/receiving', permission: 'purchases' },
    { name: 'Penjualan (POS)', icon: Monitor, path: '/retail/pos', permission: 'pos' },
    { name: 'Pelanggan', icon: Users, path: '/retail/customers', permission: 'customers' },
    { name: 'Staf & Akses', icon: Users, path: '/retail/staff', permission: 'users' },
    { name: 'Laporan & Keuangan', icon: FileBarChart, path: '/retail/reports', permission: 'reports' },
    { name: 'Log Aktivitas', icon: Activity, path: '/retail/activity', permission: 'audit' },
    { name: 'Pengaturan', icon: Settings, path: '/retail/settings', permission: 'settings' },
];

export const budidayaMenu = [
    { name: 'Dashboard', icon: LayoutDashboard, path: '/budidaya/dashboard' },
    { name: 'Master Data', icon: Database, path: '/budidaya/master-data', allowedRoles: ['owner', 'manager'] },
    { name: 'Siklus Budidaya', icon: RefreshCw, path: '/budidaya/cycles' },
    { name: 'Monitoring Harian', icon: Activity, path: '/budidaya/monitoring' },
    { name: 'Keuangan & Panen', icon: DollarSign, path: '/budidaya/financials', allowedRoles: ['owner', 'manager'] },
    { name: 'Analisis & Laporan', icon: BarChart3, path: '/budidaya/analytics', allowedRoles: ['owner', 'manager'] },
    { name: 'Manajemen User', icon: Users, path: '/budidaya/users', allowedRoles: ['owner'] }
];

export const jasaMenu = [
    { name: 'Dashboard', icon: LayoutDashboard, path: '/jasa/dashboard' },
    { name: 'Master data', icon: Database, path: '/jasa/master-data', allowedRoles: ['owner', 'manager'] },
    { name: 'Booking & jadwal', icon: CalendarDays, path: '/jasa/bookings' },
    { name: 'Transaksi & invoice', icon: Receipt, path: '/jasa/transactions' },
    { name: 'Work order', icon: Wrench, path: '/jasa/work-orders' },
    { name: 'Pelanggan', icon: Users, path: '/jasa/customers' },
    { name: 'Pegawai', icon: UserCheck, path: '/jasa/employees', allowedRoles: ['owner', 'manager'] },
    { name: 'Keuangan', icon: Wallet, path: '/jasa/financials', allowedRoles: ['owner', 'manager'] },
    { name: 'Komisi & payroll', icon: Star, path: '/jasa/commissions', allowedRoles: ['owner', 'manager'] },
    { name: 'Laporan', icon: BarChart3, path: '/jasa/reports', allowedRoles: ['owner', 'manager'] },
    { name: 'Pengaturan', icon: Settings, path: '/jasa/settings', allowedRoles: ['owner'] },
];

export const manufakturMenu = [
    { name: 'Dashboard', icon: LayoutDashboard, path: '/manufaktur/dashboard' },
    { name: 'Master data', icon: Database, path: '/manufaktur/master-data', allowedRoles: ['owner', 'manager'] },
    { name: 'Work order', icon: Factory, path: '/manufaktur/work-orders' },
    { name: 'Produksi', icon: FlaskConical, path: '/manufaktur/production' },
    { name: 'Pembelian (PO)', icon: Truck, path: '/manufaktur/purchases', allowedRoles: ['owner', 'manager', 'gudang'] },
    { name: 'Penjualan (SO)', icon: ShoppingCart, path: '/manufaktur/sales' },
    { name: 'Inventori', icon: Boxes, path: '/manufaktur/inventory' },
    { name: 'Laporan', icon: TrendingUp, path: '/manufaktur/reports', allowedRoles: ['owner', 'manager'] },
    { name: 'Pengaturan', icon: Settings, path: '/manufaktur/settings', allowedRoles: ['owner'] },
];
