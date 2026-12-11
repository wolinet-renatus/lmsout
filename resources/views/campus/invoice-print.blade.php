<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} | {{ site_name() }}</title>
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
        .inv-card {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .inv-top-bar {
            height: 5px;
            background: linear-gradient(90deg, #013ba6 0%, #228ddd 100%);
        }
        .inv-body {
            padding: 32px 36px;
        }
        .inv-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 24px;
        }
        .inv-brand-block {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .inv-logo {
            height: 54px;
            width: auto;
            max-width: 120px;
            object-fit: contain;
        }
        .inv-org-name {
            font-size: 17px;
            font-weight: 800;
            color: #013ba6;
            margin: 0 0 2px;
            line-height: 1.25;
        }
        .inv-address {
            font-size: 12px;
            color: #475569;
            margin: 0;
            line-height: 1.45;
        }
        .inv-meta {
            text-align: right;
            flex-shrink: 0;
        }
        .inv-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
        }
        .inv-number {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            margin: 2px 0 6px;
        }
        .inv-table th {
            background: #f8fafc;
            color: #334155;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-color: #e2e8f0;
        }
        .inv-table td {
            border-color: #e2e8f0;
            vertical-align: middle;
        }
        .inv-balance-row td {
            background: #f0f6ff;
            color: #013ba6;
        }
        .inv-footer {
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
            .inv-card {
                border: none;
                border-radius: 0;
                box-shadow: none;
                max-width: 100%;
            }
            .inv-body {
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
    $status = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
    $statusBadgeClass = $status === 'paid'
        ? 'bg-success'
        : ($status === 'partial' ? 'bg-warning text-dark' : 'bg-danger');

    $branchName = $invoice->branch?->name ?: 'Institute of Educational & Management Technologies (IEMT)';
    $branchAddress = $invoice->branch?->address ?: 'Kawawa Road, Kinondoni, P.O. Box 23409, Dar es Salaam, Tanzania';
    $branchPhone = $invoice->branch?->phone ?: '+255 22 266 8992';
    $branchEmail = $invoice->branch?->email ?: 'iemt@out.ac.tz';

    $studentName = $invoice->user?->name ?? $invoice->applicant?->full_name ?? 'Student';
    $studentEmail = $invoice->user?->email ?? $invoice->applicant?->email ?? null;
    $studentPhone = $invoice->applicant?->phone ?? $invoice->user?->phone ?? null;
    $studentAddress = $invoice->applicant?->home_address ?? $invoice->user?->address ?? null;

    $topicId = $invoice->enrollment?->course_topic_id
        ?? $invoice->payments->first(fn ($p) => ! empty($p->course_topic_id))?->course_topic_id;
    $invoiceTopic = $topicId ? \App\Models\CourseTopic::find($topicId) : null;

    $deliveryMode = $invoice->course ? ucwords(str_replace('_', ' ', (string) ($invoice->course->delivery_mode ?? 'online'))) : 'Online';
    $venueName = $invoice->enrollment?->venue?->name;
    $completedPayments = $invoice->payments->sortByDesc('created_at');
@endphp

<div class="inv-card">
    <div class="inv-top-bar"></div>
    <div class="inv-body">
        {{-- Single Clean Logo + Institution Address + Invoice Meta --}}
        <div class="inv-header">
            <div class="inv-brand-block">
                <img src="{{ $logoUrl }}" alt="The Open University of Tanzania" class="inv-logo" style="height: 62px; max-width: 150px;">
                <div>
                    <p class="inv-address" style="margin-top: 2px;">
                        <strong style="color: #0f172a; font-size: 13px;">{{ $branchName }}</strong><br>
                        {{ $branchAddress }}<br>
                        Tel: {{ $branchPhone }} &bull; Email: {{ $branchEmail }}
                    </p>
                </div>
            </div>

            <div class="inv-meta">
                <div class="inv-label">Official Tuition Invoice</div>
                <div class="inv-number">{{ $invoice->invoice_number }}</div>
                <div class="mb-2">
                    <span class="badge {{ $statusBadgeClass }} px-3 py-1" style="font-size: 11px;">{{ strtoupper($status) }}</span>
                </div>
                <div class="small text-muted">
                    Issued: <strong class="text-dark">{{ optional($invoice->issued_at ?? $invoice->created_at)->format('M d, Y') }}</strong>
                    @if ($invoice->due_date)
                        <br>Due Date: <strong class="text-dark">{{ optional($invoice->due_date)->format('M d, Y') }}</strong>
                    @endif
                </div>
            </div>
        </div>

        {{-- Billed To + QR Verification --}}
        <div class="row align-items-center mb-4">
            <div class="col-8">
                <div class="inv-label mb-1">Billed To</div>
                <div class="fw-bold fs-6 text-dark mb-1">{{ $studentName }}</div>
                @if ($studentAddress)
                    <div class="small text-muted">{{ $studentAddress }}</div>
                @endif
                <div class="small text-muted">
                    @if ($studentEmail){{ $studentEmail }}@endif
                    @if ($studentEmail && $studentPhone) &bull; @endif
                    @if ($studentPhone){{ $studentPhone }}@endif
                </div>
                @if ($invoice->applicant?->application_number)
                    <div class="small text-muted mt-1">Application Ref: <strong class="text-dark">{{ $invoice->applicant->application_number }}</strong></div>
                @endif
            </div>
            <div class="col-4 text-end">
                @if (! empty($qr))
                    <div class="d-inline-block p-1 bg-white rounded border">
                        <img src="{{ $qr }}" alt="Verify Invoice QR" style="width: 88px; height: 88px; display: block;">
                    </div>
                    <div class="text-muted mt-1" style="font-size: 10.5px;">Scan to verify authenticity</div>
                @endif
            </div>
        </div>

        {{-- Line Items --}}
        <table class="table table-bordered inv-table mb-4">
            <thead>
                <tr>
                    <th>Course / Program Description</th>
                    <th>Delivery &amp; Plan</th>
                    <th class="text-end" style="width: 170px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-bold text-dark">{{ $invoice->course?->title ?? 'Short Course Tuition' }}</div>
                        @if ($invoiceTopic)
                            <div class="small text-primary fw-semibold mt-1">Module: {{ $invoiceTopic->title }}</div>
                        @endif
                        @if ($venueName)
                            <div class="small text-muted">Venue: {{ $venueName }}</div>
                        @endif
                    </td>
                    <td class="small">
                        <div><strong>{{ $deliveryMode }}</strong></div>
                        <div class="text-muted">Plan: {{ $invoiceTopic ? 'Pay-Per-Module' : ucfirst((string) ($invoice->installment_plan ?: 'Full')) }}</div>
                        @if ($invoice->enrollment?->start_date)
                            <div class="text-muted">Start: {{ optional($invoice->enrollment->start_date)->format('M d, Y') }}</div>
                        @endif
                    </td>
                    <td class="text-end fw-semibold">{{ currency_format((float) $invoice->total_amount) }}</td>
                </tr>
                @if ((float) $invoice->discount_amount > 0)
                    <tr>
                        <td colspan="2" class="text-end text-muted">Discount / Waiver</td>
                        <td class="text-end text-success fw-semibold">-{{ currency_format((float) $invoice->discount_amount) }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="2" class="text-end fw-bold">Net Payable</td>
                    <td class="text-end fw-bold">{{ currency_format((float) $invoice->net_amount) }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="text-end text-muted">Total Paid</td>
                    <td class="text-end text-success fw-semibold">{{ currency_format((float) $invoice->paid_amount) }}</td>
                </tr>
                <tr class="inv-balance-row">
                    <td colspan="2" class="text-end fw-bold">Balance Due</td>
                    <td class="text-end fw-bold fs-6">{{ currency_format((float) $invoice->balance) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Recorded Payments History --}}
        @if ($completedPayments->isNotEmpty())
            <div class="inv-label mb-2">Payment Transactions</div>
            <table class="table table-sm table-bordered inv-table mb-4">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Reference / Transaction ID</th>
                        <th>Status</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($completedPayments as $pmt)
                        @php
                            $pmtRef = $pmt->transaction_id ?: $pmt->pesapal_merchant_reference ?: $pmt->pesapal_order_tracking_id ?: ('PMT-' . $pmt->id);
                        @endphp
                        <tr>
                            <td class="small">{{ optional($pmt->paid_at ?? $pmt->created_at)->format('M d, Y H:i') }}</td>
                            <td class="small">{{ ucfirst(str_replace('_', ' ', (string) $pmt->payment_method)) }}</td>
                            <td class="small font-monospace">{{ $pmtRef }}</td>
                            <td class="small">
                                <span class="badge {{ $pmt->status === 'completed' ? 'bg-success' : ($pmt->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ ucfirst((string) $pmt->status) }}
                                </span>
                            </td>
                            <td class="text-end small fw-semibold">{{ currency_format((float) $pmt->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Installment Schedule (if configured) --}}
        @if ($invoice->paymentSchedules->isNotEmpty())
            <div class="inv-label mb-2">Installment Schedule</div>
            <table class="table table-sm table-bordered inv-table mb-4">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Installment</th>
                        <th>Due Date</th>
                        <th class="text-end">Amount Due</th>
                        <th class="text-end">Paid</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->paymentSchedules as $s)
                        <tr>
                            <td class="small">{{ $s->installment_number }}</td>
                            <td class="small">{{ $s->installment_label }}</td>
                            <td class="small">{{ optional($s->due_date)->format('M d, Y') }}</td>
                            <td class="text-end small">{{ currency_format((float) $s->amount_due) }}</td>
                            <td class="text-end small">{{ currency_format((float) $s->amount_paid) }}</td>
                            <td class="small">{{ ucfirst((string) $s->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Text-Only Official Footer (No Duplicate Logos) --}}
        <div class="inv-footer">
            <span><strong>{{ $siteName }}</strong> &bull; The Open University of Tanzania</span>
            <span>System-generated official invoice &bull; Ref: {{ $invoice->invoice_number }}</span>
        </div>

        <div class="d-flex justify-content-between align-items-center no-print mt-4 pt-3 border-top">
            <button onclick="window.print()" class="btn btn-primary px-4 fw-semibold" style="background: #013ba6; border-color: #013ba6;">
                Print / Save PDF
            </button>
            <a href="javascript:window.close()" class="btn btn-outline-secondary px-3">Close</a>
        </div>
    </div>
</div>
</body>
</html>
