@extends('reports.pdf.layout')

@section('title', 'Aging Report')
@section('report_name', 'Aging Report')

@section('content')
    <div class="details-box text-center">
        <strong>As of:</strong> {{ \Carbon\Carbon::parse($asOfDate)->format('d-m-Y') }}
        &nbsp; | &nbsp; <strong>Periods:</strong> {{ implode(' / ', $periodLabels) }}
    </div>

    @foreach ([['title' => 'Receivables (Sales / Repair Parties)', 'rows' => $receivables], ['title' => 'Payables (Purchase / Cargo Parties)', 'rows' => $payables]] as $section)
        <h4 style="text-transform: uppercase; font-size: 13px; margin-bottom: 8px;">{{ $section['title'] }}</h4>
        <table>
            <thead>
                <tr>
                    <th width="24%">Party</th>
                    @foreach ($periodLabels as $label)
                        <th width="19%" class="text-right">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($section['rows'] as $row)
                    <tr>
                        <td>{{ $row['party']->name ?? 'Unknown' }}</td>
                        @foreach (['bucket_1', 'bucket_2', 'bucket_3', 'bucket_4'] as $bucket)
                            <td class="text-right">{{ number_format($row[$bucket], 2) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">No outstanding balances found.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="font-bold" style="background: #f3f4f6;">
                    <td class="text-right">Total</td>
                    @foreach (['bucket_1', 'bucket_2', 'bucket_3', 'bucket_4'] as $bucket)
                        <td class="text-right">{{ number_format($section['rows']->sum($bucket), 2) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    @endforeach
@endsection
