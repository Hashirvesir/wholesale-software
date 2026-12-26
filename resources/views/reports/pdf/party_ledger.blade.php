@extends('reports.pdf.layout')

@section('title', 'Party Ledger - ' . $party->name)
@section('report_name', 'Party Ledger')

@section('content')
    <div class="details-box">
        <table style="margin-bottom: 0; border: none;">
            <tr style="border: none;">
                <td style="border: none; width: 50%;">
                    <strong>Party:</strong> {{ $party->name }} ({{ strtoupper($party->type) }})<br>
                    <strong>Phone:</strong> {{ $party->phone }}<br>
                    <strong>Address:</strong> {{ $party->address }}
                </td>
                <td style="border: none; width: 50%; text-align: right;">
                    <strong>Period:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d M, Y') }} to
                    {{ \Carbon\Carbon::parse($endDate)->format('d M, Y') }}<br>
                    @if ($selectedWarehouseId)
                        <strong>Warehouse:</strong> {{ $warehouses->firstWhere('id', $selectedWarehouseId)?->name }}<br>
                    @endif
                    <strong>Opening Balance:</strong> {{ $settings->currency_symbol }}
                    {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Rec' : 'Pay' }}<br>
                    <strong>Party Balance (All Warehouses):</strong> {{ $settings->currency_symbol }}
                    {{ number_format(abs($partyBalanceAsOfEndDate), 2) }} {{ $partyBalanceAsOfEndDate >= 0 ? 'Rec' : 'Pay' }}
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th width="12%">Date</th>
                <th width="15%">Ref</th>
                <th width="33%">Description / Account</th>
                <th width="13%" class="text-right">Debit (Rec)</th>
                <th width="13%" class="text-right">Credit (Pay)</th>
                <th width="14%" class="text-right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php $currentBalance = $openingBalance; @endphp
            <tr>
                <td colspan="5" class="font-bold">Opening Balance</td>
                <td class="text-right font-bold">{{ number_format(abs($currentBalance), 2) }}
                    {{ $currentBalance >= 0 ? 'Rec' : 'Pay' }}</td>
            </tr>
            @foreach ($entries as $entry)
                @php $currentBalance += ($entry->debit - $entry->credit); @endphp
                <tr>
                    <td>{{ \Carbon\Carbon::parse($entry->date)->format('d-m-Y') }}</td>
                    <td>{{ $entry->reference_type == 'repair' ? 'REP-' . $entry->reference_id : $entry->reference_type . '-' . $entry->reference_id }}</td>
                    <td>
                        {{ $entry->note ?: ($entry->description ?: $entry->contra_account_name) }}
                    </td>
                    <td class="text-right">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}</td>
                    <td class="text-right">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}</td>
                    <td class="text-right">{{ number_format(abs($currentBalance), 2) }}
                        {{ $currentBalance >= 0 ? 'Rec' : 'Pay' }}</td>
                </tr>
                @if ($entry->product_lines->isNotEmpty() || $entry->invoice_summary)
                    <tr>
                        <td colspan="6" style="padding: 4px 8px 8px 12px; background: #fafafa; font-size: 10px;">
                            @if ($entry->invoice_summary)
                                <div style="margin-bottom: 5px; color: #4338ca;">
                                    <strong>Items Subtotal:</strong> {{ number_format($entry->invoice_summary['subtotal'], 2) }}
                                    @if ($entry->invoice_summary['discount'] > 0)
                                        &nbsp; | &nbsp; <strong>Discount:</strong> -{{ number_format($entry->invoice_summary['discount'], 2) }}
                                    @endif
                                    @if ($entry->invoice_summary['delivery_charges'] > 0)
                                        &nbsp; | &nbsp; <strong>Delivery Charges:</strong> +{{ number_format($entry->invoice_summary['delivery_charges'], 2) }}
                                    @endif
                                    &nbsp; | &nbsp; <strong>Grand Total:</strong> {{ number_format($entry->invoice_summary['grand_total'], 2) }}
                                </div>
                            @endif
                            @if ($entry->product_lines->isNotEmpty())
                                <strong>Products:</strong>
                            @endif
                            @foreach ($entry->product_lines as $line)
                                <div style="padding: 2px 0;">
                                    {{ $line->product->name ?? 'Product' }} —
                                    {{ number_format((float) $line->qty, 2) }} {{ $line->product->unit->short_name ?? '' }} ×
                                    {{ number_format((float) (strtolower($entry->reference_type) === 'purchase' ? $line->price_pkr : $line->price), 2) }} =
                                    {{ number_format((float) $line->total, 2) }}
                                </div>
                            @endforeach
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-bold" style="background: #f9f9f9;">
                <td colspan="3" class="text-right">Period Totals / Ledger Closing Balance</td>
                <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
                <td class="text-right" style="font-size: 13px;">{{ number_format(abs($currentBalance), 2) }}
                    {{ $currentBalance >= 0 ? 'Rec' : 'Pay' }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
