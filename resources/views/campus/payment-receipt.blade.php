<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Payment Receipt {{ $payment->receipt_number ?? '#' . $payment->id }} | {{ site_name() }}</title>
    <link rel="stylesheet" href="{{ asset('assets/front/css/bootstrap.min.css') }}">
    <style>
        body {
            background: #f1f5f9;
            color: #0f172a;
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 13.5px;
            line-height: 1.5;
            padding: 24px 12px;
        }
        .rcp-card {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .rcp-top-bar {
            height: 5px;
            background: linear-gradient(90deg, #013ba6 0%, #228ddd 100%);
        }
        .rcp-body {
            padding: 32px 36px;
        }
        .rcp-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 24px;
        }
        .rcp-brand-block {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .rcp-logo {
            height: 54px;
            width: auto;
            max-width: 120px;
            object-fit: contain;
        }
        .rcp-org-name {
            font-size: 17px;
            font-weight: 800;
            color: #013ba6;
            margin: 0 0 2px;
            line-height: 1.25;
        }
        .rcp-address {
            font-size: 12px;
            color: #475569;
            margin: 0;
            line-height: 1.45;
        }
        .rcp-meta {
            text-align: right;
            flex-shrink: 0;
        }
        .rcp-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
        }
        .rcp-number {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin: 2px 0 6px;
        }
        .rcp-table th {
            background: #f8fafc;
            color: #334155;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-color: #e2e8f0;
        }
        .rcp-table td {
            border-color: #e2e8f0;
            vertical-align: middle;
        }
        .rcp-summary-strip {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #013ba6;
            border-radius: 8px;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
        }
        .rcp-footer {
            margin-top: 24px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 11.5px;
            color: #64748b;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .rcp-card {
                border: none;
                border-radius: 0;
                box-shadow: none;
                max-width: 100%;
            }
            .rcp-body {
                padding: 18px 20px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $siteName = site_name();
    $logoUrl = branding_asset(
        ['primary_logo_path', 'logos.primary', 'dark_logo_path', 'logos.secondary'],
        'assets/front/img/logo/brand-logo-v3.png'
    );

    $branch = $payment->invoice?->branch ?? $payment->enrollment?->branch;
    $branchName = $branch?->name ?: 'Institute of Educational & Management Technologies (IEMT)';
    $branchAddress = $branch?->address ?: 'Kawawa Road, Kinondoni, P.O. Box 23409, Dar es Salaam, Tanzania';
    $branchPhone = $branch?->phone ?: '+255 22 266 8992';
    $branchEmail = $branch?->email ?: 'iemt@out.ac.tz';

    $studentName = $payment->applicant?->full_name
        ?? $payment->user?->name
        ?? $payment->invoice?->user?->name
        ?? $payment->enrollment?->user?->name
        ?? 'Student';
    $studentEmail = $payment->applicant?->email ?? $payment->user?->email ?? $payment->invoice?->user?->email;
    $studentPhone = $payment->applicant?->phone ?? $payment->user?->phone ?? $payment->invoice?->user?->phone;

    $courseTitle = $payment->invoice?->course?->title
        ?? $payment->enrollment?->course?->title
        ?? $payment->bundle?->title
        ?? 'Short Course Tuition';

    $topicId = $payment->course_topic_id ?? $payment->enrollment?->course_topic_id;
    $receiptTopic = $topicId ? \App\Models\CourseTopic::find($topicId) : null;

    $receiptNumber = $payment->receipt_number ?: ('RCP-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT));
    $txRef = $payment->transaction_id ?: $payment->pesapal_merchant_reference ?: $payment->pesapal_order_tracking_id ?: $receiptNumber;
    $statusLabel = strtolower((string) ($payment->verification_status ?: $payment->status ?: 'completed'));
    $isVerified = in_array($statusLabel, ['verified', 'completed', 'approved', 'paid'], true);
@endphp

<div class="rcp-card">
    <div class="rcp-top-bar"></div>
    <div class="rcp-body">
        {{-- Single Clean Logo + Official Institution Address + Receipt Meta --}}
        <div class="rcp-header">
            <div class="rcp-brand-block">
                <img src="{{ $logoUrl }}" alt="The Open University of Tanzania" class="rcp-logo" style="height: 62px; max-width: 150px;">
                <div>
                    <p class="rcp-address" style="margin-top: 2px;">
                        <strong style="color: #0f172a; font-size: 13px;">{{ $branchName }}</strong><br>
                        {{ $branchAddress }}<br>
                        Tel: {{ $branchPhone }} &bull; Email: {{ $branchEmail }}
                    </p>
                </div>
            </div>

            <div class="rcp-meta">
                <div class="rcp-label">Official Payment Receipt</div>
                <div class="rcp-number">{{ $receiptNumber }}</div>
                <div class="mb-2">
                    <span class="badge {{ $isVerified ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-1" style="font-size: 11px;">
                        {{ strtoupper($statusLabel) }}
                    </span>
                </div>
                <div class="small text-muted">
                    Date: <strong class="text-dark">{{ optional($payment->payment_date ?? $payment->paid_at ?? $payment->created_at)->format('M d, Y H:i') }}</strong>
                </div>
            </div>
        </div>

        {{-- Payer & Program Info --}}
        <div class="row mb-4 g-3">
            <div class="col-md-7">
                <div class="rcp-label mb-1">Received From</div>
                <div class="fw-bold fs-6 text-dark mb-1">{{ $studentName }}</div>
                <div class="small text-muted">
                    @if ($studentEmail){{ $studentEmail }}@endif
                    @if ($studentEmail && $studentPhone) &bull; @endif
                    @if ($studentPhone){{ $studentPhone }}@endif
                </div>
                <div class="small mt-2">
                    <span class="text-muted">Course:</span> <strong class="text-dark">{{ $courseTitle }}</strong>
                    @if ($receiptTopic)
                        <div class="text-primary fw-semibold">Module: {{ $receiptTopic->title }}</div>
                    @endif
                </div>
            </div>
            <div class="col-md-5 text-md-end small">
                <div class="rcp-label mb-1">Payment Details</div>
                @if ($payment->invoice?->invoice_number)
                    <div>Invoice #: <strong class="font-monospace text-dark">{{ $payment->invoice->invoice_number }}</strong></div>
                @endif
                <div>Method: <strong class="text-dark">{{ ucwords(str_replace('_', ' ', (string) ($payment->payment_method ?: 'offline'))) }}</strong></div>
                <div>Reference: <strong class="font-monospace text-dark">{{ $txRef }}</strong></div>
            </div>
        </div>

        {{-- Payment Line Table --}}
        <table class="table table-bordered rcp-table mb-4">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Transaction Reference</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 165px;">Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold text-dark">{{ $payment->notes ?: ($receiptTopic ? 'Module Tuition Payment' : 'Course Tuition Payment') }}</div>
                        <div class="small text-muted">{{ $courseTitle }}</div>
                    </td>
                    <td class="small font-monospace">{{ $txRef }}</td>
                    <td>
                        <span class="badge {{ $isVerified ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ ucfirst($statusLabel) }}
                        </span>
                    </td>
                    <td class="text-end fw-bold fs-6 text-success">{{ currency_format((float) $payment->amount) }}</td>
                </tr>
            </tbody>
        </table>

        @if ($payment->invoice)
            <div class="rcp-summary-strip mb-3">
                <span><span class="text-muted">Invoice Net:</span> <strong>{{ currency_format((float) $payment->invoice->net_amount) }}</strong></span>
                <span><span class="text-muted">Total Paid To Date:</span> <strong class="text-success">{{ currency_format((float) $payment->invoice->paid_amount) }}</strong></span>
                <span><span class="text-muted">Remaining Balance:</span> <strong class="text-primary">{{ currency_format((float) $payment->invoice->balance) }}</strong></span>
            </div>
        @endif

        {{-- Text-Only Official Footer (Zero Duplicate Logos) --}}
        <div class="rcp-footer">
            <span><strong>{{ $siteName }}</strong> &bull; The Open University of Tanzania</span>
            <span>Official system-generated payment receipt &bull; {{ $receiptNumber }}</span>
        </div>

        <div class="d-flex justify-content-between align-items-center no-print mt-4 pt-3 border-top">
            <button onclick="window.print()" class="btn btn-primary px-4 fw-semibold" style="background: #013ba6; border-color: #013ba6;">
                Print / Save PDF
            </button>
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary px-3">Back</a>
        </div>
    </div>
</div>
</body>
</html>
