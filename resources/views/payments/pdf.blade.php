<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 13px;
            color: #333;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        .receipt-container {
            padding: 40px;
            background: #fff;
        }

        /* Tables for Layout */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        td {
            vertical-align: top;
        }

        /* Header Area */
        .header-table td {
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .receipt-title {
            font-size: 24px;
            text-align: right;
            margin: 0;
            color: #111827;
            font-weight: bold;
        }

        /* Payment Info Section */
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

        /* Details Table */
        .details-table {
            margin-top: 20px;
        }

        .details-table th {
            text-align: left;
            padding: 12px 8px;
            border-bottom: 2px solid #374151;
            color: #374151;
            font-size: 12px;
        }

        .details-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .text-right {
            text-align: right;
        }

        .text-success {
            color: #16a34a;
        }

        /* Total Row */
        .total-row {
            border-top: 2px solid #111827;
            font-weight: bold;
            font-size: 16px;
        }

        .total-row td {
            padding-top: 15px;
        }

        /* Notes Section */
        .notes-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        /* Footer */
        .footer {
            margin-top: 60px;
            text-align: center;
        }

        .thanks {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .business-info {
            text-align: right;
            margin-top: 40px;
        }
    </style>
</head>

<body>
    <div class="receipt-container">
        <table class="header-table">
            <tr>
                <td>
                    <div class="logo">
                        <img src="{{ public_path('img/default-monochrome-black.svg') }}" alt="Logo"
                            style="height: 40px;">
                    </div>
                </td>
                <td class="text-right">
                    <h2 class="receipt-title">RECEIPT</h2>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td width="50%">
                    <div class="info-label">Delivered To</div>
                    <div class="info-text">
                        Tenant: {{ $payment->userUnit->user->name }}<br>
                        Unit: {{ $payment->userUnit->unit->name }}, {{ $payment->userUnit->unit->property->name }}<br>
                        @if ($payment->userUnit->user->phone)
                            Phone: {{ $payment->userUnit->user->phone }}<br>
                        @endif
                        Email: {{ $payment->userUnit->user->email }}
                    </div>
                </td>
                <td width="50%" class="text-right">
                    <div class="info-label">Receipt No: {{ $payment->number }}</div>
                    <div class="info-text">
                        Date: {{ $payment->paid_on?->format('d M Y') ?? $payment->created_at }}<br>
                    </div>
                </td>
            </tr>
        </table>

        @php
            $amount = (float) $payment->amount;
            $period = $payment->month ? date('F', mktime(0, 0, 0, (int) $payment->month, 1)).' '.$payment->year : '';
        @endphp

        <table class="details-table">
            <thead>
                <tr>
                    <th>Channel</th>
                    <th>Transaction Reference</th>
                    <th>Paid On</th>
                    <th>For</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $payment->channel }}</td>
                    <td>{{ $payment->transaction_reference ?: '-' }}</td>
                    <td>{{ $payment->paid_on?->format('d M Y') ?? $payment->created_at }}</td>
                    <td>{{ $period }}</td>
                    <td class="text-right text-success">
                        <small>KES</small> {{ number_format($amount, 2) }}
                    </td>
                </tr>
                <tr class="total-row">
                    <td colspan="4">Total Paid</td>
                    <td class="text-right">KES {{ number_format($amount, 2) }}</td>
                </tr>
            </tbody>
        </table>


        <div class="footer">
            <div class="thanks">Thank you for your tenancy!</div>
        </div>

        <div class="business-info">
            <div class="info-label">{{ $payment->userUnit->unit->property->name }}</div>
            <div class="info-text">
                Email: {{ $payment->userUnit->unit->property->user?->email }}<br>
                Phone: {{ $payment->userUnit->unit->property->user?->phone }}
            </div>
        </div>
    </div>
</body>

</html>
