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

        .contract-container {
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

        .contract-title {
            font-size: 24px;
            text-align: right;
            margin: 0;
            color: #111827;
            font-weight: bold;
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
        .bg-success {
            background-color: #16a34a;
            color: #ffffff;
        }

        .bg-warning {
            background-color: #f59e0b;
            color: #ffffff;
        }

        .bg-danger {
            background-color: #ef4444;
            color: #ffffff;
        }

        .bg-secondary {
            background-color: #6c757d;
            color: #ffffff;
        }

        /* Info Section */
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

        .text-capitalize {
            text-transform: capitalize;
        }

        /* Terms Section */
        .terms-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .terms-section h2 {
            font-size: 16px;
            margin: 0 0 8px;
        }

        .terms-section h3 {
            font-size: 14px;
            margin: 14px 0 6px;
            color: #111827;
        }

        .terms-section ol,
        .terms-section ul {
            margin: 0 0 8px;
            padding-left: 20px;
        }

        .terms-section li {
            margin-bottom: 4px;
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
    <div class="contract-container">
        <table class="header-table">
            <tr>
                <td>
                    <div class="logo">
                        <img src="{{ public_path('img/default-monochrome-black.svg') }}" alt="Logo"
                            style="height: 40px;">
                    </div>
                </td>
                <td class="text-right">
                    <h2 class="contract-title">TENANT CONTRACT</h2>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td width="50%">
                    <div class="info-label">Tenant Details</div>
                    <div class="info-text">
                        Tenant: {{ $contract->userUnit->user->name }}<br>
                        Unit: {{ $contract->userUnit->unit->name }}<br>
                        @if ($contract->userUnit->user->phone)
                            Phone: {{ $contract->userUnit->user->phone }}<br>
                        @endif
                        Email: {{ $contract->userUnit->user->email }}
                    </div>
                </td>
                <td width="50%" class="text-right">
                    <div class="info-label">Contract No: {{ $contract->number }}</div>
                    <div class="info-text">
                        Date: {{ $contract->created_at }}<br>
                        @php
                            $statusColor = match ($contract->status) {
                                'active' => 'bg-success',
                                'expired' => 'bg-warning',
                                'terminated' => 'bg-danger',
                                'pending' => 'bg-secondary',
                                default => '',
                            };
                        @endphp
                        <span class="status-badge {{ $statusColor }}">{{ $contract->status }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Detail</th>
                    <th class="text-right">Value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Contract Type</td>
                    <td class="text-right text-capitalize">
                        {{ str_replace('_', ' ', $contract->type) }}
                    </td>
                </tr>
                <tr>
                    <td>Start Date</td>
                    <td class="text-right">{{ $contract->start_date }}</td>
                </tr>
                <tr>
                    <td>End Date</td>
                    <td class="text-right">{{ $contract->end_date ?: 'Open ended' }}</td>
                </tr>
                <tr>
                    <td>Rent Amount</td>
                    <td class="text-right">
                        <small>KES</small> {{ number_format($contract->rent_amount, 2) }}
                    </td>
                </tr>
                <tr>
                    <td>Deposit Amount</td>
                    <td class="text-right">
                        <small>KES</small> {{ number_format($contract->deposit_amount, 2) }}
                    </td>
                </tr>
                <tr>
                    <td>Payment Frequency</td>
                    <td class="text-right text-capitalize">{{ $contract->payment_frequency }}</td>
                </tr>
                <tr>
                    <td>Notice Period</td>
                    <td class="text-right">{{ $contract->notice_period_days }} days</td>
                </tr>
                <tr>
                    <td>Auto Renew</td>
                    <td class="text-right">{{ $contract->auto_renew ? 'Yes' : 'No' }}</td>
                </tr>
                @if ($contract->signed_at)
                    <tr>
                        <td>Signed At</td>
                        <td class="text-right">{{ $contract->signed_at }}</td>
                    </tr>
                @endif
                @if ($contract->terminated_at)
                    <tr>
                        <td>Terminated At</td>
                        <td class="text-right" style="color: #ef4444;">{{ $contract->terminated_at }}</td>
                    </tr>
                @endif
                @if ($contract->termination_reason)
                    <tr>
                        <td>Termination Reason</td>
                        <td class="text-right" style="color: #ef4444;">{{ $contract->termination_reason }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        @if ($contract->terms)
            <div class="terms-section">
                <div class="info-label" style="margin-bottom: 10px;">Terms & Conditions</div>
                <div style="font-size: 12px; color: #4b5563;">
                    {!! \App\Models\Contract::sanitizeTerms($contract->terms) !!}
                </div>
            </div>
        @endif

        <div class="footer">
            <div class="thanks">Welcome to {{ $contract->userUnit->unit->property->name }}!</div>
        </div>

        <div class="business-info">
            <div class="info-label">{{ $contract->userUnit->unit->property->name }}</div>
            <div class="info-text">
                Email: {{ $contract->userUnit->unit->property->user?->email }}<br>
                Phone: {{ $contract->userUnit->unit->property->user?->phone }}
            </div>
        </div>
    </div>
</body>

</html>
