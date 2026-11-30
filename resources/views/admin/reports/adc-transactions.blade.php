@extends('layouts.admin')

@section('title', 'ADC Wise Transactions (Wallet & Platform Fee Ledger)')
@section('page-title', 'ADC Wise Transactions')

@push('styles')
<style>
    .report-stat-card {
        border-radius: 12px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .report-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08) !important;
    }
    .table-tx-report th {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
        background-color: #f8fafc;
        vertical-align: middle;
        padding: 10px 12px;
    }
    .table-tx-report td {
        font-size: 0.82rem;
        vertical-align: middle;
        padding: 10px 12px;
    }
    .cat-pill {
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 20px;
        text-decoration: none;
        transition: all 0.15s ease-in-out;
    }
</style>
@endpush

@section('content')
@php
    $exportExcelUrl = route('admin.reports.adc-transactions.export', array_merge(request()->query(), ['format' => 'xlsx']));
    $exportCsvUrl = route('admin.reports.adc-transactions.export', array_merge(request()->query(), ['format' => 'csv']));
    $currentCategory = request('category', 'all');
@endphp

<div class="container-fluid p-0">

    <!-- Page Header with Action Buttons -->
    <x-admin.page-header title="ADC Wise Transactions"
        subtitle="Complete ledger of all ADC transactions — Daily Platform Fees (₹10), Orders, Top-ups, and Refunds."
        :actions="[
            [
                'type' => 'link',
                'label' => 'Export Excel (.xlsx)',
                'icon' => 'solar:file-download-bold-duotone',
                'url' => $exportExcelUrl,
                'btnClass' => 'btn-success fw-semibold shadow-sm',
            ],
            [
                'type' => 'link',
                'label' => 'Export CSV',
                'icon' => 'solar:document-text-bold-duotone',
                'url' => $exportCsvUrl,
                'btnClass' => 'btn-outline-success fw-semibold shadow-sm',
            ],
        ]" />

    <!-- Summary Statistics Cards -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Transactions Count -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm report-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="avatar-md bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3 fs-2 flex-shrink-0" style="width: 52px; height: 52px;">
                        <iconify-icon icon="solar:card-transfer-bold-duotone"></iconify-icon>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <span class="text-muted small fw-medium d-block text-uppercase">Total Transactions</span>
                        <h4 class="mb-0 fw-bold text-slate-800">{{ number_format($totalTransactionsCount) }}</h4>
                        <span class="text-muted fs-11">Across {{ number_format($distinctAdcsCount) }} distinct ADCs</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Daily Platform Fees (₹10 deductions) -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm report-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="avatar-md bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center me-3 fs-2 flex-shrink-0" style="width: 52px; height: 52px;">
                        <iconify-icon icon="solar:calendar-minimalistic-bold-duotone"></iconify-icon>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <span class="text-muted small fw-medium d-block text-uppercase">Platform Fee (₹10)</span>
                        <h4 class="mb-0 fw-bold text-danger">₹{{ number_format($platformFeeTotal, 2) }}</h4>
                        <span class="badge bg-danger-subtle text-danger fs-10 mt-1 py-0 px-1.5 rounded">{{ number_format($platformFeeCount) }} daily charges</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Total Debits -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm report-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="avatar-md bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center me-3 fs-2 flex-shrink-0" style="width: 52px; height: 52px;">
                        <iconify-icon icon="solar:arrow-down-bold-duotone"></iconify-icon>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <span class="text-muted small fw-medium d-block text-uppercase">Total Debited</span>
                        <h4 class="mb-0 fw-bold text-slate-800">₹{{ number_format($totalDebitAmount, 2) }}</h4>
                        <span class="text-muted fs-11">Platform fee + orders</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Total Credits -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm report-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="avatar-md bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center me-3 fs-2 flex-shrink-0" style="width: 52px; height: 52px;">
                        <iconify-icon icon="solar:arrow-up-bold-duotone"></iconify-icon>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <span class="text-muted small fw-medium d-block text-uppercase">Total Credited</span>
                        <h4 class="mb-0 fw-bold text-success">₹{{ number_format($totalCreditAmount, 2) }}</h4>
                        <span class="text-muted fs-11">Top-ups, refunds & cashback</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Category Filter Pills -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-2 d-flex align-items-center gap-2 flex-wrap">
            <span class="small fw-bold text-muted ps-2 me-1">Quick Filter:</span>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['category' => 'all'])) }}"
               class="cat-pill {{ $currentCategory === 'all' && !request('type') ? 'bg-primary text-white' : 'bg-light text-secondary border' }}">
                All Transactions
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['category' => 'platform_fee'])) }}"
               class="cat-pill {{ $currentCategory === 'platform_fee' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger border border-danger-subtle' }}">
                <iconify-icon icon="solar:calendar-minimalistic-bold-duotone" class="align-middle me-1"></iconify-icon>
                ₹10 Daily Platform Fee ({{ number_format($platformFeeCount) }})
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['type' => 'debit', 'category' => 'all'])) }}"
               class="cat-pill {{ request('type') === 'debit' && $currentCategory === 'all' ? 'bg-dark text-white' : 'bg-light text-secondary border' }}">
                <iconify-icon icon="solar:arrow-down-linear" class="align-middle me-1 text-danger"></iconify-icon>
                All Debits
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['type' => 'credit', 'category' => 'all'])) }}"
               class="cat-pill {{ request('type') === 'credit' && $currentCategory === 'all' ? 'bg-dark text-white' : 'bg-light text-secondary border' }}">
                <iconify-icon icon="solar:arrow-up-linear" class="align-middle me-1 text-success"></iconify-icon>
                All Credits
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['category' => 'orders'])) }}"
               class="cat-pill {{ $currentCategory === 'orders' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}">
                <iconify-icon icon="solar:cart-check-bold-duotone" class="align-middle me-1"></iconify-icon>
                Order Placements
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['category' => 'topup'])) }}"
               class="cat-pill {{ $currentCategory === 'topup' ? 'bg-success text-white' : 'bg-success-subtle text-success border border-success-subtle' }}">
                <iconify-icon icon="solar:wallet-money-bold-duotone" class="align-middle me-1"></iconify-icon>
                Wallet Recharges / Topups
            </a>

            <a href="{{ route('admin.reports.adc-transactions.index', array_merge(request()->except(['category', 'page', 'type']), ['category' => 'refund'])) }}"
               class="cat-pill {{ $currentCategory === 'refund' ? 'bg-info text-white' : 'bg-info-subtle text-info-emphasis border border-info-subtle' }}">
                <iconify-icon icon="solar:restart-bold-duotone" class="align-middle me-1"></iconify-icon>
                Refunds & Cancellations
            </a>
        </div>
    </div>

    <!-- Filters Form Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.adc-transactions.index') }}" class="row g-2 align-items-end">

                <!-- 1. Search Keyword -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small fw-bold text-slate-700 mb-1">Search Transaction</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="form-control form-control-sm border-start-0"
                            placeholder="ADC Name, Code, Order ID, UTR, Reason...">
                    </div>
                </div>

                <!-- 2. Select ADC -->
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold text-slate-700 mb-1">ADC Center</label>
                    <select name="adc_id" class="form-select form-select-sm">
                        <option value="">-- All ADCs --</option>
                        @foreach($adcList as $adcOption)
                            @php
                                $adcCodeVal = $adcOption->adcProfile?->adc_code ?: ($adcOption->adc_code ?: ('ADC' . str_pad($adcOption->id, 3, '0', STR_PAD_LEFT)));
                                $ascCodeVal = $adcOption->adcProfile?->code ?: ($adcOption->code ?: ('ASC' . str_pad($adcOption->id, 3, '0', STR_PAD_LEFT)));
                            @endphp
                            <option value="{{ $adcOption->id }}" {{ request('adc_id') == $adcOption->id ? 'selected' : '' }}>
                                {{ $adcOption->name }} ({{ $adcCodeVal }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Category Filter -->
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold text-slate-700 mb-1">Category / Reason</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="all" {{ request('category', 'all') == 'all' ? 'selected' : '' }}>-- All Categories --</option>
                        <option value="platform_fee" {{ request('category') == 'platform_fee' ? 'selected' : '' }}>Daily Platform Fee (₹10)</option>
                        <option value="orders" {{ request('category') == 'orders' ? 'selected' : '' }}>Order Placement (Debit)</option>
                        <option value="topup" {{ request('category') == 'topup' ? 'selected' : '' }}>Wallet Recharge (Credit)</option>
                        <option value="refund" {{ request('category') == 'refund' ? 'selected' : '' }}>Refund & Cancellations</option>
                        <option value="cashback" {{ request('category') == 'cashback' ? 'selected' : '' }}>Cashback Rewards</option>
                        <option value="debit_note" {{ request('category') == 'debit_note' ? 'selected' : '' }}>Debit Note Settlement</option>
                        <option value="transfer" {{ request('category') == 'transfer' ? 'selected' : '' }}>Software Fund Transfers</option>
                    </select>
                </div>

                <!-- 4. Month Filter -->
                <div class="col-lg-2 col-md-6">
                    <label class="form-label small fw-bold text-slate-700 mb-1">Billing Month</label>
                    <select name="month" class="form-select form-select-sm">
                        <option value="">-- All Months --</option>
                        @foreach($availableMonths as $m)
                            @php
                                $mLabel = \Carbon\Carbon::createFromFormat('Y-m', $m)->format('F Y');
                            @endphp
                            <option value="{{ $m }}" {{ request('month') == $m ? 'selected' : '' }}>
                                {{ $mLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 5. Per Page & Action Buttons -->
                <div class="col-lg-3 col-md-12 d-flex gap-2">
                    <div style="width: 85px;">
                        <label class="form-label small fw-bold text-slate-700 mb-1">Per Page</label>
                        <select name="per_page" class="form-select form-select-sm">
                            <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15</option>
                            <option value="25" {{ request('per_page', 25) == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label small d-block mb-1">&nbsp;</label>
                        <div class="d-flex gap-1">
                            <button type="submit" class="btn btn-sm btn-primary flex-grow-1" title="Apply Filter">
                                <iconify-icon icon="solar:filter-bold" class="align-middle me-1"></iconify-icon> Filter
                            </button>
                            <a href="{{ route('admin.reports.adc-transactions.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                                <iconify-icon icon="solar:refresh-linear" class="align-middle"></iconify-icon>
                            </a>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="fw-bold text-slate-800 mb-0 d-flex align-items-center">
                <iconify-icon icon="solar:card-transfer-bold-duotone" class="text-primary me-2 fs-20"></iconify-icon>
                ADC Wise Transactions Ledger ({{ number_format($transactions->total()) }})
            </h5>
            <span class="text-muted small">Showing {{ $transactions->firstItem() ?? 0 }} to {{ $transactions->lastItem() ?? 0 }} of {{ number_format($transactions->total()) }} records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-tx-report align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3 text-center" style="width: 60px;"># / TXN ID</th>
                            <th style="min-width: 140px;">Date & Time</th>
                            <th style="min-width: 220px;">ADC Center</th>
                            <th style="min-width: 170px;">Category</th>
                            <th style="min-width: 280px;">Deduction Purpose & Remarks</th>
                            <th class="text-center" style="width: 90px;">Type</th>
                            <th class="text-end" style="width: 110px;">Amount</th>
                            <th class="text-end" style="width: 120px;">Wallet Balance</th>
                            <th class="pe-3 text-center" style="width: 90px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $index => $tx)
                            @php
                                $user = $tx->user;
                                $profile = $user?->adcProfile;
                                $adcCode = $profile?->adc_code ?: ($user?->adc_code ?: ('ADC' . str_pad($tx->adc_id, 3, '0', STR_PAD_LEFT)));
                                $ascCode = $profile?->code ?: ($user?->code ?: ('ASC' . str_pad($tx->adc_id, 3, '0', STR_PAD_LEFT)));
                                $catInfo = \App\Http\Controllers\Admin\AdcTransactionReportController::categorizeTransaction($tx->description, $tx->type);
                                $walletBalance = (float) ($profile?->wallet_balance ?? 0.00);
                                $isActive = $user?->status === '1';
                            @endphp
                            <tr>
                                <!-- 1. TXN ID -->
                                <td class="ps-3 text-center">
                                    <span class="badge bg-light text-dark border font-monospace fs-11 px-2 py-1">
                                        #{{ $tx->id }}
                                    </span>
                                </td>

                                <!-- 2. Date & Time -->
                                <td>
                                    <strong class="text-slate-800 d-block fs-12 font-monospace">
                                        {{ $tx->created_at ? $tx->created_at->format('d M Y') : '—' }}
                                    </strong>
                                    <span class="text-muted small fs-11">
                                        {{ $tx->created_at ? $tx->created_at->format('h:i A') : '' }}
                                        <span class="text-slate-400">({{ $tx->created_at ? $tx->created_at->diffForHumans() : '' }})</span>
                                    </span>
                                </td>

                                <!-- 3. ADC Center ("Kiske Liye") -->
                                <td>
                                    <div class="d-flex flex-column">
                                        <div class="d-flex align-items-center gap-1">
                                            <strong class="text-slate-900 fs-13">{{ $user?->name ?? ('ADC #' . $tx->adc_id) }}</strong>
                                        </div>
                                        @if($profile?->company_name)
                                            <span class="text-muted small fs-11 text-truncate" style="max-width: 240px;">
                                                {{ $profile->company_name }}
                                            </span>
                                        @endif
                                        <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                            <span class="badge bg-primary-subtle text-primary font-monospace fs-10 px-1.5 py-0.5 border border-primary-subtle">
                                                {{ $adcCode }}
                                            </span>
                                            <span class="badge bg-info-subtle text-info font-monospace fs-10 px-1.5 py-0.5 border border-info-subtle">
                                                {{ $ascCode }}
                                            </span>
                                            @if($user?->mobile || $profile?->official_phone)
                                                <span class="text-muted fs-11 ms-1">
                                                    <iconify-icon icon="solar:phone-linear" class="align-middle"></iconify-icon>
                                                    {{ $user?->mobile ?: $profile?->official_phone }}
                                                </span>
                                            @endif
                                            @if($profile?->district || $profile?->state)
                                                <span class="text-muted fs-11">
                                                    &bull; {{ $profile->district ?: $profile->state }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- 4. Category ("Qu ho rha hai") -->
                                <td>
                                    <span class="badge {{ $catInfo['badge_class'] }} d-inline-flex align-items-center gap-1 px-2 py-1 fs-11">
                                        <iconify-icon icon="{{ $catInfo['icon'] }}" class="fs-13"></iconify-icon>
                                        <span>{{ $catInfo['label'] }}</span>
                                    </span>
                                </td>

                                <!-- 5. Deduction Purpose & Remarks ("Qu ho rha hai Deduction") -->
                                <td>
                                    <div style="max-width: 380px; white-space: normal;">
                                        <span class="d-block text-slate-800 fw-semibold fs-12 mb-0.5">
                                            {{ $catInfo['reason'] }}
                                        </span>
                                        <span class="text-muted small fs-11 d-block text-break">
                                            {{ $tx->description }}
                                        </span>
                                    </div>
                                </td>

                                <!-- 6. Type (Debit / Credit) -->
                                <td class="text-center">
                                    @if($tx->type === 'debit')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fs-11 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:arrow-down-linear" class="fs-12"></iconify-icon> DEBIT
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-11 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:arrow-up-linear" class="fs-12"></iconify-icon> CREDIT
                                        </span>
                                    @endif
                                </td>

                                <!-- 7. Amount -->
                                <td class="text-end">
                                    @if($tx->type === 'debit')
                                        <span class="fw-bold text-danger fs-14 font-monospace">-₹{{ number_format($tx->amount, 2) }}</span>
                                    @else
                                        <span class="fw-bold text-success fs-14 font-monospace">+₹{{ number_format($tx->amount, 2) }}</span>
                                    @endif
                                </td>

                                <!-- 8. Wallet Balance -->
                                <td class="text-end">
                                    <span class="fw-semibold font-monospace {{ $walletBalance <= 0 ? 'text-danger' : 'text-slate-800' }}">
                                        ₹{{ number_format($walletBalance, 2) }}
                                    </span>
                                </td>

                                <!-- 9. Status -->
                                <td class="pe-3 text-center">
                                    @if($isActive)
                                        <span class="badge bg-success-subtle text-success px-2 py-0.5 fs-11">Active</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger px-2 py-0.5 fs-11" title="{{ $profile?->deactivation_reason ?? 'Deactivated' }}">Deactivated</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="text-muted">
                                        <iconify-icon icon="solar:bill-cross-bold-duotone" class="fs-48 text-muted mb-2"></iconify-icon>
                                        <p class="mb-1 fw-semibold fs-15">No ADC Wallet Transactions Found</p>
                                        <span class="small">Try adjusting search keyword, category, or date filters.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($transactions->hasPages())
            <div class="card-footer bg-white py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="text-muted small">
                    Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}
                </span>
                <div>
                    {{ $transactions->links() }}
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
