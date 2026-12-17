@extends('reports.pdf.layout')

@section('title', 'Daily Collection Report')
@section('report_name', 'Daily Collection Report')

@section('content')
    <div class="details-box text-center">
        <strong>Period:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d-m-Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('d-m-Y') }}
        @if($selectedWarehouseId && ($wh = $warehouses->firstWhere('id', $selectedWarehouseId)))
            &nbsp; | &nbsp; <strong>Shop/Warehouse:</strong> {{ $wh->name }}
        @endif
        @if($selectedSalesmanId && ($sm = $salesmen->firstWhere('id', $selectedSalesmanId)))
            &nbsp; | &nbsp; <strong>Salesman:</strong> {{ $sm->name }}
        @endif
        @if($selectedAccountId && ($acc = $paymentAccounts->firstWhere('id', $selectedAccountId)))
            &nbsp; | &nbsp; <strong>Account:</strong> {{ $acc->name }}
        @endif
    </div>

    <h4 style="text-transform: uppercase; font-size: 13px; margin-bottom: 8px;">Account Summary</h4>
    <table>
        <thead>
            <tr>
                <th width="40%">Account</th>
                <th width="20%" class="text-right">Received</th>
                <th width="20%" class="text-right">Paid</th>
                <th width="20%" class="text-right">Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($accountSummary as $row)
                <tr>
                    <td>{{ $row['account']->name ?? 'Unknown' }}</td>
                    <td class="text-right">{{ number_format($row['received'], 2) }}</td>
                    <td class="text-right">{{ number_format($row['paid'], 2) }}</td>
                    <td class="text-right">{{ number_format($row['received'] - $row['paid'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-bold" style="background: #f3f4f6;">
                <td class="text-right">Total</td>
                <td class="text-right">{{ number_format($totalReceived, 2) }}</td>
                <td class="text-right">{{ number_format($totalPaid, 2) }}</td>
                <td class="text-right">{{ number_format($totalReceived - $totalPaid, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <h4 style="text-transform: uppercase; font-size: 13px; margin-bottom: 8px;">Transaction Detail</h4>
    <table>
        <thead>
            <tr>
                <th width="10%">Date</th>
                <th width="14%">Party</th>
                <th width="14%">Account</th>
                <th width="22%">Reference</th>
                <th width="12%">Shop</th>
                <th width="12%">Salesman</th>
                <th width="8%" class="text-right">Received</th>
                <th width="8%" class="text-right">Paid</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($entries as $entry)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($entry->date)->format('d-m-Y') }}</td>
                    <td>{{ $entry->resolved_party->name ?? '-' }}</td>
                    <td>{{ $entry->account->name ?? 'Unknown' }}</td>
                    <td><small>{{ $entry->note }} ({{ $entry->reference_type }} #{{ $entry->reference_id }})</small></td>
                    <td><small>{{ $entry->warehouse->name ?? '-' }}</small></td>
                    <td><small>{{ $entry->resolved_salesman->name ?? '-' }}</small></td>
                    <td class="text-right">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}</td>
                    <td class="text-right">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}</td>
                </tr>
                @foreach ($entry->product_groups as $group)
                    <tr>
                        <td colspan="8" style="padding: 5px 10px 8px 18px; background: #f9fafb;">
                            <div style="font-size: 10px; font-weight: bold; color: #4338ca; margin-bottom: 4px;">{{ $group['label'] }} products:</div>
                            @if (!empty($group['summary']))
                                <div style="font-size: 9px; color: #4b5563; margin-bottom: 5px;">
                                    Items Subtotal: {{ number_format($group['summary']['subtotal'], 2) }}
                                    @if ($group['summary']['discount'] > 0)
                                        &nbsp; | &nbsp; Discount: -{{ number_format($group['summary']['discount'], 2) }}
                                    @endif
                                    @if ($group['summary']['delivery_charges'] > 0)
                                        &nbsp; | &nbsp; Delivery Charges: +{{ number_format($group['summary']['delivery_charges'], 2) }}
                                    @endif
                                    &nbsp; | &nbsp; <strong>Grand Total: {{ number_format($group['summary']['grand_total'], 2) }}</strong>
                                </div>
                            @endif
                            <table style="width: 100%; margin: 0; border-collapse: collapse; font-size: 9px;">
                                <thead>
                                    <tr style="background: #eef2ff; color: #4b5563;">
                                        <th style="width: 52%; padding: 4px 6px; text-align: left;">Product</th>
                                        <th style="width: 16%; padding: 4px 6px; text-align: right;">Qty</th>
                                        <th style="width: 16%; padding: 4px 6px; text-align: right;">Rate</th>
                                        <th style="width: 16%; padding: 4px 6px; text-align: right;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group['items'] as $line)
                                        <tr style="background: #ffffff;">
                                            <td style="padding: 4px 6px; text-align: left;">{{ $line->product->name ?? 'Product' }}</td>
                                            <td style="padding: 4px 6px; text-align: right;">{{ number_format((float) $line->qty, 2) }} {{ $line->product->unit->short_name ?? '' }}</td>
                                            <td style="padding: 4px 6px; text-align: right;">{{ number_format((float) (str_starts_with($group['label'], 'Purchase') ? $line->price_pkr : $line->price), 2) }}</td>
                                            <td style="padding: 4px 6px; text-align: right;">{{ number_format((float) $line->total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-bold" style="background: #f3f4f6;">
                <td colspan="6" class="text-right">Total</td>
                <td class="text-right">{{ number_format($totalReceived, 2) }}</td>
                <td class="text-right">{{ number_format($totalPaid, 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
