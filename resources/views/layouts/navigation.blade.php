<nav x-data="{
    open: false,
    darkMode: localStorage.getItem('dark-mode') === 'true' || (!('dark-mode' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches),
    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('dark-mode', this.darkMode);
        if (this.darkMode) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }
}" @toggle-mobile-menu.window="open = !open" @close-mobile-menu.window="open = false" @open-mobile-menu.window="open = true" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md border-b border-gray-200/80 dark:border-gray-700/80 sticky top-0 z-40">
    <!-- Primary Navigation Menu -->
    <div class="max-w-[1750px] mx-auto px-3 sm:px-4 lg:px-6 2xl:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <x-application-logo class="block h-8 w-auto fill-current text-gray-900 dark:text-white" />
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <div class="hidden xl:flex xl:items-center space-x-1 2xl:space-x-3 xl:-my-px xl:ms-3 2xl:ms-5 shrink-0">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <!-- Trading Dropdown -->
                    @canany(['view sales', 'view pos', 'view repairs', 'view repair services', 'view repair brands', 'view quotations', 'view purchases', 'view purchase orders', 'view stock transfers', 'view stock adjustments', 'view cargo charges'])
                        <div class="hidden xl:flex xl:items-center">
                            <x-dropdown align="left" width="56" content-classes="py-1 bg-white dark:bg-gray-700 max-h-[80vh] overflow-y-auto">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 px-1.5 pt-1 border-b-2 border-transparent text-xs font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 focus:outline-none transition duration-150 ease-in-out h-16 uppercase tracking-wider cursor-pointer">
                                        <div>{{ __('Trading') }}</div>
                                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @can('view pos')
                                        <x-dropdown-link :href="route('pos.index')" class="font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                            <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            {{ __('POS Counter') }}
                                        </x-dropdown-link>
                                    @endcan
                                    @can('view repairs')
                                        <x-dropdown-link :href="route('repairs.index')">
                                            {{ __('Mobile Repairs / Lab') }}
                                        </x-dropdown-link>
                                    @endcan
                                    @can('view repair services')
                                        <x-dropdown-link :href="route('repair-services.index')">
                                            {{ __('Repair Services & Rates') }}
                                        </x-dropdown-link>
                                    @endcan
                                    @can('view repair brands')
                                        <x-dropdown-link :href="route('repair-brands.index')">
                                            {{ __('Repair Brands & Models') }}
                                        </x-dropdown-link>
                                    @endcan
                                    @can('view sales')
                                        <x-dropdown-link :href="route('sales.index')">{{ __('Sales Invoices') }}</x-dropdown-link>
                                    @endcan
                                    @can('view quotations')
                                        <x-dropdown-link :href="route('quotations.index')">{{ __('Quotations / Estimates') }}</x-dropdown-link>
                                    @endcan
                                    @can('view purchase orders')
                                        <x-dropdown-link :href="route('purchase-orders.index')">{{ __('Purchase Orders (PO)') }}</x-dropdown-link>
                                    @endcan
                                    @can('view purchases')
                                        <x-dropdown-link :href="route('purchases.index')">{{ __('Purchases') }}</x-dropdown-link>
                                    @endcan
                                    @can('view stock transfers')
                                        <x-dropdown-link :href="route('stock-transfers.index')">{{ __('Stock Transfers') }}</x-dropdown-link>
                                    @endcan
                                    @can('view stock adjustments')
                                        <x-dropdown-link :href="route('stock-adjustments.index')">{{ __('Stock Adjustments') }}</x-dropdown-link>
                                    @endcan
                                    @can('view cargo charges')
                                        <x-dropdown-link :href="route('cargo-charges.index')">{{ __('Cargo Charges') }}</x-dropdown-link>
                                    @endcan
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endcanany

                    <!-- Finance Dropdown -->
                    @canany(['view chart of accounts', 'view payments', 'view cheques', 'view expenses', 'view account transfers'])
                        <div class="hidden xl:flex xl:items-center">
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 px-1.5 pt-1 border-b-2 border-transparent text-xs font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 focus:outline-none transition duration-150 ease-in-out h-16 uppercase tracking-wider cursor-pointer">
                                        <div>{{ __('Finance') }}</div>
                                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @can('view chart of accounts')
                                        <x-dropdown-link :href="route('chart-of-accounts.index')">{{ __('Chart of Accounts') }}</x-dropdown-link>
                                    @endcan
                                    @can('view payments')
                                        <x-dropdown-link :href="route('payments.index')">{{ __('Payments') }}</x-dropdown-link>
                                    @endcan
                                    @can('view cheques')
                                        <x-dropdown-link :href="route('cheques.index')">{{ __('Cheques / PDCs') }}</x-dropdown-link>
                                    @endcan
                                    @can('view expenses')
                                        <x-dropdown-link :href="route('expenses.index')">{{ __('Expenses') }}</x-dropdown-link>
                                    @endcan
                                    @can('view account transfers')
                                        <x-dropdown-link :href="route('account-transfers.index')">{{ __('Account Transfers') }}</x-dropdown-link>
                                    @endcan
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endcanany

                    <!-- Masters Dropdown -->
                    @canany(['view products', 'print barcodes', 'view categories', 'view brands', 'view units', 'view warehouses', 'view parties', 'view opening stocks'])
                        <div class="hidden xl:flex xl:items-center">
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 px-1.5 pt-1 border-b-2 border-transparent text-xs font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 focus:outline-none transition duration-150 ease-in-out h-16 uppercase tracking-wider cursor-pointer">
                                        <div>{{ __('Masters') }}</div>
                                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @can('view products')
                                        <x-dropdown-link :href="route('products.index')">{{ __('Products Catalog') }}</x-dropdown-link>
                                        <x-dropdown-link :href="route('products.bulk-create')" class="font-semibold text-emerald-600 dark:text-emerald-400">{{ __('Bulk Product Entry (Excel)') }}</x-dropdown-link>
                                    @endcan
                                    @can('print barcodes')
                                        <x-dropdown-link :href="route('products.print-labels')">{{ __('Print Barcodes') }}</x-dropdown-link>
                                    @endcan
                                    @can('view categories')
                                        <x-dropdown-link :href="route('categories.index')">{{ __('Categories') }}</x-dropdown-link>
                                    @endcan
                                    @can('view brands')
                                        <x-dropdown-link :href="route('brands.index')">{{ __('Brands') }}</x-dropdown-link>
                                    @endcan
                                    @can('view units')
                                        <x-dropdown-link :href="route('units.index')">{{ __('Units') }}</x-dropdown-link>
                                    @endcan
                                    @can('view warehouses')
                                        <x-dropdown-link :href="route('warehouses.index')">{{ __('Warehouses') }}</x-dropdown-link>
                                    @endcan
                                    <div class="border-t border-gray-100 dark:border-gray-700"></div>
                                    @can('view parties')
                                        <x-dropdown-link :href="route('parties.index')">{{ __('Parties') }}</x-dropdown-link>
                                    @endcan
                                    @canany(['view sales', 'manage users', 'view parties'])
                                        <x-dropdown-link :href="route('salesmen.index')">{{ __('Salesmen') }}</x-dropdown-link>
                                    @endcanany
                                    @can('view opening stocks')
                                        <x-dropdown-link :href="route('opening-stocks.index')">{{ __('Opening Stock') }}</x-dropdown-link>
                                    @endcan
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endcanany

                    <!-- Reports Dropdown -->
                    @canany(['view account ledger', 'view party ledger', 'view trial balance', 'view profit loss', 'view balance sheet', 'view dead stock', 'view stock alert', 'view products summary', 'view aging report', 'view daily collection report', 'view expense report', 'view sales analysis report', 'view salesman performance report', 'view returns summary', 'view cargo charges report', 'view activity logs'])
                        <div class="hidden xl:flex xl:items-center">
                            <x-dropdown align="left" width="64" content-classes="py-1.5 bg-white dark:bg-gray-700 max-h-[75vh] overflow-y-auto">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 px-1.5 pt-1 border-b-2 border-transparent text-xs font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 focus:outline-none transition duration-150 ease-in-out h-16 uppercase tracking-wider cursor-pointer">
                                        <div>{{ __('Reports') }}</div>
                                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @can('view account ledger')
                                        <x-dropdown-link :href="route('reports.account-ledger')">{{ __('Account Ledger') }}</x-dropdown-link>
                                    @endcan
                                    @can('view party ledger')
                                        <x-dropdown-link :href="route('reports.party-ledger')">{{ __('Party Ledger') }}</x-dropdown-link>
                                    @endcan
                                    <div class="border-t border-gray-100 dark:border-gray-700"></div>
                                    @can('view trial balance')
                                        <x-dropdown-link :href="route('reports.trial-balance')">{{ __('Trial Balance') }}</x-dropdown-link>
                                    @endcan
                                    @can('view profit loss')
                                        <x-dropdown-link :href="route('reports.profit-loss')">{{ __('Profit & Loss') }}</x-dropdown-link>
                                    @endcan
                                    @can('view balance sheet')
                                        <x-dropdown-link :href="route('reports.balance-sheet')">{{ __('Balance Sheet') }}</x-dropdown-link>
                                    @endcan
                                    @can('view dead stock')
                                        <x-dropdown-link :href="route('reports.dead-stock')">{{ __('Dead Stock Report') }}</x-dropdown-link>
                                    @endcan
                                    @can('view products summary')
                                        <x-dropdown-link :href="route('reports.products-summary')">{{ __('Product Ledger') }}</x-dropdown-link>
                                    @endcan
                                    @can('view stock alert')
                                        <x-dropdown-link :href="route('reports.stock-alert')">{{ __('Stock Alert Report') }}</x-dropdown-link>
                                    @endcan
                                    <div class="border-t border-gray-100 dark:border-gray-700"></div>
                                    @can('view aging report')
                                        <x-dropdown-link :href="route('reports.aging')">{{ __('Aging Report') }}</x-dropdown-link>
                                    @endcan
                                    @can('view daily collection report')
                                        <x-dropdown-link :href="route('reports.daily-collection')">{{ __('Daily Collection Report') }}</x-dropdown-link>
                                    @endcan
                                    @can('view expense report')
                                        <x-dropdown-link :href="route('reports.expenses')">{{ __('Expense Report') }}</x-dropdown-link>
                                    @endcan
                                    @can('view sales analysis report')
                                        <x-dropdown-link :href="route('reports.sales-analysis')">{{ __('Sales Analysis Report') }}</x-dropdown-link>
                                    @endcan
                                    @canany(['view salesman performance report', 'view sales analysis report'])
                                        <x-dropdown-link :href="route('reports.salesman-performance')">{{ __('Salesman & Recovery Report') }}</x-dropdown-link>
                                    @endcanany
                                    @canany(['view sales analysis report', 'view sales'])
                                        <x-dropdown-link :href="route('reports.product-sales')">{{ __('Product Sales Report') }}</x-dropdown-link>
                                        <x-dropdown-link :href="route('reports.customer-product-last-price')">{{ __('Customer Product Last Price') }}</x-dropdown-link>
                                    @endcanany
                                    @can('view returns summary')
                                        <x-dropdown-link :href="route('reports.returns-summary')">{{ __('Returns Summary') }}</x-dropdown-link>
                                    @endcan
                                    @can('view cargo charges report')
                                        <x-dropdown-link :href="route('reports.cargo-charges')">{{ __('Cargo Charges Report') }}</x-dropdown-link>
                                    @endcan
                                    @can('view activity logs')
                                        <div class="border-t border-gray-100 dark:border-gray-700"></div>
                                        <x-dropdown-link :href="route('activity-logs.index')">{{ __('Audit Logs') }}</x-dropdown-link>
                                    @endcan
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endcanany

                    <!-- Access Control Dropdown -->
                    @canany(['manage users', 'manage roles'])
                        <div class="hidden xl:flex xl:items-center">
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 px-1.5 pt-1 border-b-2 border-transparent text-xs font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:border-gray-300 dark:hover:border-gray-600 focus:outline-none transition duration-150 ease-in-out h-16 uppercase tracking-wider cursor-pointer">
                                        <div><span class="hidden 2xl:inline">{{ __('Access Control') }}</span><span class="xl:inline 2xl:hidden">{{ __('Access') }}</span></div>
                                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @can('manage users')
                                        <x-dropdown-link :href="route('users.index')">{{ __('Manage Users') }}</x-dropdown-link>
                                    @endcan
                                    @can('manage roles')
                                        <x-dropdown-link :href="route('roles.index')">{{ __('Manage Roles') }}</x-dropdown-link>
                                    @endcan
                                    @canany(['manage settings', 'manage users', 'access ai assistant'])
                                        <div class="border-t border-gray-100 dark:border-gray-700"></div>
                                        <x-dropdown-link :href="route('mcp-tokens.index')" class="font-semibold text-indigo-600 dark:text-indigo-400">{{ __('MCP / AI Connectors') }}</x-dropdown-link>
                                    @endcanany
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endcanany
                </div>

            </div>

            <!-- Right Action Tools & User Controls (Desktop) -->
            <div class="hidden xl:flex xl:items-center gap-1.5 2xl:gap-2.5 shrink-0">
                <!-- Quick Search Button -->
                    <button type="button" @click="$dispatch('toggle-command-palette')"
                        class="flex items-center justify-center px-2 py-1 text-xs font-mono font-bold text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white bg-gray-100/80 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 transition duration-150 cursor-pointer shadow-2xs active:scale-95"
                        title="Quick Search (⌘K or Ctrl+K)">
                        <span>⌘K</span>
                    </button>

                    <!-- Keyboard Shortcuts Help -->
                    <button @click="$dispatch('toggle-shortcut-help')"
                        class="flex items-center gap-1.5 px-2 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition-all shrink-0 cursor-pointer shadow-2xs active:scale-95"
                        title="Keyboard Shortcuts (? or Ctrl+/)">
                        <svg class="w-4 h-4 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span class="hidden 2xl:inline text-xs font-bold">Keys</span>
                        <kbd class="hidden 2xl:inline px-1 py-0.2 text-[9px] bg-gray-200 dark:bg-gray-700 rounded font-mono text-gray-500 dark:text-gray-400">?</kbd>
                    </button>

                    <!-- AI Copilot Button -->
                    @can('access ai assistant')
                    <button type="button" @click="$dispatch('toggle-ai-copilot')"
                        class="flex items-center gap-1.5 px-2 2xl:px-3 py-1.5 text-xs font-semibold text-white bg-[#252ebf] hover:bg-[#1e2599] rounded-xl transition-all duration-150 shrink-0 cursor-pointer shadow-xs active:scale-95"
                        title="Invenco AI (Alt + A)">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                        <span class="hidden 2xl:inline">Ask AI</span><span class="xl:inline 2xl:hidden">AI</span>
                    </button>
                    @endcan

                    <!-- POS Counter Screen Button -->
                    @can('view pos')
                        <a href="{{ route('pos.index') }}"
                            class="flex items-center gap-1.5 px-2 2xl:px-3 py-1.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:hover:bg-emerald-950/80 border border-emerald-200 dark:border-emerald-800 rounded-xl transition-all duration-150 shrink-0"
                            title="POS Counter Screen (F1)">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="hidden 2xl:inline">POS Counter</span>
                            <span class="xl:inline 2xl:hidden">POS</span>
                        </a>
                    @endcan

                    <!-- Mobile Repairs Button -->
                    @can('view repairs')
                        <a href="{{ route('repairs.index') }}"
                            class="flex items-center gap-1.5 px-2 2xl:px-3 py-1.5 text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 border border-indigo-200 dark:border-indigo-800 rounded-xl transition-all duration-150 shrink-0"
                            title="Mobile Repairing Lab">
                            <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v16a2 2 0 002 2z"/></svg>
                            <span class="hidden 2xl:inline">Mobile Repairs</span>
                            <span class="xl:inline 2xl:hidden">Repairs</span>
                        </a>
                    @endcan

                    <!-- Quick Financial Snapshot Trigger -->
                    @canany(['view profit loss', 'view balance sheet', 'view account ledger', 'view trial balance'])
                    <div x-data="{
                        showSnapshot: false,
                        loading: false,
                        stats: null,
                        warehouse_id: '{{ auth()->user()?->warehouse_id ?? "" }}',
                        start_date: new Date().toISOString().split('T')[0],
                        end_date: new Date().toISOString().split('T')[0],
                        fetchStats() {
                            this.loading = true;
                            fetch(`{{ route('dashboard.quick-stats') }}?warehouse_id=${this.warehouse_id}&start_date=${this.start_date}&end_date=${this.end_date}`)
                                .then(response => response.json())
                                .then(data => {
                                    this.stats = data;
                                    this.loading = false;
                                    try { localStorage.setItem('invenco_cached_quick_stats', JSON.stringify(data)); } catch(e){}
                                })
                                .catch(() => {
                                    try {
                                        const cached = localStorage.getItem('invenco_cached_quick_stats');
                                        if (cached) {
                                            this.stats = JSON.parse(cached);
                                            this.stats.is_offline_cached = true;
                                        }
                                    } catch(e){}
                                    this.loading = false;
                                    });
                        }
                    }" @open-quick-snapshot.window="showSnapshot = true; fetchStats()">
                        <button type="button" @click="showSnapshot = true; fetchStats()"
                            class="p-1.5 text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition-all cursor-pointer"
                            title="Quick Financial Snapshot">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </button>

                        <!-- Quick Financial Snapshot Modal (Teleported to Body) -->
                        <template x-teleport="body">
                            <div x-show="showSnapshot" x-cloak
                                @keydown.escape.window="showSnapshot = false"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="fixed inset-0 z-[9999] overflow-y-auto"
                                style="display: none;">

                                <!-- Backdrop -->
                                <div class="fixed inset-0 bg-gray-900/70 backdrop-blur-xs transition-opacity"
                                    @click="showSnapshot = false"></div>

                                <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
                                    <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-4xl border border-gray-200 dark:border-gray-700 z-10"
                                        @click.stop>

                                        <!-- Modal Header -->
                                        <div class="bg-[#252ebf] px-6 py-4 flex justify-between items-center text-white">
                                            <h3 class="text-base font-bold tracking-tight flex items-center gap-2">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                </svg>
                                                <span x-text="start_date === end_date ? 'Quick Financial Snapshot — ' + start_date : 'Snapshot — ' + start_date + ' to ' + end_date"></span>
                                            </h3>
                                            <button type="button" @click="showSnapshot = false" class="text-white/80 hover:text-white text-2xl font-bold leading-none p-1 cursor-pointer">&times;</button>
                                        </div>

                                        <!-- Filter Controls -->
                                        <div class="px-6 py-3.5 bg-gray-50/80 dark:bg-gray-900/80 border-b border-gray-200 dark:border-gray-700">
                                            <div class="flex flex-wrap gap-3 items-end justify-between">
                                                <div class="flex flex-wrap gap-3 items-end">
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Start Date</label>
                                                        <input type="date" x-model="start_date" @change="fetchStats()"
                                                            class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 shadow-2xs focus:border-[#252ebf] focus:ring-[#252ebf] text-xs py-1.5">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">End Date</label>
                                                        <input type="date" x-model="end_date" @change="fetchStats()"
                                                            class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 shadow-2xs focus:border-[#252ebf] focus:ring-[#252ebf] text-xs py-1.5">
                                                    </div>
                                                    <div class="flex flex-col gap-1">
                                                        <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Warehouse</label>
                                                        @if (auth()->user()?->warehouse_id)
                                                            <div class="rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs py-1.5 px-3 font-semibold">
                                                                {{ auth()->user()->warehouse->name ?? 'Assigned Shop' }}
                                                            </div>
                                                        @else
                                                            <select x-model="warehouse_id" @change="fetchStats()"
                                                                class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 shadow-2xs focus:border-[#252ebf] focus:ring-[#252ebf] text-xs py-1.5">
                                                                <option value="">All Warehouses</option>
                                                                @foreach (\App\Models\Warehouse::all() as $w)
                                                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        @endif
                                                    </div>
                                                    <button type="button" @click="start_date = new Date().toISOString().split('T')[0]; end_date = new Date().toISOString().split('T')[0]; fetchStats()"
                                                        class="px-3 py-1.5 text-xs font-semibold bg-blue-50 dark:bg-blue-950/50 text-[#252ebf] dark:text-blue-300 rounded-xl hover:bg-blue-100 border border-blue-200 dark:border-blue-900/60 transition cursor-pointer">
                                                        Today
                                                    </button>
                                                </div>

                                                <!-- PDF Download Button in filter toolbar -->
                                                <a :href="`{{ route('dashboard.quick-stats-pdf') }}?warehouse_id=${warehouse_id}&start_date=${start_date}&end_date=${end_date}`"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-xs transition cursor-pointer shrink-0"
                                                    title="Download Financial Snapshot PDF">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                    </svg>
                                                    <span>Download PDF</span>
                                                </a>
                                            </div>
                                        </div>

                                        <!-- Modal Content -->
                                        <div class="px-6 py-5 max-h-[70vh] overflow-y-auto">
                                            <div x-show="loading" class="flex justify-center items-center py-12">
                                                <svg class="animate-spin h-8 w-8 text-[#252ebf]" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                </svg>
                                            </div>

                                            <div x-show="!loading && stats" style="display: none;">
                                                <!-- Top KPIs -->
                                                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
                                                    <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700">
                                                        <div class="text-[11px] font-bold text-gray-500 uppercase">Sales</div>
                                                        <div class="text-lg font-black text-gray-900 dark:text-white mt-0.5">
                                                            <span class="text-xs mr-0.5">Rs</span>
                                                            <span x-text="new Intl.NumberFormat().format(stats?.sales || 0)"></span>
                                                        </div>
                                                        <div class="text-[11px] text-[#252ebf] font-semibold mt-0.5">
                                                            <span x-text="stats?.sales_count || 0"></span> Invoices
                                                        </div>
                                                    </div>

                                                    <div class="bg-indigo-50/50 dark:bg-indigo-950/30 p-3.5 rounded-xl border border-indigo-200/80 dark:border-indigo-800">
                                                        <div class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 uppercase">Repairs</div>
                                                        <div class="text-lg font-black text-indigo-900 dark:text-white mt-0.5">
                                                            <span class="text-xs mr-0.5">Rs</span>
                                                            <span x-text="new Intl.NumberFormat().format(stats?.repairs || 0)"></span>
                                                        </div>
                                                        <div class="text-[11px] text-indigo-500 font-semibold mt-0.5">
                                                            <span x-text="stats?.repairs_count || 0"></span> Jobs
                                                        </div>
                                                    </div>

                                                    <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700">
                                                        <div class="text-[11px] font-bold text-gray-500 uppercase">Received</div>
                                                        <div class="text-lg font-black text-emerald-600 dark:text-emerald-400 mt-0.5">
                                                            <span class="text-xs mr-0.5">Rs</span>
                                                            <span x-text="new Intl.NumberFormat().format(stats?.total_received || 0)"></span>
                                                        </div>
                                                        <div class="text-[11px] text-gray-400 font-medium mt-0.5">Cash Inflow</div>
                                                    </div>

                                                    <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700">
                                                        <div class="text-[11px] font-bold text-gray-500 uppercase">Paid Out</div>
                                                        <div class="text-lg font-black text-rose-600 dark:text-rose-400 mt-0.5">
                                                            <span class="text-xs mr-0.5">Rs</span>
                                                            <span x-text="new Intl.NumberFormat().format(stats?.total_paid || 0)"></span>
                                                        </div>
                                                        <div class="text-[11px] text-gray-400 font-medium mt-0.5">Purchases/Exp</div>
                                                    </div>

                                                    <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700">
                                                        <div class="text-[11px] font-bold text-gray-500 uppercase">Net Flow</div>
                                                        <div class="text-lg font-black mt-0.5" :class="(stats?.total_received - stats?.total_paid) >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                                            <span x-text="(stats?.total_received - stats?.total_paid) >= 0 ? '+' : ''"></span>
                                                            <span class="text-xs mr-0.5">Rs</span>
                                                            <span x-text="new Intl.NumberFormat().format(Math.abs((stats?.total_received || 0) - (stats?.total_paid || 0)))"></span>
                                                        </div>
                                                        <div class="text-[11px] text-gray-400 font-medium mt-0.5">Balance Delta</div>
                                                    </div>
                                                </div>

                                                <!-- Bank/Cash Accounts -->
                                                <div>
                                                    <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">
                                                        Bank & Cash Movement
                                                    </h4>
                                                    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                                                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs">
                                                            <thead class="bg-gray-50 dark:bg-gray-900/80">
                                                                <tr>
                                                                    <th class="px-3.5 py-2 text-left font-bold text-gray-500 uppercase">Account</th>
                                                                    <th class="px-3.5 py-2 text-right font-bold text-emerald-600 uppercase">In</th>
                                                                    <th class="px-3.5 py-2 text-right font-bold text-rose-600 uppercase">Out</th>
                                                                    <th class="px-3.5 py-2 text-right font-bold text-gray-700 dark:text-gray-300 uppercase">Net</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                                                <template x-for="(details, account) in stats?.bank_cash_details" :key="account">
                                                                    <tr>
                                                                        <td class="px-3.5 py-2 font-medium text-gray-900 dark:text-white" x-text="account"></td>
                                                                        <td class="px-3.5 py-2 text-right text-emerald-600 font-bold" x-text="new Intl.NumberFormat().format(details.in)"></td>
                                                                        <td class="px-3.5 py-2 text-right text-rose-600 font-bold" x-text="new Intl.NumberFormat().format(details.out)"></td>
                                                                        <td class="px-3.5 py-2 text-right font-black" :class="details.net >= 0 ? 'text-[#252ebf]' : 'text-rose-600'" x-text="new Intl.NumberFormat().format(details.net)"></td>
                                                                    </tr>
                                                                </template>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal Footer -->
                                        <div class="bg-gray-50 dark:bg-gray-900 px-6 py-3 flex justify-between items-center border-t border-gray-200 dark:border-gray-700">
                                            <a :href="`{{ route('dashboard.quick-stats-pdf') }}?warehouse_id=${warehouse_id}&start_date=${start_date}&end_date=${end_date}`"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-xs transition cursor-pointer">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                <span>Download PDF</span>
                                            </a>
                                            <button type="button" @click="showSnapshot = false"
                                                class="px-4 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 rounded-xl text-xs font-semibold cursor-pointer">
                                                Close
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    @endcanany

                <!-- Divider -->
                <div class="h-5 w-px bg-gray-200 dark:bg-gray-700 mx-0.5"></div>

                <!-- Offline / Online Sync Indicator -->
                @if (config('app.offline_mode_enabled', false))
                @canany(['access offline mode', 'create sales', 'create pos sale', 'create payments'])
                <div x-data="{
                    open: false,
                    isOnline: navigator.onLine,
                    isSyncing: false,
                    pendingCount: 0,
                    salesCount: 0,
                    paymentsCount: 0,
                    salesList: [],
                    paymentsList: [],
                    lastSync: null,
                    init() {
                        const refresh = () => {
                            if (window.OfflineSync) {
                                this.isOnline = window.OfflineSync.isOnline;
                                this.isSyncing = window.OfflineSync.isSyncing;
                                this.pendingCount = window.OfflineSync.getPendingCount();
                                this.salesCount = window.OfflineSync.salesQueue.length;
                                this.paymentsCount = window.OfflineSync.paymentsQueue.length;
                                this.salesList = [...window.OfflineSync.salesQueue];
                                this.paymentsList = [...window.OfflineSync.paymentsQueue];
                                this.lastSync = window.OfflineSync.lastSyncTime;
                            }
                        };
                        refresh();
                        window.addEventListener('offline-status-changed', refresh);
                        window.addEventListener('offline-sync-completed', refresh);
                    },
                    syncNow() {
                        if (window.OfflineSync) {
                            window.OfflineSync.checkConnection(true);
                        }
                    },
                    async downloadCache() {
                        if (window.OfflineSync) {
                            const ok = await window.OfflineSync.fetchMasterData(true);
                            if (ok) {
                                alert('Master data successfully cached for offline use!');
                            } else {
                                alert('Could not update offline cache. Check your connection.');
                            }
                        }
                    }
                }" class="relative">
                    <button @click="open = !open" type="button"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider transition-all duration-150 border shadow-2xs cursor-pointer"
                        :class="isSyncing ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800' :
                                (isOnline ?
                                    (pendingCount > 0 ? 'bg-amber-50 text-amber-700 border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-700' : 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-700') :
                                    'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/60 dark:text-red-300 dark:border-red-700 animate-pulse')">

                        <span class="w-1.5 h-1.5 rounded-full shrink-0"
                            :class="isSyncing ? 'bg-blue-500 animate-ping' :
                                    (isOnline ? (pendingCount > 0 ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500') : 'bg-red-500')"></span>

                        <span x-show="isSyncing">Syncing</span>
                        <span x-show="!isSyncing && isOnline && pendingCount === 0">Online</span>
                        <span x-show="!isSyncing && isOnline && pendingCount > 0" x-text="'Sync (' + pendingCount + ')'"></span>
                        <span x-show="!isSyncing && !isOnline" x-text="'Offline' + (pendingCount > 0 ? ' (' + pendingCount + ')' : '')"></span>
                    </button>

                    <!-- Sync Manager Dropdown -->
                    <div x-show="open" @click.away="open = false" x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="absolute right-0 mt-2 w-72 bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-4 z-50 text-xs">
                        
                        <div class="flex items-center justify-between pb-3 border-b dark:border-gray-700 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                <span class="font-bold text-gray-900 dark:text-white" x-text="isOnline ? 'System Online' : 'System Offline'"></span>
                            </div>
                            <span class="text-[10px] text-gray-400" x-show="lastSync" x-text="'Synced: ' + lastSync"></span>
                        </div>

                        <div class="space-y-2 mb-3">
                            <div class="flex justify-between items-center p-2 rounded-xl bg-gray-50 dark:bg-gray-900 border border-gray-100 dark:border-gray-700">
                                <span class="text-gray-600 dark:text-gray-400 font-medium">Pending Sales:</span>
                                <span class="font-bold font-mono px-2 py-0.5 rounded text-xs"
                                    :class="salesCount > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200' : 'text-gray-500'"
                                    x-text="salesCount"></span>
                            </div>
                            <div class="flex justify-between items-center p-2 rounded-xl bg-gray-50 dark:bg-gray-900 border border-gray-100 dark:border-gray-700">
                                <span class="text-gray-600 dark:text-gray-400 font-medium">Pending Payments:</span>
                                <span class="font-bold font-mono px-2 py-0.5 rounded text-xs"
                                    :class="paymentsCount > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200' : 'text-gray-500'"
                                    x-text="paymentsCount"></span>
                            </div>
                        </div>

                        <!-- Pending Offline Sales List with Delete option -->
                        <template x-if="salesCount > 0">
                            <div class="mb-3">
                                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Queue Mein Pending Sales:</div>
                                <div class="max-h-32 overflow-y-auto space-y-1.5 p-1.5 bg-amber-50/60 dark:bg-amber-950/40 rounded-xl border border-amber-200/80 dark:border-amber-800/80">
                                    <template x-for="s in salesList" :key="s.offline_id">
                                        <div class="flex items-center justify-between text-[11px] p-1.5 bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 shadow-2xs">
                                            <div class="truncate mr-2">
                                                <span class="font-bold text-gray-800 dark:text-gray-200" x-text="s.customer_name || s.party_name || 'Sale'"></span>
                                                <div class="text-[10px] text-gray-500 font-mono" x-text="'Total: Rs ' + Number(s.total_amount || 0).toFixed(2)"></div>
                                            </div>
                                            <button type="button" @click="if(confirm('Are you sure you want to delete this queued offline sale?')) { window.OfflineSync.deleteOfflineSale(s.offline_id); }"
                                                class="px-2 py-0.5 text-[10px] font-bold text-rose-600 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded transition">
                                                Delete
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Pending Offline Payments List with Delete option -->
                        <template x-if="paymentsCount > 0">
                            <div class="mb-3">
                                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Pending Offline Payments:</div>
                                <div class="max-h-32 overflow-y-auto space-y-1.5 p-1.5 bg-purple-50/60 dark:bg-purple-950/40 rounded-xl border border-purple-200/80 dark:border-purple-800/80">
                                    <template x-for="p in paymentsList" :key="p.offline_id">
                                        <div class="flex items-center justify-between text-[11px] p-1.5 bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 shadow-2xs">
                                            <div class="truncate mr-2">
                                                <span class="font-bold text-gray-800 dark:text-gray-200" x-text="p.party_name || (p.is_direct_payment ? 'Direct Account' : 'Payment')"></span>
                                                <div class="text-[10px] text-gray-500 font-mono" x-text="(p.payment_type || 'received').toUpperCase() + ': Rs ' + Number(p.amount || 0).toFixed(2)"></div>
                                            </div>
                                            <button type="button" @click="if(confirm('Are you sure you want to delete this queued offline payment?')) { window.OfflineSync.deleteOfflinePayment(p.offline_id); }"
                                                class="px-2 py-0.5 text-[10px] font-bold text-rose-600 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded transition">
                                                Delete
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div class="flex flex-col gap-2">
                            <button type="button" x-show="!isOnline" @click="syncNow()"
                                class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold flex items-center justify-center gap-1.5 transition shadow-2xs cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Retry Connection</span>
                            </button>

                            <button type="button" @click="syncNow()" :disabled="!isOnline || isSyncing || pendingCount === 0"
                                class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white rounded-xl font-bold flex items-center justify-center gap-1.5 transition shadow-2xs cursor-pointer">
                                <svg class="w-3.5 h-3.5" :class="isSyncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span x-text="isSyncing ? 'Synchronizing...' : 'Sync Now'"></span>
                            </button>

                            <button type="button" @click="downloadCache()" :disabled="!isOnline || isSyncing"
                                class="w-full py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 disabled:opacity-40 text-gray-700 dark:text-gray-300 rounded-xl font-semibold transition text-[11px] cursor-pointer">
                                Update Local Data Cache
                            </button>
                        </div>
                    </div>
                </div>
                @endcan
                @endif

                <!-- Dark Mode Toggle -->

                <!-- Dark Mode Toggle -->
                <button @click="toggleDarkMode()"
                    class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer"
                    title="Toggle Theme">
                    <svg x-show="darkMode" class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
                    </svg>
                    <svg x-show="!darkMode" class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                    </svg>
                </button>

                <!-- User Profile Dropdown -->
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer">
                            <div class="w-6 h-6 rounded-lg bg-[#252ebf] text-white flex items-center justify-center font-bold text-[10px]">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                            <span class="max-w-[70px] 2xl:max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-700 text-xs">
                            <p class="font-bold text-gray-900 dark:text-white truncate">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ Auth::user()->email }}</p>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        @canany(['view settings', 'manage settings'])
                            <x-dropdown-link :href="route('settings.edit')">
                                {{ __('Settings') }}
                            </x-dropdown-link>
                        @endcanany

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); if (window.OfflineSync) { window.OfflineSync.clearOfflineCacheOnLogout(); } this.closest('form').submit();"
                                class="text-rose-600 dark:text-rose-400">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Mobile Action Bar (POS, Search, Dark Mode, Hamburger) -->
            <div class="flex items-center space-x-1.5 xl:hidden">
                <!-- Mobile POS Button -->
                @can('view pos')
                    <a href="{{ route('pos.index') }}"
                        class="flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold text-white bg-[#252ebf] hover:bg-[#1e2599] rounded-xl shadow-xs transition active:scale-95"
                        title="POS Counter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>POS</span>
                    </a>
                @endcan

                <!-- Mobile Quick Search -->
                <button @click="$dispatch('toggle-command-palette')"
                    class="p-2 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60 rounded-xl transition border border-gray-200/80 dark:border-gray-700 cursor-pointer"
                    title="Search (⌘K)">
                    <span class="text-xs font-mono font-bold">⌘K</span>
                </button>

                <!-- Mobile AI Copilot -->
                @can('access ai assistant')
                <button type="button" @click="$dispatch('toggle-ai-copilot')"
                    class="p-2 text-[#252ebf] dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-gray-700/60 rounded-xl transition border border-blue-200/80 dark:border-gray-700 cursor-pointer"
                    title="Invenco AI (Alt + A)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </button>
                @endcan

                <!-- Mobile Dark Mode -->
                <button @click="toggleDarkMode()"
                    class="p-2 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60 rounded-xl transition border border-gray-200/80 dark:border-gray-700 cursor-pointer"
                    title="Toggle Theme">
                    <svg x-show="darkMode" class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
                    </svg>
                    <svg x-show="!darkMode" class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                    </svg>
                </button>

                <!-- Modernized Hamburger Button -->
                <button @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 rounded-xl text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700/60 border border-gray-200/80 dark:border-gray-700 focus:outline-none transition cursor-pointer"
                    aria-label="Toggle navigation menu">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Drawer / Mobile Menu -->
    <div :class="{ 'block': open, 'hidden': !open }"
        class="hidden xl:hidden max-h-[calc(100vh-4rem)] overflow-y-auto border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl">
        <div x-data="{
            activeSection: '{{ request()->routeIs(['pos.*', 'sales.*', 'quotations.*', 'purchases.*', 'purchase-orders.*', 'stock-transfers.*', 'stock-adjustments.*', 'cargo-charges.*']) ? 'trading' : (request()->routeIs(['chart-of-accounts.*', 'payments.*', 'cheques.*', 'expenses.*', 'account-transfers.*']) ? 'finance' : (request()->routeIs(['units.*', 'categories.*', 'brands.*', 'warehouses.*', 'products.*', 'opening-stocks.*', 'parties.*', 'salesmen.*']) ? 'masters' : (request()->routeIs(['reports.*', 'activity-logs.*']) ? 'reports' : (request()->routeIs(['users.*', 'roles.*']) ? 'access' : '')))) }}',
            toggle(sec) {
                this.activeSection = this.activeSection === sec ? '' : sec;
            }
        }">
            <!-- User Info Card -->
            <div class="p-4 bg-gray-50/80 dark:bg-gray-900/80 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#252ebf] text-white font-bold flex items-center justify-center text-sm shadow-xs uppercase">
                        {{ substr(Auth::user()->name, 0, 2) }}
                    </div>
                    <div>
                        <div class="font-bold text-sm text-gray-900 dark:text-gray-100">{{ Auth::user()->name }}</div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wider bg-blue-50 dark:bg-blue-950/60 text-[#252ebf] dark:text-blue-300 border border-blue-200 dark:border-blue-900/50">
                        {{ Auth::user()->roles->first()->name ?? 'User' }}
                    </span>
                </div>
            </div>

            <!-- Primary Direct Mobile Links -->
            <div class="p-2 space-y-1">
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ __('Dashboard') }}</span>
                </x-responsive-nav-link>

                @can('view pos')
                    <x-responsive-nav-link :href="route('pos.index')" :active="request()->routeIs('pos.*')"
                        class="font-bold text-[#252ebf] dark:text-blue-300 bg-blue-50/70 dark:bg-blue-950/40 border border-blue-200/80 dark:border-blue-900/50 flex items-center justify-between">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-[#252ebf] dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>{{ __('POS Counter Screen') }}</span>
                        </span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#252ebf] text-white font-mono uppercase font-bold">Live</span>
                    </x-responsive-nav-link>
                @endcan

                @can('view repairs')
                    <x-responsive-nav-link :href="route('repairs.index')" :active="request()->routeIs('repairs.*')"
                        class="font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200/80 dark:border-indigo-900/50 flex items-center justify-between">
                        <span>{{ __('Mobile Repairs / Lab') }}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-600 text-white font-mono uppercase font-bold">New</span>
                    </x-responsive-nav-link>
                @endcan

                @can('access ai assistant')
                    <button type="button" @click="$dispatch('toggle-ai-copilot'); open = false"
                        class="w-full text-start px-3.5 py-2 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 transition flex items-center gap-2.5 cursor-pointer">
                        <svg class="w-4 h-4 text-[#252ebf]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                        <span>Ask Invenco AI</span>
                    </button>
                @endcan

                @canany(['view profit loss', 'view balance sheet', 'view account ledger', 'view trial balance'])
                    <button type="button" @click="$dispatch('open-quick-snapshot'); open = false"
                        class="w-full text-start px-3.5 py-2 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 transition flex items-center gap-2.5 cursor-pointer">
                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span>Quick Financial Snapshot</span>
                    </button>
                @endcanany
            </div>

            <!-- Accordion Section: Trading -->
            @canany(['view sales', 'view quotations', 'view purchases', 'view purchase orders', 'view stock transfers', 'view stock adjustments', 'view cargo charges', 'view repair services', 'view repair brands'])
                <div class="border-t border-gray-100 dark:border-gray-700/80">
                    <button @click="toggle('trading')" type="button"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                            <span>{{ __('Trading & Orders') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="activeSection === 'trading' ? 'rotate-180 text-[#252ebf]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>
                    <div x-show="activeSection === 'trading'" x-cloak class="px-3 pb-2 space-y-1 bg-gray-50/40 dark:bg-gray-900/30">
                        @can('view sales')
                            <x-responsive-nav-link :href="route('sales.index')" :active="request()->routeIs('sales.*')">{{ __('Sales Invoices') }}</x-responsive-nav-link>
                        @endcan
                        @can('view quotations')
                            <x-responsive-nav-link :href="route('quotations.index')" :active="request()->routeIs('quotations.*')">{{ __('Quotations / Estimates') }}</x-responsive-nav-link>
                        @endcan
                        @can('view purchase orders')
                            <x-responsive-nav-link :href="route('purchase-orders.index')" :active="request()->routeIs('purchase-orders.*')">{{ __('Purchase Orders (PO)') }}</x-responsive-nav-link>
                        @endcan
                        @can('view purchases')
                            <x-responsive-nav-link :href="route('purchases.index')" :active="request()->routeIs('purchases.*')">{{ __('Purchase Invoices') }}</x-responsive-nav-link>
                        @endcan
                        @can('view stock transfers')
                            <x-responsive-nav-link :href="route('stock-transfers.index')" :active="request()->routeIs('stock-transfers.*')">{{ __('Stock Transfers') }}</x-responsive-nav-link>
                        @endcan
                        @can('view stock adjustments')
                            <x-responsive-nav-link :href="route('stock-adjustments.index')" :active="request()->routeIs('stock-adjustments.*')">{{ __('Stock Adjustments') }}</x-responsive-nav-link>
                        @endcan
                        @can('view cargo charges')
                            <x-responsive-nav-link :href="route('cargo-charges.index')" :active="request()->routeIs('cargo-charges.*')">{{ __('Cargo Charges') }}</x-responsive-nav-link>
                        @endcan
                        @can('view repair services')
                            <x-responsive-nav-link :href="route('repair-services.index')" :active="request()->routeIs('repair-services.*')">{{ __('Repair Services Master') }}</x-responsive-nav-link>
                        @endcan
                        @can('view repair brands')
                            <x-responsive-nav-link :href="route('repair-brands.index')" :active="request()->routeIs('repair-brands.*')">{{ __('Repair Brands & Catalog') }}</x-responsive-nav-link>
                        @endcan
                    </div>
                </div>
            @endcanany

            <!-- Accordion Section: Finance -->
            @canany(['view chart of accounts', 'view payments', 'view cheques', 'view expenses', 'view account transfers'])
                <div class="border-t border-gray-100 dark:border-gray-700/80">
                    <button @click="toggle('finance')" type="button"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-[#252ebf] dark:text-blue-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <span>{{ __('Finance & Accounts') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="activeSection === 'finance' ? 'rotate-180 text-[#252ebf]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>
                    <div x-show="activeSection === 'finance'" x-cloak class="px-3 pb-2 space-y-1 bg-gray-50/40 dark:bg-gray-900/30">
                        @can('view chart of accounts')
                            <x-responsive-nav-link :href="route('chart-of-accounts.index')" :active="request()->routeIs('chart-of-accounts.*')">{{ __('Chart of Accounts') }}</x-responsive-nav-link>
                        @endcan
                        @can('view payments')
                            <x-responsive-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')">{{ __('Payment Vouchers') }}</x-responsive-nav-link>
                        @endcan
                        @can('view cheques')
                            <x-responsive-nav-link :href="route('cheques.index')" :active="request()->routeIs('cheques.*')">{{ __('Cheques / PDCs Management') }}</x-responsive-nav-link>
                        @endcan
                        @can('view expenses')
                            <x-responsive-nav-link :href="route('expenses.index')" :active="request()->routeIs('expenses.*')">{{ __('Expenses') }}</x-responsive-nav-link>
                        @endcan
                        @can('view account transfers')
                            <x-responsive-nav-link :href="route('account-transfers.index')" :active="request()->routeIs('account-transfers.*')">{{ __('Account Transfers') }}</x-responsive-nav-link>
                        @endcan
                    </div>
                </div>
            @endcanany

            <!-- Accordion Section: Masters -->
            @canany(['view units', 'view categories', 'view brands', 'view warehouses', 'view products', 'print barcodes', 'view opening stocks', 'view parties'])
                <div class="border-t border-gray-100 dark:border-gray-700/80">
                    <button @click="toggle('masters')" type="button"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </div>
                            <span>{{ __('Masters & Catalog') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="activeSection === 'masters' ? 'rotate-180 text-[#252ebf]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>
                    <div x-show="activeSection === 'masters'" x-cloak class="px-3 pb-2 space-y-1 bg-gray-50/40 dark:bg-gray-900/30">
                        @can('view products')
                            <x-responsive-nav-link :href="route('products.index')" :active="request()->routeIs('products.index')">{{ __('Products Catalog') }}</x-responsive-nav-link>
                            <x-responsive-nav-link :href="route('products.bulk-create')" :active="request()->routeIs('products.bulk-create')">{{ __('Bulk Product Entry (Excel)') }}</x-responsive-nav-link>
                        @endcan
                        @can('print barcodes')
                            <x-responsive-nav-link :href="route('products.print-labels')" :active="request()->routeIs('products.print-labels')">{{ __('Print Barcodes') }}</x-responsive-nav-link>
                        @endcan
                        @can('view categories')
                            <x-responsive-nav-link :href="route('categories.index')" :active="request()->routeIs('categories.*')">{{ __('Categories') }}</x-responsive-nav-link>
                        @endcan
                        @can('view brands')
                            <x-responsive-nav-link :href="route('brands.index')" :active="request()->routeIs('brands.*')">{{ __('Brands') }}</x-responsive-nav-link>
                        @endcan
                        @can('view units')
                            <x-responsive-nav-link :href="route('units.index')" :active="request()->routeIs('units.*')">{{ __('Units') }}</x-responsive-nav-link>
                        @endcan
                        @can('view warehouses')
                            <x-responsive-nav-link :href="route('warehouses.index')" :active="request()->routeIs('warehouses.*')">{{ __('Warehouses') }}</x-responsive-nav-link>
                        @endcan
                        @can('view parties')
                            <x-responsive-nav-link :href="route('parties.index')" :active="request()->routeIs('parties.*')">{{ __('Parties') }}</x-responsive-nav-link>
                        @endcan
                        @canany(['view sales', 'manage users', 'view parties'])
                            <x-responsive-nav-link :href="route('salesmen.index')" :active="request()->routeIs('salesmen.*')">{{ __('Salesmen') }}</x-responsive-nav-link>
                        @endcanany
                        @can('view opening stocks')
                            <x-responsive-nav-link :href="route('opening-stocks.index')" :active="request()->routeIs('opening-stocks.*')">{{ __('Opening Stock') }}</x-responsive-nav-link>
                        @endcan
                    </div>
                </div>
            @endcanany

            <!-- Accordion Section: Reports -->
            @canany(['view account ledger', 'view party ledger', 'view trial balance', 'view profit loss', 'view balance sheet', 'view dead stock', 'view products summary', 'view stock alert', 'view aging report', 'view daily collection report', 'view expense report', 'view sales analysis report', 'view salesman performance report', 'view returns summary', 'view cargo charges report', 'view activity logs'])
                <div class="border-t border-gray-100 dark:border-gray-700/80">
                    <button @click="toggle('reports')" type="button"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <span>{{ __('Reports & Analytics') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="activeSection === 'reports' ? 'rotate-180 text-[#252ebf]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>
                    <div x-show="activeSection === 'reports'" x-cloak class="px-3 pb-2 space-y-1 bg-gray-50/40 dark:bg-gray-900/30">
                        @can('view account ledger')
                            <x-responsive-nav-link :href="route('reports.account-ledger')" :active="request()->routeIs('reports.account-ledger')">{{ __('Account Ledger') }}</x-responsive-nav-link>
                        @endcan
                        @can('view party ledger')
                            <x-responsive-nav-link :href="route('reports.party-ledger')" :active="request()->routeIs('reports.party-ledger')">{{ __('Party Ledger') }}</x-responsive-nav-link>
                        @endcan
                        @can('view trial balance')
                            <x-responsive-nav-link :href="route('reports.trial-balance')" :active="request()->routeIs('reports.trial-balance')">{{ __('Trial Balance') }}</x-responsive-nav-link>
                        @endcan
                        @can('view profit loss')
                            <x-responsive-nav-link :href="route('reports.profit-loss')" :active="request()->routeIs('reports.profit-loss')">{{ __('Profit & Loss') }}</x-responsive-nav-link>
                        @endcan
                        @can('view balance sheet')
                            <x-responsive-nav-link :href="route('reports.balance-sheet')" :active="request()->routeIs('reports.balance-sheet')">{{ __('Balance Sheet') }}</x-responsive-nav-link>
                        @endcan
                        @can('view daily collection report')
                            <x-responsive-nav-link :href="route('reports.daily-collection')" :active="request()->routeIs('reports.daily-collection')">{{ __('Daily Collection Report') }}</x-responsive-nav-link>
                        @endcan
                        @can('view sales analysis report')
                            <x-responsive-nav-link :href="route('reports.sales-analysis')" :active="request()->routeIs('reports.sales-analysis')">{{ __('Sales Analysis Report') }}</x-responsive-nav-link>
                        @endcan
                        @canany(['view salesman performance report', 'view sales analysis report'])
                            <x-responsive-nav-link :href="route('reports.salesman-performance')" :active="request()->routeIs('reports.salesman-performance')">{{ __('Salesman & Recovery Report') }}</x-responsive-nav-link>
                        @endcanany
                        @can('view products summary')
                            <x-responsive-nav-link :href="route('reports.products-summary')" :active="request()->routeIs('reports.products-summary')">{{ __('Product Ledger') }}</x-responsive-nav-link>
                        @endcan
                        @can('view stock alert')
                            <x-responsive-nav-link :href="route('reports.stock-alert')" :active="request()->routeIs('reports.stock-alert')">{{ __('Stock Alert Report') }}</x-responsive-nav-link>
                        @endcan
                        @can('view aging report')
                            <x-responsive-nav-link :href="route('reports.aging')" :active="request()->routeIs('reports.aging')">{{ __('Aging Report') }}</x-responsive-nav-link>
                        @endcan
                        @can('view dead stock')
                            <x-responsive-nav-link :href="route('reports.dead-stock')" :active="request()->routeIs('reports.dead-stock')">{{ __('Dead Stock Report') }}</x-responsive-nav-link>
                        @endcan
                        @can('view expense report')
                            <x-responsive-nav-link :href="route('reports.expenses')" :active="request()->routeIs('reports.expenses')">{{ __('Expense Report') }}</x-responsive-nav-link>
                        @endcan
                        @can('view returns summary')
                            <x-responsive-nav-link :href="route('reports.returns-summary')" :active="request()->routeIs('reports.returns-summary')">{{ __('Returns Summary') }}</x-responsive-nav-link>
                        @endcan
                        @can('view cargo charges report')
                            <x-responsive-nav-link :href="route('reports.cargo-charges')" :active="request()->routeIs('reports.cargo-charges')">{{ __('Cargo Charges Report') }}</x-responsive-nav-link>
                        @endcan
                        @canany(['view sales analysis report', 'view sales'])
                            <x-responsive-nav-link :href="route('reports.product-sales')" :active="request()->routeIs('reports.product-sales')">{{ __('Product Sales Report') }}</x-responsive-nav-link>
                            <x-responsive-nav-link :href="route('reports.customer-product-last-price')" :active="request()->routeIs('reports.customer-product-last-price')">{{ __('Customer Product Last Price') }}</x-responsive-nav-link>
                        @endcanany
                        @can('view activity logs')
                            <x-responsive-nav-link :href="route('activity-logs.index')" :active="request()->routeIs('activity-logs.*')">{{ __('Audit Logs') }}</x-responsive-nav-link>
                        @endcan
                    </div>
                </div>
            @endcanany

            <!-- Accordion Section: Access Control -->
            @canany(['manage users', 'manage roles'])
                <div class="border-t border-gray-100 dark:border-gray-700/80">
                    <button @click="toggle('access')" type="button"
                        class="w-full flex items-center justify-between px-4 py-3 text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </div>
                            <span>{{ __('Access Control') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-500 font-mono font-bold">2</span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="activeSection === 'access' ? 'rotate-180 text-[#252ebf]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>
                    <div x-show="activeSection === 'access'" x-cloak class="px-3 pb-2 space-y-1 bg-gray-50/40 dark:bg-gray-900/30">
                        @can('manage users')
                            <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">{{ __('Manage Users') }}</x-responsive-nav-link>
                        @endcan
                        @can('manage roles')
                            <x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">{{ __('Manage Roles') }}</x-responsive-nav-link>
                        @endcan
                        @canany(['manage settings', 'manage users', 'access ai assistant'])
                            <x-responsive-nav-link :href="route('mcp-tokens.index')" :active="request()->routeIs('mcp-tokens.*')">{{ __('MCP / AI Connectors') }}</x-responsive-nav-link>
                        @endcanany
                    </div>
                </div>
            @endcanany

            <!-- Mobile Offline Sync Status Bar -->
            @if (config('app.offline_mode_enabled', false))
            @canany(['access offline mode', 'create sales', 'create pos sale', 'create payments'])
            <div x-data="{
                isOnline: navigator.onLine,
                isSyncing: false,
                pendingCount: 0,
                init() {
                    const sync = () => {
                        if (window.OfflineSync) {
                            this.isOnline = window.OfflineSync.isOnline;
                            this.isSyncing = window.OfflineSync.isSyncing;
                            this.pendingCount = window.OfflineSync.getPendingCount();
                        }
                    };
                    sync();
                    window.addEventListener('offline-status-changed', sync);
                    window.addEventListener('offline-sync-completed', sync);
                }
            }" class="p-3 m-2 rounded-2xl bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full shrink-0"
                            :class="isSyncing ? 'bg-blue-500 animate-ping' : (isOnline ? (pendingCount > 0 ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500') : 'bg-red-500 animate-ping')"></span>
                        <span class="font-bold text-gray-800 dark:text-gray-200 text-xs truncate"
                            x-text="isSyncing ? 'Synchronizing...' : (isOnline ? (pendingCount > 0 ? 'Online — ' + pendingCount + ' Pending' : 'System Online') : 'Offline Mode' + (pendingCount > 0 ? ' (' + pendingCount + ' Queued)' : ''))"></span>
                    </div>
                    <button type="button" @click="if (window.OfflineSync) window.OfflineSync.checkConnection(true);"
                        :disabled="isSyncing || (isOnline && pendingCount === 0)"
                        class="px-3 py-1.5 text-[11px] font-bold text-white rounded-xl transition shadow-xs flex items-center gap-1 cursor-pointer shrink-0 disabled:opacity-40"
                        :class="!isOnline ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-emerald-600 hover:bg-emerald-700'">
                        <svg class="w-3.5 h-3.5" :class="isSyncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span x-text="isSyncing ? 'Syncing' : (!isOnline ? 'Retry' : 'Sync')"></span>
                    </button>
                </div>
            </div>
            @endcan
            @endif

            <!-- Profile & Settings (Mobile Bottom) -->
            <div class="p-2 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')" class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>{{ __('Profile Settings') }}</span>
                </x-responsive-nav-link>

                @canany(['view settings', 'manage settings'])
                <x-responsive-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')" class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ __('App Settings') }}</span>
                </x-responsive-nav-link>
                @endcanany

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}" onsubmit="if (window.OfflineSync) { window.OfflineSync.clearOfflineCacheOnLogout(); }">
                    @csrf
                    <button type="submit"
                        class="w-full text-start px-3.5 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition flex items-center gap-2.5 cursor-pointer">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>{{ __('Log Out') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
