<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\DailyCashRecapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyRecapController extends Controller
{
    public function __construct(
        protected DailyCashRecapService $recapService
    ) {}

    /**
     * Display the Cash Recap (Rekap Kas Harian / Bulanan) page.
     */
    public function index(Request $request): Response
    {
        $mode = $request->query('mode') === 'monthly' ? 'monthly' : 'daily';
        $date = (string) $request->query('date', now()->toDateString());
        $month = (string) $request->query('month', now()->format('Y-m'));

        $recap = $mode === 'monthly'
            ? $this->recapService->getRecapForMonth($month)
            : $this->recapService->getRecapForDate($date);

        return Inertia::render('Owner/DailyRecap', [
            'recap' => $recap,
            'selected_mode' => $mode,
            'selected_date' => $date,
            'selected_month' => $month,
        ]);
    }

    /**
     * Export daily or monthly cash recap (income details + expense details) as CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $mode = $request->query('mode') === 'monthly' ? 'monthly' : 'daily';
        $date = (string) $request->query('date', now()->toDateString());
        $month = (string) $request->query('month', now()->format('Y-m'));

        $recap = $mode === 'monthly'
            ? $this->recapService->getRecapForMonth($month)
            : $this->recapService->getRecapForDate($date);

        $periodSlug = $mode === 'monthly' ? $month : $date;
        $filename = "rekap-kas-{$mode}-{$periodSlug}.csv";

        $sanitize = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($recap, $mode, $sanitize): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$sanitize('RINGKASAN KEUANGAN - '.$recap['store_info']['name'])]);
            fputcsv($handle, ['Periode', $sanitize($recap['date_formatted'].' ('.($mode === 'monthly' ? $recap['month'] : $recap['date']).')')]);
            fputcsv($handle, ['Total Nota', $recap['operational_volume']['total_orders']]);
            fputcsv($handle, ['Total Uang Masuk (Pendapatan)', $recap['revenue_summary']['total_payments_received']]);
            fputcsv($handle, ['  - Tunai', $recap['cash_summary']['cash_in']]);
            fputcsv($handle, ['  - QRIS', $recap['digital_summary']['qris']]);
            fputcsv($handle, ['  - Transfer Bank', $recap['digital_summary']['bank_transfer']]);
            fputcsv($handle, ['Total Pengeluaran', $recap['cash_summary']['total_out']]);
            fputcsv($handle, ['  - Pengeluaran Tunai', $recap['cash_summary']['cash_out']]);
            fputcsv($handle, ['  - Pengeluaran Transfer', $recap['cash_summary']['transfer_out']]);
            fputcsv($handle, ['Sisa Bersih (Masuk - Keluar)', $recap['cash_summary']['net_total_balance']]);
            fputcsv($handle, ['Sisa Kas Bersih di Laci (Tunai)', $recap['cash_summary']['net_cash_on_hand']]);

            fputcsv($handle, []);
            fputcsv($handle, ['RINCIAN PENDAPATAN / PEMBAYARAN MASUK']);
            fputcsv($handle, ['No. Pembayaran', 'No. Nota', 'Pelanggan', 'Waktu Bayar', 'Metode', 'Nominal (Rp)', 'Catatan']);

            foreach ($recap['payments_list'] as $payment) {
                fputcsv($handle, [
                    $sanitize($payment['payment_number']),
                    $sanitize($payment['invoice_number']),
                    $sanitize($payment['customer_name']),
                    $sanitize($payment['paid_at_label']),
                    $sanitize($payment['payment_method_label']),
                    $payment['amount'],
                    $sanitize($payment['notes'] ?? ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['RINCIAN PENGELUARAN TOKO']);
            fputcsv($handle, ['No. Pengeluaran', 'Tanggal', 'Kategori', 'Keterangan', 'Metode', 'Nominal (Rp)']);

            foreach ($recap['expenses_list'] as $expense) {
                fputcsv($handle, [
                    $sanitize($expense['expense_number']),
                    $sanitize($expense['expense_date']),
                    $sanitize($expense['category']),
                    $sanitize($expense['description']),
                    $expense['payment_method'] === 'cash' ? 'Tunai' : 'Transfer',
                    $expense['amount'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Get thermal print slip data in JSON format for POS / direct printer consumption.
     */
    public function printData(Request $request, ?string $date = null): JsonResponse
    {
        $targetDate = $date ?? $request->query('date', now()->toDateString());
        $recap = $this->recapService->getRecapForDate($targetDate);

        return response()->json([
            'status' => 'success',
            'data' => $recap,
        ]);
    }
}
