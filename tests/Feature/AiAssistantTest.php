<?php

use App\Enums\ProductionStatus;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('validates that message is required for ai assistant chat', function () {
    $this->postJson(route('assistant.chat'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);
});

it('returns local fallback estimation and whatsapp prefill when gemini key is not set', function () {
    Config::set('services.gemini.key', '');

    $response = $this->postJson(route('assistant.chat'), [
        'message' => 'Estimasi 4 kg cuci setrika',
    ]);

    $response->assertOk()
        ->assertJsonPath('mode', 'fallback')
        ->assertJsonStructure(['reply', 'mode', 'receipt_url', 'whatsapp_prefill']);

    expect($response->json('reply'))->toContain('32.000');
    expect($response->json('whatsapp_prefill'))->not->toBeNull();
});

it('looks up public invoice status safely when invoice number is mentioned', function () {
    Config::set('services.gemini.key', '');

    $customer = Customer::factory()->create([
        'name' => 'Siti Rahayu',
        'phone' => '081299988877',
    ]);

    $transaction = Transaction::factory()->create([
        'customer_id' => $customer->id,
        'invoice_number' => 'AL-20261204-001',
        'production_status' => ProductionStatus::WASHING,
    ]);

    $response = $this->postJson(route('assistant.chat'), [
        'message' => 'Cek status nota AL-20261204-001 dong',
    ]);

    $response->assertOk()
        ->assertJsonPath('mode', 'fallback');

    expect($response->json('reply'))
        ->toContain('AL-20261204-001')
        ->toContain('Sedang dicuci')
        ->not->toContain('081299988877');
    expect($response->json('receipt_url'))->toContain($transaction->invoice_number);
});

it('calls gemini api when api key is configured', function () {
    Config::set('services.gemini.key', 'test-gemini-key');
    Config::set('services.gemini.model', 'gemini-2.5-flash');

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Halo! Untuk 4 kg Cuci Setrika reguler estimasinya Rp 32.000.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson(route('assistant.chat'), [
        'message' => 'Kalau 4 kg cuci setrika berapa?',
        'history' => [
            ['role' => 'model', 'text' => 'Halo! Ada yang bisa dibantu?'],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('mode', 'ai')
        ->assertJsonPath('reply', 'Halo! Untuk 4 kg Cuci Setrika reguler estimasinya Rp 32.000.');
});

it('politely declines off-topic questions unrelated to laundry in fallback mode', function () {
    Config::set('services.gemini.key', '');

    foreach (['Siapa presiden pertama Indonesia?', 'coba bantu aku untuk menghitung biaya listrik rumahku'] as $question) {
        $response = $this->postJson(route('assistant.chat'), [
            'message' => $question,
        ]);

        $response->assertOk()
            ->assertJsonPath('mode', 'fallback');

        expect($response->json('reply'))->toContain('di luar layanan');
    }
});
