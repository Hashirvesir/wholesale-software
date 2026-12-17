<x-app-layout>
    <div class="py-4 sm:py-8 lg:py-12">
        <div class="max-w-[1750px] mx-auto px-2 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center mb-4 sm:mb-6">
                <div>
                    <h3 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-gray-100 uppercase tracking-tighter">
                        Daily Collection / Payment Report
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 font-medium italic">
                        Cash & bank movement across all payment accounts
                    </p>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-6 mb-6 sm:mb-8">
                <div class="bg-white dark:bg-gray-800 p-4 sm:p-6 rounded-2xl sm:rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 border-l-4 border-l-green-500">
                    <span class="text-[10px] sm:text-xs font-black text-gray-400 uppercase tracking-widest">Total Received</span>
                    <div class="text-xl sm:text-2xl font-black text-green-600 dark:text-green-400 mt-1">
                        {{ $settings->currency_symbol }} {{ number_format($totalReceived, 2) }}
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 p-4 sm:p-6 rounded-2xl sm:rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 border-l-4 border-l-red-500">
                    <span class="text-[10px] sm:text-xs font-black text-gray-400 uppercase tracking-widest">Total Paid</span>
                    <div class="text-xl sm:text-2xl font-black text-red-600 dark:text-red-400 mt-1">
                        {{ $settings->currency_symbol }} {{ number_format($totalPaid, 2) }}
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 p-4 sm:p-6 rounded-2xl sm:rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50">
                    <span class="text-[10px] sm:text-xs font-black text-gray-400 uppercase tracking-widest">Net Movement</span>
                    <div class="text-xl sm:text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">
                        {{ $settings->currency_symbol }} {{ number_format($totalReceived - $totalPaid, 2) }}
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white dark:bg-gray-800 p-4 sm:p-6 rounded-2xl sm:rounded-3xl shadow-xl border border-gray-200 dark:border-gray-700 mb-6">
                <form action="{{ route('reports.daily-collection') }}" method="GET" class="flex flex-wrap items-end gap-4">
                    <div class="w-full md:w-48">
                        <x-input-label for="start_date" :value="__('Start Date')" />
                        <x-text-input id="start_date" name="start_date" type="date" class="block mt-1 w-full" :value="$startDate" />
                    </div>
                    <div class="w-full md:w-48">
                        <x-input-label for="end_date" :value="__('End Date')" />
                        <x-text-input id="end_date" name="end_date" type="date" class="block mt-1 w-full" :value="$endDate" />
                    </div>
                    <div class="w-full md:w-56">
                        <x-input-label for="account_id" :value="__('Account (Optional)')" />
                        <select id="account_id" name="account_id"
                            class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">All Accounts</option>
                            @foreach ($paymentAccounts as $account)
                                <option value="{{ $account->id }}" {{ $selectedAccountId == $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full md:w-48">
                        <x-input-label for="warehouse_id" :value="__('Shop / Warehouse')" />
                        <select id="warehouse_id" name="warehouse_id"
                            class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">All Shops / Warehouses</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ $selectedWarehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full md:w-48">
                        <x-input-label for="salesman_id" :value="__('Salesman')" />
                        <select id="salesman_id" name="salesman_id"
                            class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                            <option value="">All Salesmen</option>
                            @foreach ($salesmen as $sm)
                                <option value="{{ $sm->id }}" {{ $selectedSalesmanId == $sm->id ? 'selected' : '' }}>{{ $sm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex space-x-2">
                        <x-primary-button>{{ __('Generate Report') }}</x-primary-button>
                        <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank"
                            class="inline-flex items-center px-4 py-2 bg-red-600 dark:bg-red-700 border border-transparent rounded-xl font-black text-xs text-white uppercase tracking-widest hover:bg-red-700 dark:hover:bg-red-600 transition shadow-lg shadow-red-200 dark:shadow-none">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            Download PDF
                        </a>
                        <a href="{{ route('reports.daily-collection') }}"
                            class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-700 border border-transparent rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-300 dark:hover:bg-gray-600 focus:outline-none transition ease-in-out duration-150">
                            {{ __('Reset') }}
                        </a>
                    </div>
                </form>
            </div>

            <!-- Per-Account Summary -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-2xl sm:rounded-3xl border border-gray-200 dark:border-gray-700 mb-8">
                <div class="px-6 py-4 border-b dark:border-gray-700">
                    <h4 class="text-sm font-black uppercase tracking-widest text-gray-700 dark:text-gray-300">Account Summary</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-700/50 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">
                                <th class="px-6 py-4 text-left">Account</th>
                                <th class="px-6 py-4 text-right">Received</th>
                                <th class="px-6 py-4 text-right">Paid</th>
                                <th class="px-6 py-4 text-right">Net</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            @forelse ($accountSummary as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-900/50 transition duration-75">
                                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">{{ $row['account']->name ?? 'Unknown' }}</td>
                                    <td class="px-6 py-4 text-right text-green-600 dark:text-green-400">{{ number_format($row['received'], 2) }}</td>
                                    <td class="px-6 py-4 text-right text-red-600 dark:text-red-400">{{ number_format($row['paid'], 2) }}</td>
                                    <td class="px-6 py-4 text-right font-black">{{ number_format($row['received'] - $row['paid'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400 italic">No transactions found for this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detail -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-2xl sm:rounded-3xl border border-gray-200 dark:border-gray-700">
                <div class="px-6 py-4 border-b dark:border-gray-700">
                    <h4 class="text-sm font-black uppercase tracking-widest text-gray-700 dark:text-gray-300">Transaction Detail</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-700/50 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">
                                <th class="px-6 py-4 text-left">Date</th>
                                <th class="px-6 py-4 text-left">Party</th>
                                <th class="px-6 py-4 text-left">Account</th>
                                <th class="px-6 py-4 text-left">Reference</th>
                                <th class="px-6 py-4 text-left">Shop / Warehouse</th>
                                <th class="px-6 py-4 text-left">Salesman</th>
                                <th class="px-6 py-4 text-right">Received</th>
                                <th class="px-6 py-4 text-right">Paid</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            @forelse ($entries as $entry)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-900/50 transition duration-75">
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ date('d M, Y', strtotime($entry->date)) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900 dark:text-white">{{ $entry->resolved_party->name ?? '-' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900 dark:text-white">{{ $entry->account->name ?? 'Unknown' }}</td>
                                    <td class="px-6 py-4 text-xs">
                                        <div class="font-bold uppercase tracking-tight text-gray-700 dark:text-gray-300">{{ $entry->note }}</div>
                                        <div class="text-[10px] text-indigo-400 uppercase">{{ $entry->reference_type }} #{{ $entry->reference_id }}</div>
                                        @if ($entry->product_groups->isNotEmpty())
                                            <details class="group mt-2 max-w-xl text-xs">
                                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-3 py-2 text-indigo-950 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50 dark:border-indigo-900/70 dark:bg-indigo-950/30 dark:text-indigo-100 dark:hover:bg-indigo-950/50">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white text-indigo-600 shadow-sm dark:bg-gray-800 dark:text-indigo-300">
                                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7 12 3 4 7m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                                        </span>
                                                        <span class="text-left">
                                                            <span class="block font-black">Invoice products</span>
                                                            <span class="block text-[10px] text-indigo-500 dark:text-indigo-300">{{ $entry->product_groups->sum(fn ($group) => $group['items']->count()) }} items · click to view</span>
                                                        </span>
                                                    </span>
                                                    <svg class="h-4 w-4 shrink-0 text-indigo-500 transition-transform duration-200 group-open:rotate-180 dark:text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" /></svg>
                                                </summary>
                                                <div class="mt-2 space-y-2 rounded-xl border border-gray-200 bg-white p-2 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                                                    @foreach ($entry->product_groups as $group)
                                                        <div class="overflow-hidden rounded-lg border border-gray-100 dark:border-gray-800">
                                                            <div class="bg-gray-50 px-3 py-1.5 text-[10px] font-black uppercase text-indigo-500 dark:bg-gray-800 dark:text-indigo-300">{{ $group['label'] }}</div>
                                                            @if (!empty($group['summary']))
                                                                <div class="grid grid-cols-2 gap-x-4 gap-y-1 bg-indigo-50/60 px-3 py-2 text-[10px] text-gray-600 dark:bg-indigo-950/20 dark:text-gray-300 sm:grid-cols-4">
                                                                    <span>Items: <strong>{{ number_format($group['summary']['subtotal'], 2) }}</strong></span>
                                                                    @if ($group['summary']['discount'] > 0)
                                                                        <span>Discount: <strong>-{{ number_format($group['summary']['discount'], 2) }}</strong></span>
                                                                    @endif
                                                                    @if ($group['summary']['delivery_charges'] > 0)
                                                                        <span>Delivery: <strong>+{{ number_format($group['summary']['delivery_charges'], 2) }}</strong></span>
                                                                    @endif
                                                                    <span class="font-black text-indigo-700 dark:text-indigo-300">Grand Total: {{ number_format($group['summary']['grand_total'], 2) }}</span>
                                                                </div>
                                                            @endif
                                                            @foreach ($group['items'] as $line)
                                                                <div class="flex flex-col gap-1 border-t border-gray-100 px-3 py-2 text-gray-500 sm:flex-row sm:justify-between dark:border-gray-800 dark:text-gray-400">
                                                                    <span class="font-bold text-gray-800 dark:text-gray-200">{{ $line->product->name ?? 'Product' }}</span>
                                                                    <span>{{ number_format((float) $line->qty, 2) }} {{ $line->product->unit->short_name ?? '' }} × {{ number_format((float) (str_starts_with($group['label'], 'Purchase') ? $line->price_pkr : $line->price), 2) }} = <strong class="text-gray-800 dark:text-gray-200">{{ number_format((float) $line->total, 2) }}</strong></span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-400">
                                        {{ $entry->warehouse->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $entry->resolved_salesman->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-green-600 dark:text-green-400">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-red-600 dark:text-red-400">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400 italic">No transactions found for this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-100 dark:bg-gray-700 font-black text-sm">
                                <td colspan="6" class="px-6 py-4 text-right uppercase tracking-widest text-[10px]">Total</td>
                                <td class="px-6 py-4 text-right">{{ number_format($totalReceived, 2) }}</td>
                                <td class="px-6 py-4 text-right">{{ number_format($totalPaid, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
