<x-app-layout>
    <div class="py-12" x-data="saleForm()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div
                class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="flex justify-between items-center mb-6 border-b dark:border-gray-700 pb-4">
                        <h3 class="text-lg font-medium text-gray-800 dark:text-gray-200">
                            {{ __('Edit Sale Invoice') }}: {{ $settings->invoice_prefix }}{{ $sale->id }}
                        </h3>
                        <div class="text-xs text-gray-500 font-bold uppercase tracking-widest italic">
                            Keyboard Shortcuts: <span class="text-primary-600">Arrows</span> to Navigate | <span
                                class="text-primary-600">Enter</span> on last field for New Row
                        </div>
                    </div>

                    <form action="{{ route('sales.update', $sale) }}" method="POST" @submit.prevent="submitForm">
                        @csrf
                        @method('PATCH')

                        <!-- Error Display -->
                        @if ($errors->any())
                            <div
                                class="mb-4 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 text-red-700 dark:text-red-400">
                                <ul class="list-disc list-inside text-sm">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div x-show="formError" x-cloak
                            class="mb-4 p-4 bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 text-red-700 dark:text-red-400 flex justify-between items-start rounded-r-lg">
                            <p class="text-sm font-bold" x-text="formError"></p>
                            <button type="button" @click="formError = ''" class="ml-4 text-red-400 hover:text-red-600 font-black text-lg leading-none">&times;</button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                            <!-- Customer -->
                            <div>
                                <x-input-label for="party_id" :value="$settings->allow_cross_party_transactions ? __('Customer / Vendor') : __('Customer')" />
                                <div class="relative" @click.away="customerOpen = false">
                                    <input type="text" x-model="customerSearch"
                                        @focus="customerOpen = true; $event.target.select()"
                                        @click="customerOpen = true; $event.target.select()"
                                        @input="customerOpen = true" @keydown="handleCustomerKey($event)"
                                        class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition"
                                        placeholder="{{ $settings->allow_cross_party_transactions ? 'Search customer or vendor...' : 'Search customer...' }}" autocomplete="off" required>

                                    <input type="hidden" name="party_id" :value="party_id">

                                    <div x-show="customerOpen && getFilteredCustomers().length > 0"
                                        class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 shadow-lg max-h-60 rounded-md py-1 text-xs ring-1 ring-black ring-opacity-5 overflow-auto border dark:border-gray-700">
                                        <template x-for="(customer, cIdx) in getFilteredCustomers()"
                                            :key="customer.id">
                                            <div @click="selectCustomer(customer)"
                                                class="cursor-pointer select-none relative py-2 pl-3 pr-9 border-b last:border-0 dark:border-gray-700 hover:bg-primary-50 dark:hover:bg-primary-900 transition"
                                                :class="customerHighlightedIndex === cIdx ?
                                                    'bg-primary-100 dark:bg-primary-900' : ''">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <span class="block truncate uppercase font-bold"
                                                            x-text="customer.name"></span>
                                                        <span class="text-gray-500 dark:text-[10px]"
                                                            x-text="customer.phone || 'No Phone'"></span>
                                                        <span class="ml-1 text-[9px] font-bold uppercase text-primary-600 dark:text-primary-400"
                                                            x-text="customer.type"></span>
                                                    </div>
                                                    <span class="font-bold whitespace-nowrap ml-2"
                                                        :class="customer.current_balance >= 0 ? 'text-red-500' :
                                                            'text-green-500'">
                                                        <span x-text="currency"></span> <span
                                                            x-text="formatNumber(Math.abs(customer.current_balance))"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <template x-if="party_id">
                                        <div class="mt-1 text-xs font-bold"
                                            :class="getCustomerBalance() >= 0 ? 'text-red-500' : 'text-green-500'">
                                            Prev. Balance: <span x-text="currency"></span> <span
                                                x-text="formatNumber(Math.abs(getCustomerBalance()))"></span>
                                            <span
                                                x-text="getCustomerBalance() >= 0 ? '(Receivable)' : '(Payable)'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Warehouse -->
                            <div>
                                <x-input-label for="warehouse_id" :value="__('Warehouse (Stock Source)')" />
                                @if (auth()->user()?->warehouse_id)
                                    <div class="mt-1 flex items-center justify-between p-2 rounded-md border border-gray-300 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200 text-sm font-bold">
                                        <span>{{ auth()->user()->warehouse->name ?? 'Assigned Shop' }}</span>
                                        <span class="text-[10px] uppercase font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2 py-0.5 rounded">Assigned Shop</span>
                                    </div>
                                    <input type="hidden" name="warehouse_id" :value="warehouse_id">
                                @else
                                    <select id="warehouse_id" name="warehouse_id" x-model="warehouse_id"
                                        class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition"
                                        required>
                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">
                                                {{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                    <template x-if="isWalkIn()">
                                        <p class="mt-1 text-[10px] font-bold text-primary-500 uppercase tracking-widest">
                                            Defaults to Shop for Walk-In Customer — change if needed</p>
                                    </template>
                                @endif
                            </div>

                            <!-- Salesman -->
                            <div>
                                <x-input-label for="salesman_id" :value="__('Salesman / Rep')" />
                                <select id="salesman_id" name="salesman_id" x-model="salesman_id"
                                    class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition">
                                    <option value="">-- No Salesman --</option>
                                    @foreach ($salesmen as $sm)
                                        <option value="{{ $sm->id }}">{{ $sm->name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[10px] text-gray-400 italic">Assigned salesman</p>
                            </div>

                            <!-- Date -->
                            <div>
                                <x-input-label for="date" :value="__('Date')" />
                                <x-text-input id="date" class="block mt-1 w-full" type="date" name="date"
                                    :value="old('date', $sale->date)" required />
                            </div>
                        </div>

                        <!-- Desktop Items Table -->
                        <div class="hidden md:block mb-6 overflow-x-auto pb-48">
                            <table
                                class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 border dark:border-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider w-1/3">
                                            Product (Name/SKU)</th>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Stock</th>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Avg Cost</th>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Qty</th>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Price (PKR)</th>
                                        <th
                                            class="px-4 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            Total</th>
                                        <th
                                            class="px-4 py-3 text-center text-xs font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider w-10">
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    <template x-for="(item, index) in items" :key="index">
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-900 transition duration-75">
                                            <td class="px-2 py-3 relative" @click.away="item.open = false">
                                                <input type="text" x-model="item.search" @focus="item.open = true"
                                                    @input="item.open = true" @keydown="handleKey($event, index, 0)"
                                                    :id="'row-' + index + '-col-0'"
                                                    class="block w-full text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 keyboard-nav"
                                                    :class="item.error ? 'border-red-500 ring-red-500' : ''"
                                                    placeholder="Search product..." autocomplete="off" required>

                                                <input type="hidden" :name="'items[' + index + '][product_id]'"
                                                    :value="item.product_id">

                                                <div x-show="item.open && getFilteredProducts(item.search).length > 0"
                                                    class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 shadow-lg max-h-40 rounded-md py-1 text-xs ring-1 ring-black ring-opacity-5 overflow-auto border dark:border-gray-700">
                                                    <template
                                                        x-for="(product, pIdx) in getFilteredProducts(item.search)"
                                                        :key="product.id">
                                                        <div @click="selectProduct(index, product)"
                                                            class="cursor-pointer select-none relative py-2 pl-3 pr-9 border-b last:border-0 dark:border-gray-700 hover:bg-primary-50 dark:hover:bg-primary-900 transition"
                                                            :class="item.highlightedIndex === pIdx ?
                                                                'bg-primary-100 dark:bg-primary-900' : ''">
                                                            <div class="flex items-center">
                                                                <div>
                                                                    <span class="block truncate uppercase font-bold"
                                                                        x-text="product.name"></span>
                                                                    <div class="flex items-center gap-2 mt-0.5">
                                                                        <span
                                                                            class="text-gray-500 dark:text-gray-400 text-[9px] font-mono tracking-tighter"
                                                                            x-text="'SKU: ' + product.sku"></span>
                                                                        <template x-if="product.barcode">
                                                                            <span
                                                                                class="text-gray-500 dark:text-gray-400 text-[9px] font-mono tracking-tighter"
                                                                                x-text="'| BAR: ' + product.barcode"></span>
                                                                        </template>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </td>
                                            <td
                                                class="px-2 py-3 text-xs font-bold"
                                                :class="isOverstock(index) ? 'text-amber-500' : 'text-indigo-600 dark:text-indigo-400'">
                                                <span x-text="getItemStock(index)"></span>
                                                <span x-show="isOverstock(index)" x-cloak
                                                    class="block text-[9px] font-black uppercase tracking-tighter">Backorder</span>
                                            </td>
                                            <td
                                                class="px-2 py-3 text-xs font-black text-rose-500 dark:text-rose-400 uppercase italic">
                                                <span x-text="currency + ' ' + getItemCost(index)"></span>
                                            </td>
                                            <td class="px-2 py-3">
                                                <input type="number" x-model.number="item.qty"
                                                    :name="'items[' + index + '][qty]'"
                                                    @keydown="handleKey($event, index, 1)"
                                                    :id="'row-' + index + '-col-1'"
                                                    class="block w-full text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 keyboard-nav"
                                                    required step="0.01" min="0.01"
                                                    @input="validateNumber(item, 'qty')">
                                            </td>
                                            <td class="px-2 py-3">
                                                <input type="number" x-model.number="item.price"
                                                    :name="'items[' + index + '][price]'"
                                                    @keydown="handleKey($event, index, 2)"
                                                    :id="'row-' + index + '-col-2'"
                                                    class="block w-full text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:ring-primary-500 focus:border-primary-500 keyboard-nav"
                                                    required step="0.01" min="0"
                                                    @input="validateNumber(item, 'price')">
                                                <template x-if="item.lastPrice && item.lastPrice.found">
                                                    <div class="mt-1 flex items-center">
                                                        <button type="button" @click="applyLastPrice(index)"
                                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700/80 hover:bg-amber-100 dark:hover:bg-amber-900/60 px-1.5 py-0.5 rounded transition shadow-xs"
                                                            :title="'Last sold: ' + currency + ' ' + formatNumber(item.lastPrice.price) + ' on ' + item.lastPrice.date + ' (Inv #' + item.lastPrice.invoice_formatted + ')'">
                                                            <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                            <span>Last: <strong x-text="currency + ' ' + formatNumber(item.lastPrice.price)"></strong> (<span x-text="item.lastPrice.date"></span>)</span>
                                                            <span class="underline font-black text-amber-800 dark:text-amber-200 ml-0.5">Use</span>
                                                        </button>
                                                    </div>
                                                </template>
                                            </td>
                                            <td
                                                class="px-4 py-3 text-xs font-bold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                                <span class="text-[10px] text-gray-400" x-text="currency"></span>
                                                <span x-text="formatNumber(item.qty * item.price)"></span>
                                            </td>
                                            <td class="px-2 py-3 text-center">
                                                <button type="button" @click="removeItem(index)"
                                                    class="text-red-500 hover:text-red-700 transition transform hover:scale-110">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div class="mt-4">
                                <button type="button" @click="addItem"
                                    class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-primary-600 text-primary-600 rounded-xl hover:bg-primary-600 hover:text-white transition shadow-sm text-xs font-black uppercase tracking-widest">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                            d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    Add New Product
                                </button>
                            </div>
                        </div>

                        <!-- Mobile Items Cards View (Touch & Phone Friendly) -->
                        <div class="block md:hidden space-y-3 mb-6">
                            <template x-for="(item, index) in items" :key="index">
                                <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-3 relative">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-black uppercase text-primary-600 dark:text-primary-400 font-mono tracking-wider">
                                            Item #<span x-text="index + 1"></span>
                                        </span>
                                        <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                            class="p-1 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>

                                    <!-- Product Search -->
                                    <div class="relative" @click.away="item.open = false">
                                        <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1">Product *</label>
                                        <input type="text" x-model="item.search" @focus="item.open = true"
                                            @input="item.open = true"
                                            class="block w-full text-xs font-bold border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-xl shadow-sm focus:ring-primary-500 focus:border-primary-500"
                                            placeholder="Search product..." autocomplete="off">

                                        <div x-show="item.open && getFilteredProducts(item.search).length > 0"
                                            class="absolute z-50 mt-1 w-full bg-white dark:bg-gray-800 shadow-2xl max-h-48 rounded-xl py-1 text-xs ring-1 ring-black ring-opacity-5 overflow-auto border dark:border-gray-700">
                                            <template x-for="(product, pIdx) in getFilteredProducts(item.search)" :key="product.id">
                                                <div @click="selectProduct(index, product)"
                                                    class="cursor-pointer py-2 px-3 border-b last:border-0 dark:border-gray-700 hover:bg-primary-50 dark:hover:bg-primary-950/40 transition">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-gray-900 dark:text-gray-100" x-text="product.name"></span>
                                                        <span class="text-[10px] font-mono text-indigo-500" x-text="'Stock: ' + (product.warehouse_stocks && product.warehouse_stocks[warehouse_id] ? product.warehouse_stocks[warehouse_id] : 0)"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Stock & Cost Preview -->
                                    <div class="flex items-center justify-between text-xs px-2.5 py-1 bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700/60">
                                        <span class="text-gray-400">Stock: <strong class="text-indigo-600 dark:text-indigo-400" x-text="getItemStock(index)"></strong></span>
                                        <span class="text-rose-500 font-mono text-[11px]">Cost: <span x-text="currency + ' ' + getItemCost(index)"></span></span>
                                    </div>

                                    <!-- Qty & Price -->
                                    <div class="grid grid-cols-3 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-wider mb-1">Qty</label>
                                            <input type="number" x-model.number="item.qty" inputmode="decimal"
                                                class="block w-full text-xs font-bold border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-xl"
                                                step="0.01" min="0.01" required>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-wider mb-1">Price</label>
                                            <input type="number" x-model.number="item.price" inputmode="decimal"
                                                class="block w-full text-xs font-bold border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 rounded-xl"
                                                step="0.01" min="0" required>
                                            <template x-if="item.lastPrice && item.lastPrice.found">
                                                <div class="mt-1">
                                                    <button type="button" @click="applyLastPrice(index)"
                                                        class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700/80 px-1.5 py-0.5 rounded">
                                                        <span>Last: <strong x-text="currency + ' ' + formatNumber(item.lastPrice.price)"></strong></span>
                                                        <span class="underline font-black ml-0.5">Use</span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="text-right">
                                            <span class="block text-[10px] font-black uppercase text-gray-400 tracking-wider mb-1">Total</span>
                                            <span class="text-xs font-black font-mono text-gray-900 dark:text-gray-100 block pt-2"
                                                x-text="currency + ' ' + formatNumber(item.qty * item.price)"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <button type="button" @click="addItem"
                                class="w-full py-2.5 bg-primary-50 dark:bg-primary-950/40 text-primary-600 dark:text-primary-400 border border-primary-300 dark:border-primary-800 rounded-xl text-xs font-black uppercase tracking-wider flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                + Add Another Product
                            </button>
                        </div>

                        <!-- Notes, Payment and Grand Total -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-t dark:border-gray-700 pt-6">
                            <div class="space-y-6">
                                <div>
                                    <x-input-label for="note" :value="__('Invoice Note (Optional)')" />
                                    <textarea id="note" name="note" rows="3"
                                        class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition duration-150">{{ $sale->note }}</textarea>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between">
                                        <x-input-label
                                            :value="__('Payment (Optional, split across accounts)')" />
                                    </div>
                                    <template x-if="preservedPaidAmount > 0">
                                        <p class="mt-1 rounded-lg border border-indigo-100 bg-indigo-50 px-3 py-2 text-[10px] font-bold text-indigo-700 dark:border-indigo-900/60 dark:bg-indigo-950/40 dark:text-indigo-300">
                                            Previously applied payments / advance:
                                            <span x-text="currency + ' ' + formatNumber(preservedPaidAmount)"></span>
                                            <span class="font-medium">(preserved when saving)</span>
                                        </p>
                                    </template>
                                    <template x-if="isWalkIn()">
                                        <p class="mt-1 text-[10px] font-bold text-primary-500 uppercase tracking-widest">
                                            Walk-In Customer: total payment must cover the full amount, no credit allowed</p>
                                    </template>
                                    <template x-for="(payment, pIdx) in payments" :key="pIdx">
                                        <div class="flex gap-2 mt-2 items-center">
                                            <select :name="'payments[' + pIdx + '][account_id]'"
                                                x-model="payment.account_id"
                                                class="block w-1/2 text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition"
                                                :required="payment.amount > 0">
                                                <option value="">-- Account --</option>
                                                @foreach ($paymentAccounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                                @endforeach
                                            </select>
                                            <input type="number" :name="'payments[' + pIdx + '][amount]'"
                                                x-model.number="payment.amount" step="0.01" min="0"
                                                placeholder="0.00"
                                                class="block w-1/2 text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary-500 dark:focus:border-primary-600 focus:ring-primary-500 dark:focus:ring-primary-600 rounded-md shadow-sm transition">
                                            <button type="button" @click="removePayment(pIdx)"
                                                x-show="payments.length > 1"
                                                class="text-red-500 hover:text-red-700 transition transform hover:scale-110 shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                    </path>
                                                </svg>
                                            </button>
                                        </div>
                                    </template>
                                    <button type="button" @click="addPayment"
                                        class="mt-2 inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-primary-600 text-primary-600 rounded-lg hover:bg-primary-600 hover:text-white transition shadow-sm text-[10px] font-black uppercase tracking-widest">
                                        + Add Payment Method
                                    </button>
                                </div>
                                <div>
                                    <x-input-label for="discount_amount" :value="__('Discount (Flat)')" />
                                    <x-text-input id="discount_amount" x-model.number="discount_amount"
                                        class="block mt-1 w-full text-red-600 font-bold" type="number"
                                        step="0.01" min="0" name="discount_amount" placeholder="0.00" />
                                </div>
                                <div>
                                    <x-input-label for="delivery_charges" :value="__('Delivery Charges')" />
                                    <x-text-input id="delivery_charges" x-model.number="delivery_charges"
                                        class="block mt-1 w-full font-bold text-indigo-600 dark:text-indigo-400" type="number"
                                        step="0.01" min="0" name="delivery_charges" placeholder="0.00" />
                                    <p class="mt-1 text-xs text-gray-500">Added to the sale grand total.</p>
                                </div>
                            </div>
                            <div
                                class="bg-primary-50 dark:bg-primary-900/30 p-8 rounded-2xl border-2 border-primary-100 dark:border-primary-800/50 flex flex-col justify-center shadow-inner relative overflow-hidden">
                                <div class="absolute -right-10 -bottom-10 opacity-5 transform rotate-12">
                                    <svg class="w-48 h-48" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z"></path>
                                        <path fill-rule="evenodd"
                                            d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div
                                    class="flex justify-between items-center mb-2 text-sm border-b border-primary-100 dark:border-primary-800/50 pb-2">
                                    <span class="text-gray-600 dark:text-gray-400 font-bold">Total Qty:</span>
                                    <span class="text-gray-700 dark:text-gray-300 font-bold"
                                        x-text="formatNumber(calculateTotalQty())"></span>
                                </div>
                                <div class="flex justify-between items-center mb-2 text-sm border-b border-primary-100 dark:border-primary-800/50 pb-2"
                                    x-show="party_id">
                                    <span class="text-gray-600 dark:text-gray-400 font-bold">Prev. Balance:</span>
                                    <span :class="getCustomerBalance() >= 0 ? 'text-red-500' : 'text-green-500'"
                                        class="font-bold"
                                        x-text="currency + ' ' + formatNumber(Math.abs(getCustomerBalance()))"></span>
                                </div>
                                <div class="flex justify-between items-center mb-2">
                                    <span
                                        class="text-gray-600 dark:text-gray-400 font-black uppercase tracking-widest text-xs opacity-70">Subtotal:</span>
                                    <span class="text-sm font-bold text-gray-800 dark:text-gray-200"
                                        x-text="currency + ' ' + formatNumber(calculateSubtotal())"></span>
                                </div>
                                <div class="flex justify-between items-center mb-4 text-red-500">
                                    <span
                                        class="font-black uppercase tracking-widest text-xs opacity-70">Discount:</span>
                                    <span class="text-sm font-bold"
                                        x-text="'- ' + currency + ' ' + formatNumber(discount_amount || 0)"></span>
                                </div>
                                <div class="flex justify-between items-center mb-4 text-indigo-600 dark:text-indigo-400">
                                    <span class="font-black uppercase tracking-widest text-xs opacity-70">Delivery Charges:</span>
                                    <span class="text-sm font-bold" x-text="'+ ' + currency + ' ' + formatNumber(delivery_charges || 0)"></span>
                                </div>
                                <div
                                    class="flex justify-between items-center mb-4 border-t border-primary-100 dark:border-primary-800/50 pt-2">
                                    <span
                                        class="text-gray-600 dark:text-gray-400 font-black uppercase tracking-widest text-xs">Grand
                                        Total:</span>
                                    <span class="text-2xl font-black text-gray-900 dark:text-white font-mono"
                                        x-text="currency + ' ' + formatNumber(calculateGrandTotal())"></span>
                                </div>
                                <div class="flex justify-between items-center mb-4 text-sm font-bold border-t border-primary-100 dark:border-primary-800/50 pt-2"
                                    x-show="party_id">
                                    <span class="text-gray-600 dark:text-gray-400">Net Total (Inc. Prev):</span>
                                    <span class="text-indigo-600 dark:text-indigo-400"
                                        x-text="currency + ' ' + formatNumber(calculateGrandTotal() + getCustomerBalance() - paidAmount())"></span>
                                </div>
                                <div class="flex justify-between items-center mb-4 text-sm">
                                    <span class="text-gray-600 dark:text-gray-400 font-bold">Paid:</span>
                                    <span class="text-green-600 dark:text-green-400 font-bold"
                                        x-text="currency + ' ' + formatNumber(paidAmount())"></span>
                                </div>
                                <div class="flex justify-between items-center text-2xl font-black border-t-2 border-primary-100 dark:border-primary-800/50 pt-6"
                                    :class="(calculateGrandTotal() - paidAmount()) > 0 ?
                                        'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'">
                                    <span class="tracking-tighter text-lg">BALANCE DUE:</span>
                                    <span
                                        x-text="currency + ' ' + formatNumber(calculateGrandTotal() - paidAmount())"></span>
                                </div>
                                <div
                                    class="mt-4 pt-2 border-t border-primary-100 dark:border-primary-800/50 text-center">
                                    <span
                                        class="text-[10px] font-black uppercase text-primary-400 tracking-widest">Total
                                        Items Quantity: </span>
                                    <span class="text-sm font-bold text-primary-600 dark:text-primary-400"
                                        x-text="formatNumber(calculateTotalQty())"></span>
                                </div>
                            </div>
                        </div>
                </div>

                <div class="flex items-center justify-end mt-8 sm:mt-12 border-t dark:border-gray-700 pt-6 sm:pt-8 pb-20 md:pb-0">
                    <a href="{{ route('sales.index') }}"
                        class="mr-6 text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 font-bold transition italic tracking-widest uppercase">Discard</a>
                    <x-primary-button class="!px-12 !py-4 !text-sm !rounded-xl !shadow-2xl" ::disabled="isSubmitting">
                        <span x-show="!isSubmitting">{{ __('Update Sale Invoice') }}</span>
                        <span x-show="isSubmitting">{{ __('Processing...') }}</span>
                    </x-primary-button>
                </div>

                <!-- Mobile Sticky Bottom Action Bar -->
                <div class="md:hidden fixed bottom-16 inset-x-0 z-40 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 px-4 py-2.5 shadow-2xl flex items-center justify-between">
                    <div>
                        <span class="block text-[10px] font-black uppercase tracking-wider text-gray-400">Total Bill</span>
                        <span class="text-base font-black font-mono text-primary-600 dark:text-primary-400"
                            x-text="currency + ' ' + formatNumber(calculateGrandTotal())"></span>
                    </div>
                    <x-primary-button class="!px-6 !py-2.5 !text-xs !rounded-xl !shadow-lg" ::disabled="isSubmitting">
                        <span x-show="!isSubmitting">{{ __('Update Sale') }}</span>
                        <span x-show="isSubmitting">{{ __('Saving...') }}</span>
                    </x-primary-button>
                </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    <script>
        function saleForm() {
            return {
                isSubmitting: false,
                formError: '',
                party_id: '{{ $sale->party_id }}',
                customerSearch: @json($sale->party->name),
                customerOpen: false,
                customerHighlightedIndex: -1,
                warehouse_id: '{{ $sale->warehouse_id }}',
                salesman_id: '{{ old('salesman_id', $sale->salesman_id ?? '') }}',
                walkInCustomerId: {{ $settings->walk_in_customer_id ?? 'null' }},
                shopWarehouseId: {{ $settings->shop_warehouse_id ?? 'null' }},
                isWalkIn: function() {
                    return this.walkInCustomerId && this.party_id == this.walkInCustomerId;
                },
                init: function() {
                    // Build lookups once. Product search renders inside every invoice row.
                    this.productsById = {};
                    this.products.forEach(product => {
                        this.productsById[String(product.id)] = product;
                    });

                    this.originalQtyByProduct = {};
                    this.originalStockItems.forEach(line => {
                        const id = String(line.product_id);
                        this.originalQtyByProduct[id] = (this.originalQtyByProduct[id] || 0) + (parseFloat(line.qty) || 0);
                    });

                    this.$watch('party_id', (val) => {
                        this.items.forEach((it, idx) => {
                            if (it.product_id) {
                                this.fetchLastSoldPrice(idx);
                            }
                        });
                    });

                    this.$nextTick(() => {
                        this.items.forEach((it, idx) => {
                            if (it.product_id) {
                                this.fetchLastSoldPrice(idx);
                            }
                        });
                    });
                },
                payments: @json(count($mappedPayments) ? $mappedPayments : [['account_id' => '', 'amount' => 0]]),
                preservedPaidAmount: {{ number_format((float) $preservedPaidAmount, 2, '.', '') }},
                discount_amount: {{ $sale->discount_amount ?? 0 }},
                delivery_charges: {{ number_format((float) ($sale->delivery_charges ?? 0), 2, '.', '') }},
                items: @json($mappedItems),
                originalStockItems: @json($originalStockItems),
                originalWarehouseId: {{ (int) $sale->warehouse_id }},
                products: @json($products),
                productsById: {},
                originalQtyByProduct: {},
                customers: @json($customers),
                currency: '{{ $settings->currency_symbol }}',
                hideZeroStock: {{ ($settings && $settings->hide_zero_stock_in_sale) ? 'true' : 'false' }},
                hideNegativeStock: {{ ($settings && $settings->hide_negative_stock_in_sale) ? 'true' : 'false' }},

                addItem: function() {
                    this.items.push({
                        product_id: '',
                        original_product_id: '',
                        original_qty: 0,
                        search: '',
                        open: false,
                        qty: 1,
                        price: 0,
                        error: false,
                        highlightedIndex: -1,
                        lastPrice: null
                    });
                    this.$nextTick(() => {
                        const nextRowIdx = this.items.length - 1;
                        const el = document.getElementById('row-' + nextRowIdx + '-col-0');
                        if (el) el.focus();
                    });
                },

                removeItem: function(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                paidAmount: function() {
                    return this.preservedPaidAmount + this.payments.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0);
                },

                addPayment: function() {
                    this.payments.push({
                        account_id: '',
                        amount: 0
                    });
                },

                removePayment: function(index) {
                    if (this.payments.length > 1) {
                        this.payments.splice(index, 1);
                    }
                },

                getFilteredProducts: function(search) {
                    if (!search || search === '') return [];
                    const s = search.toLowerCase();
                    return this.products.filter(p => {
                        const whStock = this.getAvailableStockForProduct(p.id, p);

                        if (this.hideZeroStock && whStock === 0) return false;
                        if (this.hideNegativeStock && whStock < 0) return false;

                        return p.name.toLowerCase().includes(s) ||
                            p.sku.toLowerCase().includes(s) ||
                            (p.barcode && p.barcode.toLowerCase().includes(s));
                    }).slice(0, 10);
                },

                selectProduct: function(index, product) {
                    // Check if SAME product with SAME price already exists
                    const exists = this.items.some((item, i) => i !== index && item.product_id === product.id && item
                        .price === (product.sale_price || 0));
                    if (exists) {
                        alert('Product "' + product.name + '" with price ' + (product.sale_price || 0) +
                            ' is already added!');
                        this.items[index].search = '';
                        this.items[index].product_id = '';
                        return;
                    }

                    this.items[index].product_id = product.id;
                    this.items[index].search = product.name + ' (' + product.sku + ')';
                    this.items[index].price = product.sale_price || 0;
                    this.items[index].open = false;
                    this.items[index].error = false;
                    this.items[index].highlightedIndex = -1;

                    this.fetchLastSoldPrice(index);

                    this.$nextTick(() => {
                        const el = document.getElementById('row-' + index + '-col-1');
                        if (el) el.focus();
                    });
                },

                handleKey: function(e, index, col) {
                    const maxCol = 2;
                    const maxRow = this.items.length - 1;

                    if (col === 0 && e.key === 'Escape') {
                        this.items[index].open = false;
                        return;
                    }

                    if (col === 0 && this.items[index].open) {
                        const filtered = this.getFilteredProducts(this.items[index].search);
                        if (filtered.length > 0) {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                this.items[index].highlightedIndex = (this.items[index].highlightedIndex + 1) % filtered
                                    .length;
                                return;
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                this.items[index].highlightedIndex = (this.items[index].highlightedIndex - 1 + filtered
                                    .length) % filtered.length;
                                return;
                            } else if (e.key === 'Enter') {
                                e.preventDefault();
                                const pIdx = this.items[index].highlightedIndex;
                                if (pIdx >= 0) {
                                    this.selectProduct(index, filtered[pIdx]);
                                } else {
                                    this.selectProduct(index, filtered[0]);
                                }
                                return;
                            }
                        }
                    }

                    if (e.key === 'ArrowRight') {
                        if (col < maxCol) {
                            e.preventDefault();
                            const el = document.getElementById('row-' + index + '-col-' + (col + 1));
                            if (el) el.focus();
                        }
                    } else if (e.key === 'ArrowLeft') {
                        if (col > 0) {
                            e.preventDefault();
                            const el = document.getElementById('row-' + index + '-col-' + (col - 1));
                            if (el) el.focus();
                        }
                    } else if (e.key === 'ArrowDown') {
                        if (index < maxRow) {
                            e.preventDefault();
                            const el = document.getElementById('row-' + (index + 1) + '-col-' + col);
                            if (el) el.focus();
                        }
                    } else if (e.key === 'ArrowUp') {
                        if (index > 0) {
                            e.preventDefault();
                            const el = document.getElementById('row-' + (index - 1) + '-col-' + col);
                            if (el) el.focus();
                        }
                    } else if (e.key === 'Enter') {
                        if (col === maxCol) {
                            e.preventDefault();
                            if (index === maxRow) {
                                this.addItem();
                            } else {
                                const el = document.getElementById('row-' + (index + 1) + '-col-0');
                                if (el) el.focus();
                            }
                        }
                    }
                },

                validateNumber: function(item, field) {
                    if (item[field] < 0) {
                        alert('Negative values are not allowed!');
                        item[field] = field === 'qty' ? 1 : 0;
                    }
                },

                calculateSubtotal: function() {
                    return this.items.reduce((sum, item) => sum + (item.qty * item.price), 0);
                },

                calculateGrandTotal: function() {
                    return Math.max(0, this.calculateSubtotal() - (this.discount_amount || 0)) + (parseFloat(this.delivery_charges) || 0);
                },

                calculateTotalQty: function() {
                    return this.items.reduce((sum, item) => sum + (parseFloat(item.qty) || 0), 0);
                },

                getCustomerBalance: function() {
                    if (!this.party_id) return 0;
                    const customer = this.customers.find(c => c.id == this.party_id);
                    return customer ? parseFloat(customer.current_balance) : 0;
                },

                formatNumber: function(num) {
                    const parsed = parseFloat(num);
                    if (isNaN(parsed)) return '0.00';
                    return parsed.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                getItemStock: function(index) {
                    const item = this.items[index];
                    if (!item.product_id || !this.warehouse_id) return '0.00';
                    return this.getAvailableStockForProduct(item.product_id).toFixed(2);
                },

                getAvailableStockForProduct: function(productId, product = null) {
                    if (!productId || !this.warehouse_id) return 0;
                    const stockProduct = product || this.productsById[String(productId)];
                    if (!stockProduct || !stockProduct.warehouse_stocks) return 0;
                    const onHand = parseFloat(stockProduct.warehouse_stocks[this.warehouse_id] || 0);
                    const restoredFromThisSale = this.warehouse_id == this.originalWarehouseId
                        ? (this.originalQtyByProduct[String(productId)] || 0)
                        : 0;
                    return onHand + restoredFromThisSale;
                },

                // Backorder is allowed (stock can go negative) — this only flags it in the UI
                // and asks for confirmation before saving, it never blocks the sale.
                isOverstock: function(index) {
                    const item = this.items[index];
                    if (!item.product_id || !item.qty) return false;
                    return item.qty > parseFloat(this.getItemStock(index));
                },

                getOverstockItems: function() {
                    return this.items.filter((item, index) => this.isOverstock(index));
                },

                getItemCost: function(index) {
                    const item = this.items[index];
                    if (!item.product_id || !this.warehouse_id) return '0.00';
                    const product = this.products.find(p => p.id == item.product_id);
                    if (!product || !product.warehouse_costs) return '0.00';
                    return this.formatNumber(product.warehouse_costs[this.warehouse_id] || 0);
                },

                getFilteredCustomers: function() {
                    if (!this.customerSearch || !this.customerSearch.trim()) {
                        return this.customers.slice(0, 25);
                    }
                    const s = this.customerSearch.toLowerCase().trim();
                    const list = this.customers.filter(c => {
                        const name = String(c.name || '').toLowerCase();
                        const phone = String(c.phone || '').toLowerCase();
                        return name.includes(s) || phone.includes(s);
                    });

                    const selected = this.getSelectedCustomer();
                    if (selected && this.customerSearch.trim() === String(selected.name || '').trim()) {
                        return this.customers.slice(0, 25);
                    }

                    return list.slice(0, 25);
                },

                selectCustomer: function(customer) {
                    this.party_id = customer.id;
                    this.customerSearch = customer.name;
                    this.customerOpen = false;
                    this.customerHighlightedIndex = -1;

                    if (customer.salesman_id) {
                        this.salesman_id = customer.salesman_id;
                    }

                    if (this.isWalkIn() && this.shopWarehouseId) {
                        this.warehouse_id = this.shopWarehouseId;
                    }
                },

                handleCustomerKey: function(e) {
                    if (e.key === 'Escape') {
                        this.customerOpen = false;
                        return;
                    }
                    const filtered = this.getFilteredCustomers();
                    if (this.customerOpen && filtered.length > 0) {
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            this.customerHighlightedIndex = (this.customerHighlightedIndex + 1) % filtered.length;
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            this.customerHighlightedIndex = (this.customerHighlightedIndex - 1 + filtered.length) %
                                filtered.length;
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            if (this.customerHighlightedIndex >= 0) {
                                this.selectCustomer(filtered[this.customerHighlightedIndex]);
                            } else {
                                this.selectCustomer(filtered[0]);
                            }
                        }
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        this.customerOpen = true;
                    }
                },

                submitForm: function(e) {
                    if (this.isSubmitting) return;

                    let hasError = false;
                    this.items.forEach(item => {
                        if (!item.product_id) {
                            item.error = true;
                            hasError = true;
                        }
                        if (item.qty <= 0) hasError = true;
                    });

                    if (!this.party_id) {
                        this.formError = 'Please select a customer.';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    if (hasError) {
                        this.formError = 'Please fix all errors and select valid products before saving.';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    // Validate unique Product + Rate combination
                    const combinations = new Set();
                    let duplicateFound = false;
                    this.items.forEach(item => {
                        if (item.product_id) {
                            const key = `${item.product_id}-${item.price}`;
                            if (combinations.has(key)) {
                                duplicateFound = true;
                            }
                            combinations.add(key);
                        }
                    });

                    if (duplicateFound) {
                        this.formError = 'You cannot add the same product multiple times with the SAME price/rate. Please change the rate or remove the duplicate row.';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    for (const payment of this.payments) {
                        if ((parseFloat(payment.amount) || 0) > 0 && !payment.account_id) {
                            this.formError = 'Please select an account for every payment row with an amount.';
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }
                    }

                    if (this.isWalkIn()) {
                        if (!this.warehouse_id) {
                            this.formError = 'Walk-In Customer requires a Shop Warehouse to be configured in Settings.';
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }
                        if (this.paidAmount() + 0.01 < this.calculateGrandTotal()) {
                            this.formError = 'Walk-In Customer sales must be paid in full — no credit allowed. Please add enough payment (split across accounts if needed) to cover the full amount.';
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }
                    }

                    const overstockItems = this.getOverstockItems();
                    if (overstockItems.length > 0) {
                        const names = overstockItems.map(i => i.search).join(', ');
                        const proceed = confirm('Not enough stock for: ' + names +
                            '. This will be sold as a backorder (negative stock). Continue?');
                        if (!proceed) return;
                    }

                    this.formError = '';
                    this.isSubmitting = true;
                    e.target.submit();
                },

                fetchLastSoldPrice: function(index) {
                    const item = this.items[index];
                    if (!item || !item.product_id || !this.party_id) {
                        if (item) item.lastPrice = null;
                        return;
                    }
                    if (this.isWalkIn()) {
                        item.lastPrice = null;
                        return;
                    }

                    fetch(`{{ route('sales.customer-last-price', [], false) }}?party_id=${this.party_id}&product_id=${item.product_id}`)
                        .then(r => r.json())
                        .then(data => {
                            if (data && data.found) {
                                item.lastPrice = data;
                                if ((!item.price || item.price == 0) && data.price > 0) {
                                    item.price = data.price;
                                }
                            } else {
                                item.lastPrice = null;
                            }
                        })
                        .catch(() => {
                            item.lastPrice = null;
                        });
                },

                applyLastPrice: function(index) {
                    const item = this.items[index];
                    if (item && item.lastPrice && item.lastPrice.found) {
                        item.price = item.lastPrice.price;
                    }
                }
            };
        }
    </script>
</x-app-layout>
