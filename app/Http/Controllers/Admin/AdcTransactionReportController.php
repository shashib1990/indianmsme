<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdcProfile;
use App\Models\AdcWallet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AdcTransactionReportController extends Controller
{
    /**
     * Display ADC Wise Transactions Report page
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 25;
        }

        $baseQuery = $this->buildTransactionsQuery($request);

        // Overall summary KPI stats
        $totalTransactionsCount = (clone $baseQuery)->count();
        $totalDebitAmount = (float) (clone $baseQuery)->where('adc_wallets.type', 'debit')->sum('adc_wallets.amount');
        $totalCreditAmount = (float) (clone $baseQuery)->where('adc_wallets.type', 'credit')->sum('adc_wallets.amount');

        // Platform fee specific stats
        $platformFeeQuery = (clone $baseQuery)
            ->where('adc_wallets.type', 'debit')
            ->where(function ($q) {
                $q->where('adc_wallets.description', 'like', '%platform%')
                  ->orWhere('adc_wallets.description', 'like', '%Daily platform fee%')
                  ->orWhere('adc_wallets.description', 'like', '%daily fee%');
            });

        $platformFeeCount = (clone $platformFeeQuery)->count();
        $platformFeeTotal = (float) (clone $platformFeeQuery)->sum('adc_wallets.amount');

        // Total distinct ADCs in filtered transactions
        $distinctAdcsCount = (clone $baseQuery)->distinct()->count('adc_wallets.adc_id');

        // Paginated transactions
        $transactions = $baseQuery
            ->paginate($perPage)
            ->withQueryString();

        // ADC List for filter dropdown
        $adcList = User::where('role', 'adc')
            ->with('adcProfile')
            ->orderBy('name')
            ->get();

        // Available Months list
        $availableMonths = DB::table('adc_wallets')
            ->selectRaw("DISTINCT DATE_FORMAT(created_at, '%Y-%m') as m")
            ->orderBy('m', 'desc')
            ->pluck('m');

        return view('admin.reports.adc-transactions', compact(
            'transactions',
            'totalTransactionsCount',
            'totalDebitAmount',
            'totalCreditAmount',
            'platformFeeCount',
            'platformFeeTotal',
            'distinctAdcsCount',
            'adcList',
            'availableMonths',
            'perPage'
        ));
    }

    /**
     * Export ADC Wise Transactions (Excel .xlsx or CSV)
     */
    public function export(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $format = strtolower($request->input('format', 'xlsx'));
        $baseQuery = $this->buildTransactionsQuery($request);

        $items = $baseQuery->get();

        $headersList = [
            'S.No',
            'Transaction ID',
            'Date & Time',
            'ADC Name',
            'ADC Code',
            'ASC Code',
            'Company / Trade Name',
            'Phone',
            'Email',
            'State',
            'District',
            'Category',
            'Deduction Reason / Purpose',
            'Full Description / Remarks',
            'Type',
            'Amount (₹)',
            'Wallet Balance (₹)',
            'Status',
        ];

        $serial = 1;
        $rowsData = [];
        $sumDebit = 0;
        $sumCredit = 0;

        foreach ($items as $item) {
            $user = $item->user;
            $profile = $user?->adcProfile;

            $amount = (float) $item->amount;
            if ($item->type === 'debit') {
                $sumDebit += $amount;
            } else {
                $sumCredit += $amount;
            }

            $adcCode = $profile?->adc_code ?: ($user?->adc_code ?: ('ADC' . str_pad($item->adc_id, 3, '0', STR_PAD_LEFT)));
            $ascCode = $profile?->code ?: ($user?->code ?: ('ASC' . str_pad($item->adc_id, 3, '0', STR_PAD_LEFT)));
            $catInfo = self::categorizeTransaction($item->description, $item->type);
            $walletBalance = (float) ($profile?->wallet_balance ?? 0.00);
            $isActive = $user ? ($user->status === '1' ? 'Active' : 'Inactive / Deactivated') : 'N/A';

            $rowsData[] = [
                $serial++,
                'TXN-' . $item->id,
                $item->created_at ? $item->created_at->format('d M Y, h:i A') : '—',
                $user?->name ?? ('ADC #' . $item->adc_id),
                $adcCode,
                $ascCode,
                $profile?->company_name ?? $profile?->trade_name ?? '—',
                $user?->mobile ?? $profile?->official_phone ?? '—',
                $user?->email ?? $profile?->official_email ?? '—',
                $profile?->state ?? '—',
                $profile?->district ?? '—',
                $catInfo['label'],
                $catInfo['reason'],
                $item->description ?? '—',
                strtoupper($item->type),
                $amount,
                $walletBalance,
                $isActive,
            ];
        }

        $filenameBase = 'adc_wise_transactions_ledger_' . date('Ymd_His');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headersList, $rowsData) {
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF"); // UTF-8 BOM
                fputcsv($output, $headersList);

                foreach ($rowsData as $row) {
                    fputcsv($output, $row);
                }

                fclose($output);
            }, $filenameBase . '.csv', [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filenameBase . '.csv"',
                'Pragma'              => 'no-cache',
                'Expires'             => '0',
            ]);
        }

        // Excel .xlsx
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('ADC Transactions');

        // Headers
        $sheet->fromArray($headersList, null, 'A1');

        // Style Header (A1 to R1)
        $sheet->getStyle('A1:R1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));
        $sheet->getStyle('A1:R1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0284C7'); // light-blue-600
        $sheet->getStyle('A1:R1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Data Rows
        if (!empty($rowsData)) {
            $sheet->fromArray($rowsData, null, 'A2');
            $lastRow = count($rowsData) + 1;

            // Numeric Formats
            $sheet->getStyle('P2:Q' . $lastRow)->getNumberFormat()->setFormatCode('#,##0.00');

            // Summary Totals Row
            $summaryRow = $lastRow + 2;
            $sheet->setCellValue('A' . $summaryRow, 'TOTAL');
            $sheet->setCellValue('B' . $summaryRow, count($rowsData) . ' Transactions');
            $sheet->setCellValue('O' . $summaryRow, 'Total Debit / Credit');
            $sheet->setCellValue('P' . $summaryRow, $sumDebit);
            $sheet->setCellValue('Q' . $summaryRow, $sumCredit);

            $sheet->getStyle('A' . $summaryRow . ':R' . $summaryRow)->getFont()->setBold(true);
            $sheet->getStyle('A' . $summaryRow . ':R' . $summaryRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
            $sheet->getStyle('P' . $summaryRow . ':Q' . $summaryRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $columnWidths = [
            'A' => 8,   // S.No
            'B' => 16,  // Transaction ID
            'C' => 20,  // Date & Time
            'D' => 24,  // ADC Name
            'E' => 14,  // ADC Code
            'F' => 14,  // ASC Code
            'G' => 26,  // Company
            'H' => 16,  // Phone
            'I' => 26,  // Email
            'J' => 18,  // State
            'K' => 18,  // District
            'L' => 24,  // Category
            'M' => 35,  // Deduction Reason
            'N' => 45,  // Full Description
            'O' => 12,  // Type
            'P' => 18,  // Amount
            'Q' => 20,  // Wallet Balance
            'R' => 15,  // Status
        ];

        foreach ($columnWidths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $filenameBase . '.xlsx', [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filenameBase . '.xlsx"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Build base query for individual ADC transactions
     */
    public function buildTransactionsQuery(Request $request)
    {
        $query = AdcWallet::query()
            ->with(['user.adcProfile'])
            ->latest('adc_wallets.id');

        // Filter: Specific ADC
        if ($request->filled('adc_id')) {
            $query->where('adc_wallets.adc_id', $request->input('adc_id'));
        }

        // Filter: Month (e.g. 2026-11)
        if ($request->filled('month')) {
            $query->whereRaw("DATE_FORMAT(adc_wallets.created_at, '%Y-%m') = ?", [$request->input('month')]);
        }

        // Filter: Date Range (From - To)
        if ($request->filled('from_date')) {
            $query->whereDate('adc_wallets.created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('adc_wallets.created_at', '<=', $request->input('to_date'));
        }

        // Filter: Category / Deduction Purpose
        $category = $request->input('category', 'all');
        if ($category === 'platform_fee') {
            $query->where('adc_wallets.type', 'debit')->where(function ($q) {
                $q->where('adc_wallets.description', 'like', '%platform%')
                  ->orWhere('adc_wallets.description', 'like', '%Daily platform fee%')
                  ->orWhere('adc_wallets.description', 'like', '%daily fee%');
            });
        } elseif ($category === 'orders') {
            $query->where(function ($q) {
                $q->where('adc_wallets.description', 'like', '%Order%')
                  ->where(function ($sub) {
                      $sub->where('adc_wallets.description', 'like', '%placed%')
                          ->orWhere('adc_wallets.type', 'debit');
                  });
            });
        } elseif ($category === 'topup') {
            $query->where(function ($q) {
                $q->where('adc_wallets.description', 'like', '%topup%')
                  ->orWhere('adc_wallets.description', 'like', '%recharge%')
                  ->orWhere('adc_wallets.description', 'like', '%utr:%');
            });
        } elseif ($category === 'refund') {
            $query->where(function ($q) {
                $q->where('adc_wallets.description', 'like', '%Refund%')
                  ->orWhere('adc_wallets.description', 'like', '%cancellation%')
                  ->orWhere('adc_wallets.description', 'like', '%cancelled%');
            });
        } elseif ($category === 'cashback') {
            $query->where('adc_wallets.description', 'like', '%cashback%');
        } elseif ($category === 'debit_note') {
            $query->where('adc_wallets.description', 'like', '%debit note%');
        } elseif ($category === 'transfer') {
            $query->where('adc_wallets.description', 'like', '%transfer%');
        }

        // Filter: Transaction Type (Debit / Credit)
        // If a specific category is chosen (e.g. orders, platform_fee, topup, refund),
        // let the category govern the results so stale/conflicting 'type' query param does not zero out records
        if ($category === 'all' && $request->filled('type') && in_array($request->input('type'), ['debit', 'credit'])) {
            $query->where('adc_wallets.type', $request->input('type'));
        }

        // Filter: Search Keyword
        $searchTerm = trim($request->input('search', ''));
        if (!empty($searchTerm)) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('adc_wallets.description', 'like', "%{$searchTerm}%")
                  ->orWhere('adc_wallets.amount', 'like', "%{$searchTerm}%")
                  ->orWhere('adc_wallets.id', 'like', "%{$searchTerm}%")
                  ->orWhereHas('user', function ($userQ) use ($searchTerm) {
                      $userQ->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('email', 'like', "%{$searchTerm}%")
                            ->orWhere('mobile', 'like', "%{$searchTerm}%")
                            ->orWhereHas('adcProfile', function ($profQ) use ($searchTerm) {
                                $profQ->where('adc_code', 'like', "%{$searchTerm}%")
                                      ->orWhere('code', 'like', "%{$searchTerm}%")
                                      ->orWhere('company_name', 'like', "%{$searchTerm}%")
                                      ->orWhere('trade_name', 'like', "%{$searchTerm}%")
                                      ->orWhere('district', 'like', "%{$searchTerm}%")
                                      ->orWhere('state', 'like', "%{$searchTerm}%");
                            });
                  });
            });
        }

        return $query;
    }

    /**
     * Categorize ADC wallet transaction and return label, icon, badge styling, and deduction reason
     */
    public static function categorizeTransaction(?string $desc, ?string $type): array
    {
        $clean = strtolower($desc ?? '');
        if (str_contains($clean, 'platform') || str_contains($clean, 'daily fee')) {
            return [
                'key' => 'platform_fee',
                'label' => 'Daily Platform Fee (₹10)',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'solar:calendar-minimalistic-bold-duotone',
                'reason' => 'Daily platform operational charge (₹10/day for active ADC centers with sales)',
            ];
        } elseif (str_contains($clean, 'order') && (str_contains($clean, 'placed') || $type === 'debit')) {
            return [
                'key' => 'order',
                'label' => 'Order Placement',
                'badge_class' => 'bg-warning-subtle text-warning border border-warning-subtle',
                'icon' => 'solar:cart-check-bold-duotone',
                'reason' => 'Wallet deduction for purchase order placed by ADC',
            ];
        } elseif (str_contains($clean, 'refund') || str_contains($clean, 'cancellation') || str_contains($clean, 'cancelled')) {
            return [
                'key' => 'refund',
                'label' => 'Order Refund',
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'icon' => 'solar:restart-bold-duotone',
                'reason' => 'Refund credited back to wallet for cancelled/declined order items',
            ];
        } elseif (str_contains($clean, 'topup') || str_contains($clean, 'recharge') || str_contains($clean, 'utr:')) {
            return [
                'key' => 'topup',
                'label' => 'Wallet Recharge',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'solar:wallet-money-bold-duotone',
                'reason' => 'Funds credited to wallet via bank topup / admin recharge approval',
            ];
        } elseif (str_contains($clean, 'cashback')) {
            return [
                'key' => 'cashback',
                'label' => 'Cashback Reward',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'solar:gift-bold-duotone',
                'reason' => 'Promotional cashback incentive credited to ADC wallet',
            ];
        } elseif (str_contains($clean, 'debit note')) {
            return [
                'key' => 'debit_note',
                'label' => 'Debit Note Settlement',
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'icon' => 'solar:document-text-bold-duotone',
                'reason' => 'Settlement received against Debit Note from seller',
            ];
        } elseif (str_contains($clean, 'transfer')) {
            return [
                'key' => 'transfer',
                'label' => 'Fund Transfer',
                'badge_class' => 'bg-dark-subtle text-dark border border-dark-subtle',
                'icon' => 'solar:transfer-horizontal-bold-duotone',
                'reason' => 'Fund transfer between old and new software system',
            ];
        } elseif (str_contains($clean, 'excess stock')) {
            return [
                'key' => 'excess_stock',
                'label' => 'Excess Stock Payment',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'solar:box-minimalistic-bold-duotone',
                'reason' => 'Payment adjustment for excess stock invoice',
            ];
        }

        return [
            'key' => 'other',
            'label' => $type === 'credit' ? 'Wallet Credit' : 'Wallet Debit',
            'badge_class' => 'bg-light text-secondary border',
            'icon' => 'solar:bill-list-bold-duotone',
            'reason' => 'General wallet transaction',
        ];
    }
}
