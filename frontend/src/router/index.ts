import { createRouter, createWebHistory } from 'vue-router';
import DashboardLayout from '../layouts/DashboardLayout.vue';
import Dashboard from '../pages/Dashboard.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/login',
            name: 'Login',
            component: () => import('../pages/Login.vue')
        },
        {
            path: '/register',
            name: 'Register',
            component: () => import('../pages/Register.vue')
        },
        {
            path: '/register',
            name: 'Register',
            component: () => import('../pages/Register.vue')
        },
        {
            path: '/retail',
            component: () => import('../layouts/RetailLayout.vue'),
            meta: { module: 'retail', auth: true },
            children: [
                {
                    path: 'dashboard',
                    name: 'RetailDashboard',
                    component: () => import('../pages/retail/Dashboard.vue')
                },
                {
                    path: 'categories',
                    name: 'RetailCategories',
                    component: () => import('../pages/retail/Categories.vue')
                },
                {
                    path: 'products/create',
                    name: 'RetailProductCreate',
                    component: () => import('../pages/retail/ProductForm.vue')
                },
                {
                    path: 'products/:id/edit',
                    name: 'RetailProductEdit',
                    component: () => import('../pages/retail/ProductForm.vue') // Reusing the form
                },
                {
                    path: 'products',
                    name: 'RetailProducts',
                    component: () => import('../pages/retail/Products.vue')
                },
                {
                    path: 'inventory',
                    name: 'RetailInventory',
                    component: () => import('../pages/retail/Inventory.vue')
                },
                {
                    path: 'suppliers',
                    name: 'RetailSuppliers',
                    component: () => import('../pages/retail/Suppliers.vue')
                },
                {
                    path: 'discounts',
                    name: 'RetailDiscounts',
                    component: () => import('../pages/retail/Discounts.vue')
                },
                {
                    path: 'purchases/create',
                    name: 'RetailPurchaseCreate',
                    component: () => import('../pages/retail/PurchaseForm.vue')
                },
                {
                    path: 'purchases/:id/edit',
                    name: 'RetailPurchaseEdit',
                    component: () => import('../pages/retail/PurchaseForm.vue')
                },
                {
                    path: 'purchases',
                    name: 'RetailPurchases',
                    component: () => import('../pages/retail/Purchases.vue')
                },
                {
                    path: 'receiving',
                    name: 'RetailReceiving',
                    component: () => import('../pages/retail/PurchaseReceiving.vue')
                },
                {
                    path: 'receiving/:id',
                    name: 'RetailReceiveProcess',
                    component: () => import('../pages/retail/ReceiveForm.vue')
                },
                {
                    path: 'pos',
                    name: 'RetailPOS',
                    component: () => import('../pages/retail/POS.vue')
                },
                {
                    path: 'customers',
                    name: 'RetailCustomers',
                    component: () => import('../pages/retail/Customers.vue')
                },
                {
                    path: 'staff',
                    name: 'RetailStaff',
                    component: () => import('../pages/retail/Staff.vue')
                },
                {
                    path: 'activity',
                    name: 'RetailActivity',
                    component: () => import('../pages/retail/Activity.vue')
                },
                {
                    path: 'reports',
                    component: () => import('../pages/retail/reports/ReportsLayout.vue'),
                    children: [
                        {
                            path: '',
                            name: 'RetailReportsDashboard',
                            component: () => import('../pages/retail/reports/Analytics.vue')
                        },
                        {
                            path: 'sales',
                            name: 'RetailReportsSales',
                            component: () => import('../pages/retail/reports/SalesReport.vue')
                        },
                        {
                            path: 'profit-loss',
                            name: 'RetailReportsProfitLoss',
                            component: () => import('../pages/retail/reports/ProfitLoss.vue')
                        },
                        {
                            path: 'cash-flow',
                            name: 'RetailReportsCashFlow',
                            component: () => import('../pages/retail/reports/CashFlow.vue')
                        },
                        {
                            path: 'stocks',
                            name: 'RetailReportsStocks',
                            component: () => import('../pages/retail/reports/StockReport.vue')
                        },
                        {
                            path: 'payables-receivables',
                            name: 'RetailReportsPayables',
                            component: () => import('../pages/retail/reports/PayablesReceivables.vue')
                        }
                    ]
                },
                {
                    path: 'settings',
                    name: 'RetailSettings',
                    component: () => import('../pages/retail/Settings.vue')
                }
            ]
        },
        {
            path: '/jasa',
            component: () => import('../layouts/JasaLayout.vue'),
            meta: { module: 'jasa', auth: true },
            children: [
                {
                    path: 'dashboard',
                    name: 'JasaDashboard',
                    component: () => import('../pages/jasa/Dashboard.vue')
                },
                {
                    path: 'master-data',
                    name: 'JasaMasterData',
                    component: () => import('../pages/jasa/MasterData.vue'),
                    meta: { roles: ['owner', 'manager'] }
                },
                {
                    path: 'bookings',
                    name: 'JasaBookings',
                    component: () => import('../pages/jasa/Bookings.vue')
                },
                {
                    path: 'transactions',
                    name: 'JasaTransactions',
                    component: () => import('../pages/jasa/Transactions.vue')
                },
                {
                    path: 'work-orders',
                    name: 'JasaWorkOrders',
                    component: () => import('../pages/jasa/WorkOrders.vue')
                },
                {
                    path: 'customers',
                    name: 'JasaCustomers',
                    component: () => import('../pages/jasa/Customers.vue')
                },
                {
                    path: 'employees',
                    name: 'JasaEmployees',
                    component: () => import('../pages/jasa/Employees.vue'),
                    meta: { roles: ['owner', 'manager'] }
                },
                {
                    path: 'financials',
                    name: 'JasaFinancials',
                    component: () => import('../pages/jasa/Financials.vue'),
                    meta: { roles: ['owner', 'manager'] }
                },
                {
                    path: 'commissions',
                    name: 'JasaCommissions',
                    component: () => import('../pages/jasa/Commissions.vue'),
                    meta: { roles: ['owner', 'manager'] }
                },
                {
                    path: 'reports',
                    name: 'JasaReports',
                    component: () => import('../pages/jasa/Reports.vue'),
                    meta: { roles: ['owner', 'manager'] }
                },
                {
                    path: 'settings',
                    name: 'JasaSettings',
                    component: () => import('../pages/jasa/Settings.vue'),
                    meta: { roles: ['owner'] }
                }
            ]
        },
        {
            path: '/budidaya',
            component: () => import('../layouts/BudidayaLayout.vue'),
            meta: { module: 'budidaya', auth: true },
            children: [
                {
                    path: 'dashboard',
                    name: 'BudidayaDashboard',
                    component: () => import('../pages/budidaya/Dashboard.vue')
                },
                {
                    path: 'master-data',
                    name: 'BudidayaMasterData',
                    component: () => import('../pages/budidaya/MasterData.vue')
                },
                {
                    path: 'cycles',
                    name: 'BudidayaCycles',
                    component: () => import('../pages/budidaya/Cycles.vue')
                },
                {
                    path: 'cycles/:id',
                    name: 'BudidayaCycleDetail',
                    component: () => import('../pages/budidaya/CycleDetail.vue')
                },
                {
                    path: 'monitoring',
                    name: 'BudidayaMonitoring',
                    component: () => import('../pages/budidaya/Monitoring.vue')
                },
                {
                    path: 'financials',
                    name: 'BudidayaFinancials',
                    component: () => import('../pages/budidaya/Financials.vue')
                },
                {
                    path: 'analytics',
                    name: 'BudidayaAnalytics',
                    component: () => import('../pages/budidaya/Analytics.vue')
                },
                {
                    path: 'users',
                    name: 'BudidayaUsers',
                    component: () => import('../pages/budidaya/Users.vue')
                },
                {
                    path: 'settings',
                    name: 'BudidayaSettings',
                    component: () => import('../pages/budidaya/Settings.vue')
                }
            ]
        },
        {
            path: '/',
            component: DashboardLayout,
            meta: { auth: true },
            children: [
                {
                    path: '',
                    name: 'Dashboard',
                    component: Dashboard
                },
                {
                    path: 'owners',
                    name: 'Owners',
                    component: () => import('../pages/Owners.vue')
                },
                {
                    path: 'saas-admins',
                    name: 'SaasAdmins',
                    component: () => import('../pages/SaasAdmins.vue')
                },
                {
                    path: 'plans',
                    name: 'Plans',
                    component: () => import('../pages/Plans.vue')
                },
                {
                    path: 'logs',
                    name: 'Logs',
                    component: () => import('../pages/Logs.vue')
                },
                {
                    path: 'analytics',
                    name: 'Analytics',
                    component: () => import('../pages/Analytics.vue')
                },
                {
                    path: 'settings',
                    name: 'Settings',
                    component: () => import('../pages/Settings.vue')
                }
            ]
        },
        {
            path: '/manufaktur',
            component: () => import('../layouts/ManufakturLayout.vue'),
            meta: { module: 'manufaktur', auth: true },
            children: [
                { path: '', redirect: '/manufaktur/dashboard' },
                { path: 'dashboard', name: 'MfrDashboard', component: () => import('../pages/manufaktur/Dashboard.vue') },
                { path: 'master-data', name: 'MfrMasterData', component: () => import('../pages/manufaktur/MasterData.vue'), meta: { roles: ['owner', 'manager'] } },
                { path: 'work-orders', name: 'MfrWorkOrders', component: () => import('../pages/manufaktur/WorkOrders.vue') },
                { path: 'production', name: 'MfrProduction', component: () => import('../pages/manufaktur/Production.vue') },
                { path: 'purchases', name: 'MfrPurchases', component: () => import('../pages/manufaktur/Purchases.vue') },
                { path: 'sales', name: 'MfrSales', component: () => import('../pages/manufaktur/Sales.vue') },
                { path: 'inventory', name: 'MfrInventory', component: () => import('../pages/manufaktur/Inventory.vue') },
                { path: 'reports', name: 'MfrReports', component: () => import('../pages/manufaktur/Reports.vue'), meta: { roles: ['owner', 'manager'] } },
                { path: 'settings', name: 'MfrSettings', component: () => import('../pages/manufaktur/ManufakturSettings.vue'), meta: { roles: ['owner'] } },
            ]
        }
    ]
});

router.beforeEach((to, from, next) => {
    const userJson = localStorage.getItem('user');
    const user = userJson ? JSON.parse(userJson) : null;
    const token = localStorage.getItem('token');

    // 1. Check if route requires auth
    const requiresAuth = to.matched.some(record => record.meta.auth);
    if (requiresAuth && !token) {
        return next('/login');
    }

    if (!user) {
        return next();
    }

    // 2. Module Guard: Check if user belongs to the required module's category
    // Super Admin can access everything
    if (user.role !== 'super_admin') {
        const requiredModule = to.matched.find(record => record.meta.module)?.meta.module;
        if (requiredModule && user.category && user.category.toLowerCase() !== (requiredModule as string).toLowerCase()) {
            console.error(`Module Guard: Access denied for ${user.category} to ${requiredModule}`);
            return next('/'); // Redirect to default dashboard
        }
    }

    // 3. Role Guard: Check if user role is allowed for this sub-route
    const allowedRoles = to.meta.roles as string[];
    if (allowedRoles && user.role !== 'super_admin') {
        // Here we assume user.role is the role in the CURRENT tenant
        // In a real multi-tenant app, this role would be resolved per tenant session
        if (!allowedRoles.includes(user.role)) {
            console.error(`Role Guard: Access denied for ${user.role}. Required: ${allowedRoles}`);
            return next(from.path || '/');
        }
    }

    next();
});

export default router;
