<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\BusinessSetting;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class DailyCashRecapService
{
    /**
     * Compute comprehensive daily cash and operational recap for a given date.
     *
     * @return array<string, mixed>
     */
    public function getRecapForDate(string|Carbon $date): array
    {
        $target = is_string($date) ? Carbon::parse($date) : $date->copy();

        return $this->getRecapForRange(
            $target->copy()->startOfDay(),
            $target->copy()->endOfDay(),
            'daily'
        );
    }

    /**
     * Compute comprehensive monthly cash and operational recap for a given YYYY-MM month.
     *
     * @return array<string, mixed>
     */
    public function getRecapForMonth(string $yearMonth): array
    {
        try {
            $start = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        } catch (\Throwable) {
            $start = now()->startOfMonth();
        }

        return $this->getRecapForRange(
            $start->copy()->startOfMonth(),
            $start->copy()->endOfMonth(),
            'monthly'
        );
    }

    /**
     * Compute comprehensive cash, income detail, expense detail, and operational recap for a date range.
     *
     * @return array<string, mixed>
     */
    public function getRecapForRange(Carbon $startDate, Carbon $endDate, string $mode = 'daily'): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $startString = $start->toDateString();
        $endString = $end->toDateString();

        // 1. Inward Payments (income details)
        $payments = Payment::with(['transaction.customer'])
            ->whereBetween('paid_at', [$start, $end])
            ->where('payment_status', 'completed')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $methodOf = static function (Payment $payment): string {
            return $payment->payment_method instanceof PaymentMethod
                ? $payment->payment_method->value
                : (string) $payment->payment_method;
        };

        $methodLabelOf = static function (string $method): string {
            return match ($method) {
                'cash' => 'Tunai',
                'qris' => 'QRIS',
                'bank_transfer' => 'Transfer Bank',
                'ewallet', 'e_wallet' => 'E-Wallet',
                default => ucfirst(str_replace('_', ' ', $method)),
            };
        };

        $cashPayments = (float) $payments->filter(fn (Payment $p) => $methodOf($p) === 'cash')->sum('amount');
        $qrisPayments = (float) $payments->filter(fn (Payment $p) => $methodOf($p) === 'qris')->sum('amount');
        $transferPayments = (float) $payments->filter(fn (Payment $p) => $methodOf($p) === 'bank_transfer')->sum('amount');
        $ewalletPayments = (float) $payments->filter(fn (Payment $p) => in_array($methodOf($p), ['ewallet', 'e_wallet'], true))->sum('amount');
        $digitalPayments = $qrisPayments + $transferPayments + $ewalletPayments;
        $totalPaymentsReceived = $cashPayments + $digitalPayments;

        // 2. Outward Operational Expenses
        $expenses = Expense::whereDate('expense_date', '>=', $startString)
            ->whereDate('expense_date', '<=', $endString)
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $cashExpenses = (float) $expenses->where('payment_method', 'cash')->sum('amount');
        $transferExpenses = (float) $expenses->where('payment_method', '!=', 'cash')->sum('amount');
        $totalExpensesDisbursed = $cashExpenses + $transferExpenses;

        // 3. Net Cash & Overall Balance
        $netCashOnHand = $cashPayments - $cashExpenses;
        $netTotalBalance = $totalPaymentsReceived - $totalExpensesDisbursed;

        // 4. Intake Transactions in Range
        $transactions = Transaction::with('items')
            ->whereBetween('intake_at', [$start, $end])
            ->get();

        $totalOrdersCount = $transactions->count();
        $totalInvoicedTurnover = (float) $transactions->sum('total_amount');
        $newReceivablesCreated = (float) $transactions->sum('outstanding_balance');

        $totalKg = 0.0;
        $totalPcs = 0;
        foreach ($transactions as $txn) {
            foreach ($txn->items as $item) {
                if ($item->pricing_unit_snapshot === 'kg') {
                    $totalKg += (float) $item->actual_quantity;
                } else {
                    $totalPcs += (int) $item->actual_quantity;
                }
            }
        }

        // 5. Receivables (Piutang) Settled in Range (from earlier orders)
        $debtSettledToday = (float) $payments->filter(function (Payment $payment) use ($startString): bool {
            $txn = $payment->transaction;

            return $txn && Carbon::parse($txn->intake_at)->toDateString() < $startString;
        })->sum('amount');

        // Store branding
        $storeName = BusinessSetting::get('store.name', 'Andik Laundry');
        $storePhone = BusinessSetting::get('store.phone', '6281234567890');
        $storeAddress = BusinessSetting::get('store.address', 'Hendrosari, RT.06/RW.03, Hendrosari, Kec. Menganti, Kabupaten Gresik, Jawa Timur 61174');

        $dateFormatted = $mode === 'monthly'
            ? $start->copy()->locale('id')->translatedFormat('F Y')
            : $start->copy()->locale('id')->translatedFormat('l, d F Y');

        return [
            'mode' => $mode,
            'date' => $startString,
            'end_date' => $endString,
            'month' => $start->format('Y-m'),
            'date_formatted' => $dateFormatted,
            'store_info' => [
                'name' => $storeName,
                'phone' => $storePhone,
                'address' => $storeAddress,
            ],
            'cash_summary' => [
                'cash_in' => $cashPayments,
                'cash_out' => $cashExpenses,
                'transfer_out' => $transferExpenses,
                'total_out' => $totalExpensesDisbursed,
                'net_cash_on_hand' => $netCashOnHand,
                'net_total_balance' => $netTotalBalance,
            ],
            'digital_summary' => [
                'qris' => $qrisPayments,
                'bank_transfer' => $transferPayments,
                'ewallet' => $ewalletPayments,
                'total_digital' => $digitalPayments,
            ],
            'revenue_summary' => [
                'total_payments_received' => $totalPaymentsReceived,
                'total_orders_invoiced' => $totalInvoicedTurnover,
                'new_receivables' => $newReceivablesCreated,
                'debt_settled_today' => $debtSettledToday,
            ],
            'operational_volume' => [
                'total_orders' => $totalOrdersCount,
                'total_weight_kg' => round($totalKg, 2),
                'total_pieces' => $totalPcs,
            ],
            'payments_list' => $payments->map(function (Payment $payment) use ($methodOf, $methodLabelOf): array {
                $method = $methodOf($payment);
                $txn = $payment->transaction;
                $paidAt = $payment->paid_at ? Carbon::parse($payment->paid_at) : null;

                return [
                    'id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'invoice_number' => $txn?->invoice_number ?? '-',
                    'customer_name' => $txn?->displayCustomerName() ?? ($txn?->customer?->name ?? 'Pelanggan Umum'),
                    'payment_method' => $method,
                    'payment_method_label' => $methodLabelOf($method),
                    'amount' => (float) $payment->amount,
                    'paid_at' => $paidAt?->toISOString(),
                    'paid_at_label' => $paidAt?->locale('id')->translatedFormat('d M Y, H:i') ?? '-',
                    'notes' => $payment->notes,
                ];
            })->values()->all(),
            'expenses_list' => $expenses->map(fn (Expense $exp): array => [
                'id' => $exp->id,
                'expense_number' => $exp->expense_number,
                'expense_date' => $exp->expense_date ? Carbon::parse($exp->expense_date)->toDateString() : '-',
                'category' => $exp->category,
                'category_label' => $exp->category,
                'description' => $exp->description,
                'amount' => (float) $exp->amount,
                'payment_method' => $exp->payment_method,
            ])->values()->all(),
        ];
    }
}
