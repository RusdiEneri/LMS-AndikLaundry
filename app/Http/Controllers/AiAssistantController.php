<?php

namespace App\Http\Controllers;

use App\Enums\ProductionStatus;
use App\Models\BusinessSetting;
use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiAssistantController extends Controller
{
    /**
     * Handle customer chat messages for the landing page AI assistant.
     */
    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,model'],
            'history.*.text' => ['required_with:history', 'string', 'max:1000'],
        ]);

        $userMessage = trim($validated['message']);
        $history = $validated['history'] ?? [];

        $outletContext = $this->buildOutletContext();
        $receiptInfo = $this->lookupInvoiceIfPresent($userMessage);

        $apiKey = (string) config('services.gemini.key');
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');

        if ($apiKey !== '') {
            $geminiReply = $this->callGemini($apiKey, $model, $outletContext, $receiptInfo, $history, $userMessage);

            if ($geminiReply !== null) {
                return response()->json([
                    'reply' => $geminiReply,
                    'mode' => 'ai',
                    'receipt_url' => $receiptInfo['url'] ?? null,
                    'whatsapp_prefill' => $this->buildWhatsappPrefill($userMessage),
                ]);
            }
        }

        return response()->json([
            'reply' => $this->buildFallbackReply($userMessage, $outletContext, $receiptInfo),
            'mode' => 'fallback',
            'receipt_url' => $receiptInfo['url'] ?? null,
            'whatsapp_prefill' => $this->buildWhatsappPrefill($userMessage),
        ]);
    }

    /**
     * Build dynamic outlet context from settings and active services.
     *
     * @return array{name: string, phone: string, address: string, services_text: string}
     */
    private function buildOutletContext(): array
    {
        $storeName = 'Andik Laundry';
        $storePhone = '6281234567890';
        $storeAddress = 'Hendrosari, RT.06/RW.03, Hendrosari, Kec. Menganti, Kabupaten Gresik, Jawa Timur 61174';

        try {
            $storeName = BusinessSetting::get('store.name', $storeName);
            $storePhone = BusinessSetting::get('store.phone', $storePhone);
            $storeAddress = BusinessSetting::get('store.address', $storeAddress);
        } catch (Throwable) {
            // Gunakan nilai default jika tabel settings belum tersedia.
        }

        $servicesLines = [];
        try {
            $services = Service::where('is_active', true)
                ->orderBy('base_price', 'desc')
                ->get(['name', 'unit', 'base_price', 'min_weight', 'estimated_duration_hours']);

            foreach ($services as $service) {
                $unit = $service->unit instanceof \BackedEnum ? $service->unit->value : (string) $service->unit;
                $price = number_format((float) $service->base_price, 0, ',', '.');
                $minInfo = $service->min_weight ? " (minimal {$service->min_weight} {$unit})" : '';
                $servicesLines[] = "- {$service->name}: Rp {$price}/{$unit}{$minInfo}";
            }
        } catch (Throwable) {
            // Fallback ke daftar layanan standar.
        }

        if ($servicesLines === []) {
            $servicesLines = [
                '- Cuci Setrika: Rp 8.000/kg (minimal 2 kg, selesai 2–3 hari kerja)',
                '- Cuci Kering Lipat: Rp 6.000/kg (minimal 2 kg, selesai 2–3 hari kerja)',
                '- Cuci Basah: Rp 5.000/kg (minimal 2 kg, selesai 1 hari kerja)',
                '- Cuci Karpet: Rp 12.000/m² (satuan per m², estimasi 3–4 hari)',
            ];
        }

        return [
            'name' => $storeName,
            'phone' => $storePhone,
            'address' => $storeAddress,
            'services_text' => implode("\n", $servicesLines),
        ];
    }

    /**
     * Safely inspect whether the user message contains an invoice number and fetch public status only.
     *
     * @return array{invoice: string, status: string, url: string}|null
     */
    private function lookupInvoiceIfPresent(string $message): ?array
    {
        if (! preg_match('/\b(AL-\d{6,12}-\d{1,5})\b/i', $message, $matches)) {
            return null;
        }

        $invoice = strtoupper($matches[1]);

        try {
            $transaction = Transaction::where('invoice_number', $invoice)->first(['invoice_number', 'production_status']);

            if ($transaction) {
                $statusValue = $transaction->production_status instanceof ProductionStatus
                    ? $transaction->production_status->value
                    : (string) $transaction->production_status;

                $statusLabel = match ($statusValue) {
                    'received' => 'Diterima di outlet',
                    'washing' => 'Sedang dicuci',
                    'drying' => 'Sedang dikeringkan',
                    'ironing' => 'Sedang disetrika uap',
                    'ready' => 'Siap diambil / diantar',
                    'completed' => 'Selesai & sudah diterima pelanggan',
                    'cancelled' => 'Dibatalkan',
                    default => $statusValue,
                };

                return [
                    'invoice' => $transaction->invoice_number,
                    'status' => $statusLabel,
                    'url' => route('nota.show', ['invoice_number' => $transaction->invoice_number]),
                ];
            }
        } catch (Throwable) {
            return null;
        }

        return [
            'invoice' => $invoice,
            'status' => 'Belum ditemukan di sistem kami. Pastikan format nomor nota benar.',
            'url' => route('nota.show', ['invoice_number' => $invoice]),
        ];
    }

    /**
     * Call Google Gemini API to generate a grounded Indonesian customer reply.
     *
     * @param  array{name: string, phone: string, address: string, services_text: string}  $outlet
     * @param  array{invoice: string, status: string, url: string}|null  $receiptInfo
     * @param  array<int, array{role: string, text: string}>  $history
     */
    private function callGemini(
        string $apiKey,
        string $model,
        array $outlet,
        ?array $receiptInfo,
        array $history,
        string $userMessage,
    ): ?string {
        $receiptPrompt = $receiptInfo !== null
            ? "\nInfo Nota yang ditanyakan pelanggan:\n- Nomor Nota: {$receiptInfo['invoice']}\n- Status saat ini: {$receiptInfo['status']}"
            : '';

        $systemInstruction = <<<PROMPT
Kamu adalah Rubi, maskot dan Asisten AI resmi "{$outlet['name']}" di Hendrosari, Menganti, Gresik.
Jawablah pertanyaan pelanggan dalam bahasa Indonesia yang ramah, ringkas, jujur, dan langsung membantu (maksimal 3-4 kalimat atau poin singkat).

Informasi Resmi Outlet:
- Nama: {$outlet['name']}
- Alamat: {$outlet['address']}
- Jam Buka: Setiap hari 07.00–20.00 WIB
- Keunggulan: 1 Mesin 1 Pelanggan (tidak dicampur pelanggan lain), setrika uap rapi, timbangan transparan di depan pelanggan, nota digital WhatsApp.
- Antar-Jemput: GRATIS untuk jarak maksimal 3 km di sekitar Hendrosari & Menganti.
- Layanan & Tarif:
{$outlet['services_text']}
- Layanan Kilat: Selesai hari yang sama dengan tambahan +Rp 2.000/kg.
- Pembayaran: QRIS (semua bank & e-wallet, 0% admin) dan Tunai di kasir atau saat kurir mengantar.{$receiptPrompt}

Aturan & Batasan Penting:
- FOKUS TOPIK: Kamu HANYA boleh menjawab pertanyaan seputar {$outlet['name']}, layanan laundry, tarif, estimasi biaya, antar-jemput, jam operasional, metode pembayaran, cek status nota, serta tips perawatan pakaian/kain/noda yang relevan dengan laundry.
- TOLAK PERTANYAAN DI LUAR TOPIK: Jika pengguna bertanya hal yang tidak nyambung dengan website atau dunia laundry (misalnya soal pelajaran, coding, politik, resep masakan, ramalan, atau topik umum lainnya), TOLAK dengan sopan dan katakan: "Maaf, Rubi hanya bisa membantu menjawab pertanyaan seputar layanan Andik Laundry, estimasi cucian, cek nota, dan perawatan pakaian ya."
- Jangan mengarang harga, promo, atau aturan yang tidak ada di informasi resmi di atas.
- Jika pelanggan menanyakan estimasi biaya dari berat/jumlah cucian, hitung perkiraan biayanya secara jelas dan sebutkan bahwa berat pasti ditimbang terbuka saat penjemputan/di kasir.
- Jika pelanggan ingin cek nota atau status cucian namun belum menyertakan nomor nota, minta mereka menuliskan nomor notanya (format AL-..., contoh: AL-20261204-001) langsung di chat ini atau lewat menu "Cek Nota" di website.
- Jika pelanggan ingin memesan antar-jemput atau butuh penanganan noda khusus/komplain, arahkan untuk klik tombol WhatsApp di bawah chat.
PROMPT;

        $contents = [];
        foreach ($history as $turn) {
            $contents[] = [
                'role' => $turn['role'] === 'model' ? 'model' : 'user',
                'parts' => [['text' => $turn['text']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        try {
            $http = Http::timeout(15);
            $caBundle = storage_path('certs/cacert.pem');
            if ((string) ini_get('curl.cainfo') === '' && (string) ini_get('openssl.cafile') === '' && file_exists($caBundle)) {
                $http = $http->withOptions(['verify' => $caBundle]);
            }

            $response = $http->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 1200,
                    ],
                ],
            );

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Provide an accurate local fallback reply when Gemini API is unavailable or unconfigured.
     *
     * @param  array{name: string, phone: string, address: string, services_text: string}  $outlet
     * @param  array{invoice: string, status: string, url: string}|null  $receiptInfo
     */
    private function buildFallbackReply(string $message, array $outlet, ?array $receiptInfo): string
    {
        if ($receiptInfo !== null) {
            return "Status nota **{$receiptInfo['invoice']}**: {$receiptInfo['status']}. Anda dapat membuka tautan nota digital di bawah untuk detail lengkapnya.";
        }

        $lower = mb_strtolower($message);

        $laundryContextKeywords = [
            'laundry', 'cuc', 'setrika', 'karpet', 'bedcover', 'selimut', 'sprei',
            'baju', 'pakaian', 'boneka', 'bantal', 'kilo', 'kg', 'tarif', 'andik',
            'jemput', 'antar', 'nota', 'qris', 'luntur', 'noda', 'kilat', 'reguler',
            'higienis', 'pewangi', 'parfum', 'outlet', 'hendrosari', 'menganti',
        ];
        $hasLaundryContext = false;
        foreach ($laundryContextKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                $hasLaundryContext = true;
                break;
            }
        }

        $offTopicKeywords = [
            'listrik', 'pln', 'token', 'pdam', 'pulsa', 'kuota', 'bensin', 'bbm',
            'pajak', 'kpr', 'cicilan', 'saham', 'crypto', 'politik', 'presiden',
            'resep', 'masak', 'koding', 'coding', 'python', 'javascript', 'matematika',
            'kalkulus', 'cuaca', 'bola', 'game', 'motor', 'mobil', 'rumah', 'kuliah',
            'skripsi', 'tugas',
        ];
        $hasOffTopicKeyword = false;
        foreach ($offTopicKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                $hasOffTopicKeyword = true;
                break;
            }
        }

        $outOfScopeWarning = "⚠️ Maaf, pertanyaan tersebut di luar layanan {$outlet['name']}. Rubi hanya bisa membantu seputar layanan laundry, tarif, estimasi biaya cucian, antar-jemput gratis ≤3 km, jam buka, dan cek status nota ya.";

        if ($hasOffTopicKeyword && ! $hasLaundryContext) {
            return $outOfScopeWarning;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*kg/i', $message, $kgMatch)) {
            $rawKg = (float) str_replace(',', '.', $kgMatch[1]);
            $billedKg = max(2.0, $rawKg);
            $isExpress = str_contains($lower, 'kilat') || str_contains($lower, 'cepat') || str_contains($lower, 'sehari');
            $serviceName = 'Cuci Setrika';
            $rate = 8000;

            if (str_contains($lower, 'kering') || str_contains($lower, 'lipat')) {
                $serviceName = 'Cuci Kering Lipat';
                $rate = 6000;
            } elseif (str_contains($lower, 'basah')) {
                $serviceName = 'Cuci Basah';
                $rate = 5000;
            }

            $finalRate = $isExpress ? $rate + 2000 : $rate;
            $total = (int) round($billedKg * $finalRate);
            $formattedTotal = number_format($total, 0, ',', '.');
            $formattedRate = number_format($finalRate, 0, ',', '.');
            $modeLabel = $isExpress ? ' (Kilat hari yang sama)' : ' (Reguler 2–3 hari)';

            return "Perkiraan biaya untuk {$billedKg} kg {$serviceName}{$modeLabel} adalah **Rp {$formattedTotal}** (Rp {$formattedRate}/kg, minimal 2 kg). Berat pasti akan ditimbang secara transparan saat penjemputan atau di kasir. Klik tombol WhatsApp di bawah jika ingin langsung pesan antar-jemput.";
        }

        if (str_contains($lower, 'tarif') || str_contains($lower, 'karpet') || ((str_contains($lower, 'harga') || str_contains($lower, 'biaya')) && ($hasLaundryContext || mb_strlen($lower) <= 25))) {
            return "Daftar tarif {$outlet['name']}:\n{$outlet['services_text']}\nLayanan kilat hari yang sama +Rp 2.000/kg.";
        }

        if (str_contains($lower, 'jemput') || str_contains($lower, 'antar') || str_contains($lower, 'ongkir') || str_contains($lower, 'jarak')) {
            return 'Kami menyediakan **layanan antar-jemput gratis** untuk jarak maksimal 3 km di sekitar Hendrosari & Menganti. Klik tombol WhatsApp di bawah untuk kirim lokasi Anda.';
        }

        if (str_contains($lower, 'buka') || str_contains($lower, 'jam') || str_contains($lower, 'alamat') || str_contains($lower, 'lokasi')) {
            return "{$outlet['name']} buka setiap hari pukul **07.00–20.00 WIB** di {$outlet['address']}.";
        }

        if (str_contains($lower, 'bayar') || str_contains($lower, 'qris') || str_contains($lower, 'tunai')) {
            return 'Kami menerima pembayaran **QRIS** (semua bank & e-wallet, 0% admin) dan **Tunai** di kasir atau saat kurir mengantar cucian.';
        }

        if (str_contains($lower, 'noda') || str_contains($lower, 'luntur') || str_contains($lower, 'campur') || str_contains($lower, 'higienis') || (str_contains($lower, 'mesin') && $hasLaundryContext)) {
            return 'Di Andik Laundry berlaku sistem **1 Mesin 1 Pelanggan**, jadi pakaian Anda tidak pernah dicampur dengan milik orang lain. Untuk noda membandel atau bahan sensitif, tim kami bisa cek dulu saat penjemputan/di kasir.';
        }

        if (str_contains($lower, 'punyaku') || str_contains($lower, 'pesanan') || str_contains($lower, 'orderan') || str_contains($lower, 'sudah jadi') || str_contains($lower, 'sudah selesai') || str_contains($lower, 'cek status') || str_contains($lower, 'cek nota') || str_contains($lower, 'nota ku') || str_contains($lower, 'notaku')) {
            return 'Untuk mengecek status pesanan Anda secara langsung, silakan ketik **nomor nota** Anda di sini (contoh: `AL-20261204-001`). Sebagai patokan, layanan reguler selesai **2–3 hari kerja** dan layanan kilat selesai di **hari yang sama**.';
        }

        if (str_contains($lower, 'kilat') || str_contains($lower, 'reguler') || str_contains($lower, 'setrika') || str_contains($lower, 'lama') || str_contains($lower, 'selesai') || str_contains($lower, 'kapan')) {
            return 'Layanan reguler selesai **2–3 hari kerja** (setrika uap rapi), sedangkan **layanan kilat** bisa selesai di hari yang sama (+Rp 2.000/kg). Jika sudah punya nota, ketik nomor nota `AL-...` untuk cek statusnya ya!';
        }

        if ($hasLaundryContext || str_contains($lower, 'halo') || str_contains($lower, 'hai') || str_contains($lower, 'hi') || str_contains($lower, 'pagi') || str_contains($lower, 'siang') || str_contains($lower, 'sore') || str_contains($lower, 'malam')) {
            return "Halo! Saya Rubi, asisten {$outlet['name']}. Anda bisa menanyakan tarif layanan, perkiraan biaya (misal: \"4 kg cuci setrika\"), jadwal antar-jemput gratis ≤3 km, jam buka, atau cek status nota (format AL-...).";
        }

        return $outOfScopeWarning;
    }

    /**
     * Suggest a pre-filled WhatsApp message when the user intends to book pickup or inquire further.
     */
    private function buildWhatsappPrefill(string $message): ?string
    {
        $lower = mb_strtolower($message);
        $keywords = ['pesan', 'jemput', 'antar', 'order', 'kg', 'karpet', 'bedcover', 'selimut', 'kilat'];

        foreach ($keywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                return "Halo Andik Laundry, saya ingin tanya/pesan layanan laundry:\n\"{$message}\"";
            }
        }

        return null;
    }
}
