<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        /* General Styles */
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 13px;
            color: #333;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        .invoice-container {
            padding: 40px;
            background: #fff;
        }

        /* Layout Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        td {
            vertical-align: top;
        }

        /* Header */
        .header-table td {
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .invoice-title {
            font-size: 28px;
            text-align: right;
            margin: 0;
            color: #111827;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 8px;
        }

        /* Status Colors */
        .bg-red {
            background-color: #ef4444;
            color: #fff;
        }

        .bg-yellow {
            background-color: #f59e0b;
            color: #fff;
        }

        .bg-green {
            background-color: #16a34a;
            color: #fff;
        }

        .bg-gray {
            background-color: #4b5563;
            color: #fff;
        }

        /* Billed To / Info */
        .info-table {
            margin-top: 30px;
        }

        .info-label {
            font-size: 14px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 5px;
        }

        .info-text {
            color: #4b5563;
        }

        /* Line Items Table */
        .items-table {
            margin-top: 20px;
        }

        .items-table th {
            text-align: left;
            padding: 12px 8px;
            border-bottom: 2px solid #374151;
            color: #374151;
            font-size: 12px;
        }

        .items-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .text-right {
            text-align: right;
        }

        .items-table th.text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Totals */
        .totals-table {
            width: 40%;
            margin-left: 60%;
            margin-top: 20px;
        }

        .totals-table td {
            padding: 8px;
        }

        .balance-row {
            border-top: 2px solid #111827;
            font-weight: bold;
            font-size: 16px;
        }

        /* Footer */
        .footer {
            margin-top: 50px;
            text-align: center;
        }

        .thanks {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .business-info {
            text-align: right;
            margin-top: 30px;
        }
    </style>
</head>

<body>
    <div class="invoice-container">
        <table class="header-table">
            <tr>
                <td>
                    <div>
                        <img src="{{ public_path('img/default-monochrome-black.svg') }}" alt="Logo"
                            style="height: 40px;">
                    </div>
                </td>
                <td class="text-right">
                    <h2 class="invoice-title">INVOICE</h2>
                    @php
                        $statusClass = match ($invoice->status) {
                            'not_paid' => 'bg-red',
                            'partially_paid' => 'bg-yellow',
                            'paid' => 'bg-green',
                            default => 'bg-gray',
                        };
                    @endphp
                    <span class="status-badge {{ $statusClass }}">
                        {{ str_replace('_', ' ', $invoice->status) }}
                    </span>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td width="50%">
                    <div class="info-label">Billed To</div>
                    <div class="info-text">
                        Tenant: {{ $invoice->userUnit->user->name }}<br>
                        Unit: {{ $invoice->userUnit->unit->name }}, {{ $invoice->userUnit->unit->property->name }}<br>
                        @if ($invoice->userUnit->user->phone)
                            Phone: {{ $invoice->userUnit->user->phone }}<br>
                        @endif
                        Email: {{ $invoice->userUnit->user->email }}
                    </div>
                </td>
                <td width="50%" class="text-right">
                    <div class="info-label">Invoice No: {{ $invoice->number }}</div>
                    <div class="info-text">
                        Date: {{ $invoice->created_at }}<br>
                    </div>
                </td>
            </tr>
        </table>

        @php
            $monthName = \Carbon\Carbon::create($invoice->year, $invoice->month, 1)->format('F Y');
            $itemName = \Illuminate\Support\Str::title(str_replace('_', ' ', $invoice->type));
            $waterReadings = $waterReadings ?? collect();
        @endphp
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    @if ($invoice->type == 'water')
                        <th>Reading (m³)</th>
                        <th>Usage (m³)</th>
                    @endif
                    <th>Month</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @if ($invoice->type == 'water' && $waterReadings->count() > 1)
                    @foreach ($waterReadings as $reading)
                        <tr>
                            <td>{{ ucfirst($reading->type) }} water</td>
                            <td>{{ number_format($reading->reading) }}</td>
                            <td>{{ number_format($reading->usage) }}</td>
                            <td>{{ $monthName }}</td>
                            <td class="text-right"><small>KES</small> {{ number_format($reading->bill, 2) }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td>{{ $itemName }}</td>
                        @if ($invoice->type == 'water')
                            <td>{{ $waterReadings->first() ? number_format($waterReadings->first()->reading) : '' }}</td>
                            <td>{{ $waterReadings->first() ? number_format($waterReadings->first()->usage) : '' }}</td>
                        @endif
                        <td>{{ $monthName }}</td>
                        <td class="text-right">
                            <small>KES</small> {{ number_format($invoice->amount, 2) }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <table class="totals-table">
            <tr>
                <td class="text-right">Total:</td>
                <td class="text-right">KES {{ number_format($invoice->amount, 2) }}</td>
            </tr>
            <tr>
                <td class="text-right" style="color: #16a34a;">Paid:</td>
                <td class="text-right" style="color: #16a34a;">KES {{ number_format($invoice->paid, 2) }}</td>
            </tr>
            <tr class="balance-row">
                <td class="text-right">Balance:</td>
                <td class="text-right">KES {{ number_format($invoice->balance, 2) }}</td>
            </tr>
        </table>

        <table style="margin-top: 40px; border-top: 1px solid #e5e7eb; padding-top: 20px;">
            <tr>
                <td width="100%">
                    <div class="info-label">Notes</div>
                    <div class="info-text" style="font-size: 11px;">
                        Please include your invoice number as the payment reference.
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer">
            <div class="thanks">Thank you for your tenancy!</div>
        </div>

        <div class="business-info">
            <div class="info-label">{{ $invoice->userUnit->unit->property->name }}</div>
            <div class="info-text">
                @if ($invoice->userUnit->unit->property->user?->email)
                    Email: {{ $invoice->userUnit->unit->property->user->email }}<br>
                @endif
                @if ($invoice->userUnit->unit->property->user?->phone)
                    Phone: {{ $invoice->userUnit->unit->property->user->phone }}
                @endif
            </div>
        </div>
    </div>
</body>

</html>
