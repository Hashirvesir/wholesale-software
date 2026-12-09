<x-app-layout>
    <div class="py-4 sm:py-8 lg:py-12" x-data="paymentForm()">
        <div class="max-w-5xl mx-auto px-2 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl rounded-xl sm:rounded-2xl border border-gray-200 dark:border-gray-700">
                <div class="p-3.5 sm:p-6 md:p-8 text-gray-900 dark:text-gray-100">

                    <!-- Header -->
                    <div class="flex justify-between items-center mb-4 sm:mb-6 border-b dark:border-gray-700 pb-3 sm:pb-4">
                        <div>
                            <h3 class="text-base sm:text-xl font-black text-gray-800 dark:text-gray-100 tracking-wide uppercase flex items-center gap-2">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span>{{ __('Record Payment Voucher') }}</span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Record incoming customer collections or outgoing supplier/expense disbursements.</p>
                        </div>
                        <a href="{{ route('payments.index') }}"
                            class="px-3.5 py-1.5 rounded-xl border border-gray-300 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            Back to List
                        </a>
                    </div>

                    <!-- Errors -->
                    @if ($errors->any())
                        <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 text-red-700 dark:text-red-300 rounded-r-xl">
                            <ul class="list-disc list-inside text-xs font-bold space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 text-red-700 dark:text-red-300 rounded-r-xl font-bold text-xs">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form action="{{ route('payments.store') }}" method="POST" @submit.prevent="submitForm">
                        @csrf

                        <!-- Top Row: Payment Type Selection & Direct Toggle -->
                        <div class="mb-6 p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-700 space-y-4">
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                                    Transaction Direction / Type *
                                </label>
                                <div class="grid grid-cols-2 gap-4">
                                    <label class="cursor-pointer relative">
                                        <input type="radio" name="payment_type" value="received" x-model="type" @change="fetchPendingInvoices()" class="sr-only">
                                        <div class="p-3.5 text-center rounded-xl border-2 transition flex items-center justify-center gap-2"
                                            :class="type === 'received' ?
                                                'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-black shadow-sm' :
                                                'border-gray-200 dark:border-gray-700 text-gray-400 hover:border-gray-300'">
                                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                            </svg>
                                            <span class="text-xs uppercase tracking-wider">Payment Received (Inflow / Deposit)</span>
                                        </div>
                                    </label>

                                    <label class="cursor-pointer relative">
                                        <input type="radio" name="payment_type" value="paid" x-model="type" @change="fetchPendingInvoices()" class="sr-only">
                                        <div class="p-3.5 text-center rounded-xl border-2 transition flex items-center justify-center gap-2"
                                            :class="type === 'paid' ?
                                                'border-rose-500 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 font-black shadow-sm' :
                                                'border-gray-200 dark:border-gray-700 text-gray-400 hover:border-gray-300'">
                                            <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                                            </svg>
                                            <span class="text-xs uppercase tracking-wider">Payment Paid (Outflow / Expense)</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Direct Account Payment Toggle -->
                            <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                        <span>Direct Account Payment (No Customer / Vendor Required)</span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        Enable this if you received or paid money directly into Cash/Bank account without selecting any party. It will directly post into the Account Ledger.
                                    </p>
                                </div>

                                <label class="inline-flex items-center cursor-pointer select-none shrink-0">
                                    <input type="checkbox" x-model="isDirectPayment" @change="toggleDirectPayment()" class="sr-only peer">
                                    <input type="hidden" name="is_direct_payment" :value="isDirectPayment ? '1' : '0'">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-600"></div>
                                    <span class="ml-2.5 text-xs font-black uppercase tracking-wider" :class="isDirectPayment ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'" x-text="isDirectPayment ? 'Enabled' : 'Disabled'"></span>
                                </label>
                            </div>
                        </div>

                        <!-- Basic Info Form Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                            <!-- Party Search (Hidden if isDirectPayment) -->
                            <div class="relative md:col-span-2" x-show="!isDirectPayment" @click.away="partySearchOpen = false">
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Party (Customer / Vendor / Cargo) *
                                </label>
                                <div class="relative">
                                    <input type="text" x-model="partySearch" @focus="partySearchOpen = true"
                                        @input="partySearchOpen = true; party_id = ''; highlightedPartyIndex = -1"
                                        @keydown="handlePartySearchKey($event)"
                                        class="w-full text-xs font-bold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm pl-9"
                                        :class="{ 'border-rose-500 ring-1 ring-rose-500': errors.party_id }"
                                        placeholder="Search customer, vendor, or cargo agent..." autocomplete="off">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                </div>
                                <input type="hidden" name="party_id" :value="isDirectPayment ? '' : party_id">

                                <!-- Party Dropdown Results -->
                                <div x-show="partySearchOpen && getFilteredParties().length > 0" x-cloak
                                    class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-h-56 overflow-y-auto divide-y dark:divide-gray-700 border border-gray-200 dark:border-gray-700">
                                    <template x-for="(party, index) in getFilteredParties()" :key="party.id">
                                        <div @click="selectParty(party)"
                                            class="p-2.5 cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-950/40 flex justify-between items-center text-xs transition"
                                            :class="highlightedPartyIndex === index ? 'bg-primary-50 dark:bg-primary-950/40' : ''">
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="font-bold uppercase text-gray-900 dark:text-gray-100" x-text="party.name"></span>
                                                    <span class="text-[9px] px-1.5 py-0.2 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 uppercase font-black" x-text="party.type"></span>
                                                </div>
                                                <span class="text-gray-500 text-[10px] block" x-text="party.phone || 'No Phone'"></span>
                                            </div>
                                            <span class="font-black text-xs" :class="party.balance >= 0 ? 'text-red-500' : 'text-emerald-500'">
                                                {{ $settings->currency_symbol ?? 'Rs' }} <span x-text="Math.abs(party.balance).toLocaleString()"></span>
                                                <span x-text="party.balance >= 0 ? '(Due)' : '(Adv)'" class="text-[10px]"></span>
                                            </span>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="party_id">
                                    <div class="mt-1 text-[11px] font-bold text-gray-500">
                                        Current Ledger Balance:
                                        <span :class="selectedPartyBalance >= 0 ? 'text-red-500' : 'text-emerald-500'">
                                            {{ $settings->currency_symbol ?? 'Rs' }} <span x-text="Math.abs(selectedPartyBalance).toLocaleString()"></span>
                                            <span x-text="selectedPartyBalance >= 0 ? '(Receivable / Due)' : '(Advance / Payable)'"></span>
                                        </span>
                                    </div>
                                </template>
                            </div>

                            <!-- Direct Account Notice (Shown when isDirectPayment) -->
                            <div class="md:col-span-2 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-start gap-3" x-show="isDirectPayment" x-cloak>
                                <div class="p-2 rounded-lg bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300 shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-xs font-black uppercase text-emerald-800 dark:text-emerald-200">
                                        Direct Account Payment Active
                                    </div>
                                    <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                                        No customer or supplier selection required. Select your Cash or Bank account and enter the amount. This entry will be credited/debited straight to the Account Ledger.
                                    </p>
                                </div>
                            </div>

                            <!-- Transaction Date -->
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Transaction Date *
                                </label>
                                <input type="date" name="date" x-model="date" min="2020-01-01" max="{{ date('Y-m-d') }}" required
                                    class="w-full text-xs font-bold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm" />
                            </div>
                        </div>

                        <!-- Row 2: Account, Warehouse, Amount -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                            <!-- Account Search (Cash/Bank) -->
                            <div class="relative" @click.away="accountSearchOpen = false">
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Account (Cash / Bank) *
                                </label>
                                <div class="relative">
                                    <input type="text" x-model="accountSearch" @focus="accountSearchOpen = true"
                                        @input="accountSearchOpen = true; from_account_id = ''; highlightedAccountIndex = -1"
                                        @keydown="handleAccountSearchKey($event)"
                                        class="w-full text-xs font-bold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm pl-9"
                                        :class="{ 'border-rose-500 ring-1 ring-rose-500': errors.from_account_id }"
                                        placeholder="Search Cash or Bank..." autocomplete="off" required>
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                        </svg>
                                    </div>
                                </div>
                                <input type="hidden" name="from_account_id" :value="from_account_id">

                                <div x-show="accountSearchOpen && getFilteredAccounts().length > 0" x-cloak
                                    class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-h-52 overflow-y-auto divide-y dark:divide-gray-700 border border-gray-200 dark:border-gray-700">
                                    <template x-for="(account, index) in getFilteredAccounts()" :key="account.id">
                                        <div @click="selectAccount(account)"
                                            class="p-2.5 cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-950/40 flex justify-between items-center text-xs transition"
                                            :class="highlightedAccountIndex === index ? 'bg-primary-50 dark:bg-primary-950/40' : ''">
                                            <span class="font-bold uppercase text-gray-900 dark:text-gray-100" x-text="account.name"></span>
                                            <span class="text-[10px] text-gray-400 uppercase font-black" x-text="account.type"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Shop / Warehouse -->
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Shop / Warehouse *
                                </label>
                                <select name="warehouse_id" id="warehouse_id" required
                                    class="w-full text-xs font-bold rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm">
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ (old('warehouse_id', $settings->shop_warehouse_id ?? '') == $warehouse->id) ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Amount -->
                            <div>
                                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                    Amount ({{ $settings->currency_symbol ?? 'Rs' }}) *
                                </label>
                                <input type="number" step="0.01" min="0.01" name="amount" x-model.number="amount" @input="onAmountChange()" required
                                    class="w-full text-xs font-black rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm font-mono"
                                    :class="{ 'border-rose-500 ring-1 ring-rose-500': errors.amount }"
                                    placeholder="0.00" />
                            </div>
                        </div>

                        <!-- Pending Invoices / Repairs Settle Card -->
                        <div x-show="!isDirectPayment && party_id && pendingInvoices.length > 0" x-cloak class="mb-6 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
                            <div class="p-4 bg-gray-50 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-300 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                        <span>Pending Dues / Bills to Settle</span>
                                    </h4>
                                    <p class="text-[11px] text-gray-500 mt-0.5">Payment will automatically deduct from these unpaid invoices in FIFO order, or you can adjust custom amounts below.</p>
                                </div>
                                <div class="text-xs font-bold text-gray-600 dark:text-gray-300">
                                    Total Outstanding: <span class="text-rose-600 font-black">{{ $settings->currency_symbol ?? 'Rs' }} <span x-text="totalOutstanding.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-[10px] uppercase font-black tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                        <tr>
                                            <th class="px-4 py-2.5">Bill Type</th>
                                            <th class="px-4 py-2.5">Invoice / Order #</th>
                                            <th class="px-4 py-2.5">Date</th>
                                            <th class="px-4 py-2.5 text-right">Total Bill</th>
                                            <th class="px-4 py-2.5 text-right">Already Paid</th>
                                            <th class="px-4 py-2.5 text-right">Remaining Due</th>
                                            <th class="px-4 py-2.5 text-right w-36">Settle Now ({{ $settings->currency_symbol ?? 'Rs' }})</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 font-medium">
                                        <template x-for="(inv, idx) in pendingInvoices" :key="inv.type + '-' + inv.id">
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-900/30">
                                                <td class="px-4 py-3">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                                        :class="inv.type === 'repair' ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' : (inv.type === 'sale' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300')"
                                                        x-text="inv.type_label">
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 font-bold text-gray-900 dark:text-gray-100" x-text="inv.reference_no"></td>
                                                <td class="px-4 py-3 text-gray-500" x-text="inv.date"></td>
                                                <td class="px-4 py-3 text-right" x-text="Number(inv.total_amount).toFixed(2)"></td>
                                                <td class="px-4 py-3 text-right text-emerald-600" x-text="Number(inv.paid_amount).toFixed(2)"></td>
                                                <td class="px-4 py-3 text-right font-black text-rose-600" x-text="Number(inv.balance_amount).toFixed(2)"></td>
                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0" :max="inv.balance_amount"
                                                        :name="'allocations[' + inv.type + '][' + inv.id + ']'"
                                                        x-model.number="inv.allocated"
                                                        @input="onManualAllocationChange()"
                                                        class="w-32 text-right text-xs font-black rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-emerald-500 focus:ring-emerald-500 py-1 font-mono text-emerald-600 dark:text-emerald-400">
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Remarks / Narration -->
                        <div class="mb-6">
                            <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
                                Note / Narration (Check #, Slip #, Online Reference)
                            </label>
                            <input type="text" name="note" x-model="note"
                                class="w-full text-xs font-medium rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 focus:border-primary-500 focus:ring-primary-500 shadow-sm"
                                placeholder="e.g. Received via Meezan Bank Online Transfer #123456" />
                        </div>

                        <!-- Payment Summary Banner & Submit -->
                        <div class="bg-gray-50 dark:bg-gray-900/40 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 flex flex-col md:flex-row justify-between items-center gap-6">
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Voucher Summary
                                </h4>
                                <div class="text-3xl font-black font-mono text-primary-600 dark:text-primary-400">
                                    {{ $settings->currency_symbol ?? 'Rs' }}
                                    <span x-text="amount ? Number(amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '0.00'"></span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1" x-show="from_account_id">
                                    Recording <span class="font-bold uppercase" :class="type === 'received' ? 'text-emerald-600' : 'text-rose-600'" x-text="type"></span>
                                    <template x-if="isDirectPayment">
                                        <span>direct payment via <span class="font-bold text-gray-900 dark:text-gray-100" x-text="accountSearch"></span></span>
                                    </template>
                                    <template x-if="!isDirectPayment && party_id">
                                        <span><span x-text="type === 'received' ? 'from' : 'to'"></span> <span class="font-bold text-gray-900 dark:text-gray-100" x-text="partySearch"></span> via <span class="font-bold text-gray-900 dark:text-gray-100" x-text="accountSearch"></span></span>
                                    </template>
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                <a href="{{ route('payments.index') }}"
                                    class="px-5 py-2.5 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                    Cancel
                                </a>
                                <button type="submit" :disabled="submitting"
                                    class="px-8 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-lg flex items-center gap-2">
                                    <svg x-show="submitting" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span>Save Payment Voucher</span>
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function paymentForm() {
            return {
                submitting: false,
                isDirectPayment: false,
                parties: @json($parties),
                accounts: @json($accounts),
                partySearch: '',
                accountSearch: '',
                partySearchOpen: false,
                accountSearchOpen: false,
                party_id: '',
                selectedPartyBalance: 0,
                from_account_id: '',
                amount: 0,
                type: 'received',
                date: new Date().toISOString().split('T')[0],
                note: '',
                highlightedPartyIndex: -1,
                highlightedAccountIndex: -1,
                pendingInvoices: [],
                loadingInvoices: false,
                isManualAllocation: false,
                errors: {
                    party_id: false,
                    from_account_id: false,
                    amount: false
                },

                init() {
                    const syncFromMaster = (onlyIfOfflineOrEmpty = true) => {
                        if (!window.OFFLINE_MODE_ENABLED) return;
                        try {
                            const isOffline = window.OFFLINE_MODE_ENABLED && (!navigator.onLine || (window.OfflineSync && !window.OfflineSync.isOnline));
                            if (onlyIfOfflineOrEmpty && !isOffline && this.parties.length > 0 && this.accounts.length > 0) {
                                return;
                            }
                            const raw = localStorage.getItem('invenco_offline_master_data');
                            const master = raw ? JSON.parse(raw) : (window.OfflineSync?.masterData || null);
                            if (master) {
                                if (Array.isArray(master.parties) && master.parties.length > 0) {
                                    this.parties = master.parties;
                                } else if (Array.isArray(master.customers) && master.customers.length > 0) {
                                    this.parties = master.customers.map(c => ({
                                        id: c.id,
                                        name: c.name,
                                        type: c.type || 'customer',
                                        balance: parseFloat(c.current_balance || 0)
                                    }));
                                }
                                if (Array.isArray(master.payment_accounts) && master.payment_accounts.length > 0) {
                                    this.accounts = master.payment_accounts.map(a => ({
                                        id: a.id,
                                        name: a.name,
                                        type: a.type || 'Asset'
                                    }));
                                }
                            }
                        } catch (err) {}
                    };

                    syncFromMaster(true);
                    window.addEventListener('offline-sync-completed', () => syncFromMaster(false));
                    window.addEventListener('offline-status-changed', () => {
                        if (window.OFFLINE_MODE_ENABLED && (!navigator.onLine || (window.OfflineSync && !window.OfflineSync.isOnline))) {
                            syncFromMaster(true);
                        }
                    });
                },

                toggleDirectPayment() {
                    if (this.isDirectPayment) {
                        this.party_id = '';
                        this.partySearch = '';
                        this.selectedPartyBalance = 0;
                        this.pendingInvoices = [];
                        this.errors.party_id = false;
                    }
                },

                get totalOutstanding() {
                    return this.pendingInvoices.reduce((sum, inv) => sum + (parseFloat(inv.balance_amount) || 0), 0);
                },

                async fetchPendingInvoices() {
                    if (!this.party_id || (window.OFFLINE_MODE_ENABLED && (!navigator.onLine || (window.OfflineSync && !window.OfflineSync.isOnline)))) {
                        this.pendingInvoices = [];
                        return;
                    }
                    this.loadingInvoices = true;
                    try {
                        const res = await fetch(`{{ route('payments.party-pending-invoices') }}?party_id=${this.party_id}&payment_type=${this.type}`);
                        const data = await res.json();
                        this.pendingInvoices = (data.invoices || []).map(inv => ({
                            ...inv,
                            allocated: 0
                        }));
                        this.autoDistribute();
                    } catch (err) {
                        console.error('Failed to load pending invoices:', err);
                    } finally {
                        this.loadingInvoices = false;
                    }
                },

                autoDistribute() {
                    let remaining = parseFloat(this.amount) || 0;
                    this.pendingInvoices.forEach(inv => {
                        const due = parseFloat(inv.balance_amount) || 0;
                        if (remaining > 0) {
                            const alloc = Math.min(remaining, due);
                            inv.allocated = Math.round(alloc * 100) / 100;
                            remaining -= alloc;
                        } else {
                            inv.allocated = 0;
                        }
                    });
                },

                onAmountChange() {
                    this.isManualAllocation = false;
                    this.autoDistribute();
                },

                onManualAllocationChange() {
                    this.isManualAllocation = true;
                },

                getFilteredParties() {
                    if (!this.partySearch) return this.parties.slice(0, 10);
                    const search = this.partySearch.toLowerCase();
                    return this.parties.filter(p => p.name.toLowerCase().includes(search)).slice(0, 10);
                },

                getFilteredAccounts() {
                    if (!this.accountSearch) return this.accounts.slice(0, 10);
                    const search = this.accountSearch.toLowerCase();
                    return this.accounts.filter(a => a.name.toLowerCase().includes(search)).slice(0, 10);
                },

                handlePartySearchKey(e) {
                    const items = this.getFilteredParties();
                    if (items.length === 0) return;
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        this.highlightedPartyIndex = (this.highlightedPartyIndex + 1) % items.length;
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        this.highlightedPartyIndex = (this.highlightedPartyIndex - 1 + items.length) % items.length;
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (this.highlightedPartyIndex >= 0) this.selectParty(items[this.highlightedPartyIndex]);
                    } else if (e.key === 'Escape' || e.key === 'Tab') {
                        this.partySearchOpen = false;
                    }
                },

                handleAccountSearchKey(e) {
                    const items = this.getFilteredAccounts();
                    if (items.length === 0) return;
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        this.highlightedAccountIndex = (this.highlightedAccountIndex + 1) % items.length;
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        this.highlightedAccountIndex = (this.highlightedAccountIndex - 1 + items.length) % items.length;
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (this.highlightedAccountIndex >= 0) this.selectAccount(items[this.highlightedAccountIndex]);
                    } else if (e.key === 'Escape' || e.key === 'Tab') {
                        this.accountSearchOpen = false;
                    }
                },

                selectParty(p) {
                    this.party_id = p.id;
                    this.partySearch = p.name;
                    this.selectedPartyBalance = p.balance;
                    this.partySearchOpen = false;
                    this.errors.party_id = false;
                    this.highlightedPartyIndex = -1;
                    this.fetchPendingInvoices();
                },

                selectAccount(a) {
                    this.from_account_id = a.id;
                    this.accountSearch = a.name;
                    this.accountSearchOpen = false;
                    this.errors.from_account_id = false;
                    this.highlightedAccountIndex = -1;
                },

                async submitForm(e) {
                    if (this.submitting) return;
                    this.errors = {
                        party_id: !this.isDirectPayment && !this.party_id,
                        from_account_id: !this.from_account_id,
                        amount: this.amount <= 0
                    };
                    if (Object.values(this.errors).some(v => v)) {
                        alert('Please fill all required fields correctly.');
                        return;
                    }

                    // Determine true connectivity (detect mid-session Wi-Fi drop before form POST)
                    let isReallyOffline = window.OFFLINE_MODE_ENABLED && (!navigator.onLine || (window.OfflineSync && !window.OfflineSync.isOnline));
                    if (window.OFFLINE_MODE_ENABLED && !isReallyOffline) {
                        try {
                            const ctrl = new AbortController();
                            const tId = setTimeout(() => ctrl.abort(), 2000);
                            const pingRes = await fetch('/api/offline/ping?_t=' + Date.now(), {
                                method: 'GET',
                                cache: 'no-store',
                                signal: ctrl.signal
                            });
                            clearTimeout(tId);
                            if (!pingRes.ok && pingRes.status >= 500) {
                                isReallyOffline = true;
                            }
                        } catch (pingErr) {
                            isReallyOffline = true;
                        }
                    }

                    // Check if offline: Save payment in local offline queue
                    if (isReallyOffline) {
                        const offlinePayment = {
                            party_id: this.isDirectPayment ? null : this.party_id,
                            party_name: this.isDirectPayment ? 'Direct Account' : (this.partySearch || 'Party'),
                            is_direct_payment: this.isDirectPayment ? 1 : 0,
                            warehouse_id: document.querySelector('select[name="warehouse_id"]')?.value || null,
                            from_account_id: this.from_account_id,
                            amount: parseFloat(this.amount) || 0,
                            payment_type: this.type,
                            date: document.querySelector('input[name="date"]')?.value || new Date().toISOString().split('T')[0],
                            note: document.querySelector('input[name="note"]')?.value || ''
                        };

                        if (window.OfflineSync) {
                            window.OfflineSync.saveOfflinePayment(offlinePayment);
                            if (!this.isDirectPayment && this.party_id && this.type === 'received') {
                                window.OfflineSync.adjustLocalCustomerBalance(this.party_id, -(parseFloat(this.amount) || 0));
                            }
                        }

                        if (confirm('Offline Mode: Payment saved to local queue! It will sync automatically when back online.\n\nClick OK to record another payment, or Cancel to go to Payments list.')) {
                            this.amount = '';
                            if (document.querySelector('input[name="note"]')) {
                                document.querySelector('input[name="note"]').value = '';
                            }
                        } else {
                            window.location.href = '{{ route("payments.index") }}';
                        }
                        return;
                    }

                    this.submitting = true;
                    e.target.submit();
                }
            }
        }
    </script>
</x-app-layout>
