<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\StorePaymentRequest;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Record a new payment for the given order/transaction.
     */
    public function store(StorePaymentRequest $request, string|int $id): JsonResponse
    {
        $transaction = is_numeric($id)
            ? Transaction::findOrFail((int) $id)
            : Transaction::where('invoice_number', $id)->firstOrFail();

        $payment = $this->paymentService->recordPayment(
            $transaction,
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => [
                'payment' => $payment,
                'transaction' => $transaction->fresh(['customer', 'payments']),
            ],
        ], 201);
    }

    /**
     * Approve customer-uploaded QRIS payment proof and mark order as paid.
     */
    public function approveProof(Request $request, string|int $id): JsonResponse
    {
        $transaction = is_numeric($id)
            ? Transaction::findOrFail((int) $id)
            : Transaction::where('invoice_number', $id)->firstOrFail();

        if ((float) $transaction->outstanding_balance <= 0) {
            return response()->json([
                'message' => 'Tagihan nota ini sudah lunas.',
            ], 422);
        }

        if (! $transaction->payment_proof_path) {
            return response()->json([
                'message' => 'Belum ada bukti pembayaran yang diunggah pelanggan.',
            ], 422);
        }

        $outstanding = (float) $transaction->outstanding_balance;

        $payment = $this->paymentService->recordPayment(
            $transaction,
            [
                'amount' => $outstanding,
                'tender_amount' => $outstanding,
                'payment_method' => 'qris',
                'notes' => 'Pelunasan QRIS (ACC Admin dari bukti transfer)',
            ],
            $request->user()
        );

        $transaction->update([
            'payment_proof_status' => 'approved',
            'payment_proof_rejection_reason' => null,
        ]);

        return response()->json([
            'message' => 'Bukti pembayaran QRIS disetujui. Nota kini berstatus LUNAS.',
            'data' => [
                'payment' => $payment,
                'transaction' => $transaction->fresh(['customer', 'payments']),
            ],
        ]);
    }

    /**
     * Reject customer-uploaded QRIS payment proof with an optional reason.
     */
    public function rejectProof(Request $request, string|int $id): JsonResponse
    {
        $transaction = is_numeric($id)
            ? Transaction::findOrFail((int) $id)
            : Transaction::where('invoice_number', $id)->firstOrFail();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi agar pelanggan tahu perbaikannya.',
        ]);

        $transaction->update([
            'payment_proof_status' => 'rejected',
            'payment_proof_rejection_reason' => trim((string) $validated['reason']),
        ]);

        return response()->json([
            'message' => 'Bukti pembayaran ditolak. Pelanggan dapat mengunggah ulang bukti yang valid.',
            'data' => [
                'payment_proof_status' => $transaction->payment_proof_status,
                'payment_proof_rejection_reason' => $transaction->payment_proof_rejection_reason,
            ],
        ]);
    }
}
