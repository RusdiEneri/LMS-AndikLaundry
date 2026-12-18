<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\WhatsAppNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWhatsAppOrderNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public int $transactionId,
        public string $event = 'intake'
    ) {}

    /**
     * Execute the job.
     */
    public function handle(WhatsAppNotificationService $whatsAppService): void
    {
        try {
            $transaction = Transaction::with(['customer', 'items'])->find($this->transactionId);
            if (! $transaction) {
                return;
            }

            $result = $whatsAppService->sendOrderNotification($transaction, $this->event);

            if (! empty($result['skipped'])) {
                return;
            }

            if (empty($result['success'])) {
                Log::warning('WhatsApp order notification failed', [
                    'transaction_id' => $this->transactionId,
                    'invoice_number' => $transaction->invoice_number,
                    'event' => $this->event,
                    'message' => $result['message'] ?? 'Unknown error',
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('WhatsApp order notification exception', [
                'transaction_id' => $this->transactionId,
                'event' => $this->event,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
