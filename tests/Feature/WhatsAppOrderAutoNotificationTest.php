<?php

use App\Enums\ProductionStatus;
use App\Jobs\SendWhatsAppOrderNotificationJob;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\WhatsAppNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

describe('Automatic WhatsApp Gateway Order Notifications', function () {
    beforeEach(function () {
        $this->owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        BusinessSetting::set('whatsapp.mode', 'automatic');
        BusinessSetting::set('whatsapp.server_url', 'http://localhost:8080');
        BusinessSetting::set('whatsapp.token', 'test-token');
    });

    it('dispatches intake WhatsApp notification job when POS creates an order', function () {
        Queue::fake();

        $customer = Customer::factory()->create([
            'name' => 'Siti Aminah',
            'phone' => '081234567890',
            'phone_normalized' => '6281234567890',
        ]);
        $service = Service::factory()->create([
            'name' => 'Cuci Basah',
            'base_price' => 5000,
            'min_weight' => 2,
        ]);

        $response = $this->actingAs($this->owner)->postJson('/pos/orders', [
            'customer_id' => $customer->id,
            'items' => [
                [
                    'service_id' => $service->id,
                    'actual_quantity' => 3,
                    'billed_quantity' => 3,
                ],
            ],
            'paid_amount' => 15000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertCreated();

        Queue::assertPushed(SendWhatsAppOrderNotificationJob::class, function (SendWhatsAppOrderNotificationJob $job) {
            return $job->event === 'intake';
        });
    });

    it('dispatches ready WhatsApp notification job when production station marks order selesai', function () {
        Queue::fake();

        $transaction = Transaction::factory()->create([
            'production_status' => ProductionStatus::DIPROSES->value,
        ]);

        $response = $this->actingAs($this->owner)->patchJson("/production/orders/{$transaction->id}/status", [
            'to_status' => 'selesai',
        ]);

        $response->assertOk();

        Queue::assertPushed(SendWhatsAppOrderNotificationJob::class, function (SendWhatsAppOrderNotificationJob $job) use ($transaction) {
            return $job->transactionId === $transaction->id && $job->event === 'ready';
        });
    });

    it('sends intake and ready messages with order details to customer phone via WuzAPI', function () {
        Http::fake([
            'http://localhost:8080/session/status' => Http::response([
                'data' => ['connected' => true, 'loggedIn' => true],
            ], 200),
            'http://localhost:8080/chat/send/text' => Http::response([
                'success' => true,
                'data' => ['Id' => 'MSG-123'],
            ], 200),
        ]);

        $customer = Customer::factory()->create([
            'name' => 'Budi',
            'phone' => '081233649676',
            'phone_normalized' => '6281233649676',
        ]);
        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-20261218-0099',
            'total_amount' => 27000,
        ]);
        $transaction->items()->create([
            'service_id' => Service::factory()->create()->id,
            'item_name_snapshot' => 'Cuci Basah',
            'pricing_unit_snapshot' => 'kg',
            'unit_price_snapshot' => 5000,
            'actual_quantity' => 5,
            'billed_quantity' => 5,
            'subtotal_snapshot' => 25000,
        ]);

        $service = app(WhatsAppNotificationService::class);
        $intakeResult = $service->sendOrderNotification($transaction, 'intake');
        $readyResult = $service->sendOrderNotification($transaction, 'ready');

        expect($intakeResult['success'])->toBeTrue()
            ->and($readyResult['success'])->toBeTrue();

        Http::assertSent(function ($request) {
            if ($request->url() !== 'http://localhost:8080/chat/send/text') {
                return false;
            }
            $data = $request->data();

            return $data['Phone'] === '6281233649676'
                && str_contains($data['Body'], 'INV-20261218-0099')
                && str_contains($data['Body'], 'Cuci Basah');
        });
    });
});
