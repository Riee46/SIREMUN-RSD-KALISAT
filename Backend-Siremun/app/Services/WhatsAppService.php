<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Normalisasi nomor WhatsApp Indonesia ke format internasional tanpa tanda '+' (contoh: 6281234567890)
     */
    public function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', trim($phone));
        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '08')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        if (str_starts_with($digits, '0062')) {
            return '62' . substr($digits, 4);
        }

        return $digits;
    }

    /**
     * Menghasilkan daftar kandidat format nomor (08..., 628..., +628...) untuk pencocokan fleksibel di database
     */
    public function phoneCandidates(?string $phone): array
    {
        if ($phone === null || trim($phone) === '') {
            return [];
        }

        $raw = trim($phone);
        $normalized = $this->normalizePhone($raw);
        $candidates = [$raw];

        if ($normalized) {
            $candidates[] = $normalized;
            $candidates[] = '+' . $normalized;
            if (str_starts_with($normalized, '62')) {
                $candidates[] = '0' . substr($normalized, 2);
            }
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Mengirim pesan OTP Pemulihan Password via WhatsApp Gateway
     */
    public function sendOtpMessage(?string $nomorTujuan, string $otp, ?string $namaUser = null): array
    {
        $sapaan = !empty($namaUser) ? "Yth. {$namaUser},\n" : '';
        $pesan = "*SIREMUN RSD KALISAT*\n"
            . $sapaan
            . "Kode OTP pemulihan password akun SIREMUN Anda adalah:\n\n"
            . "*{$otp}*\n\n"
            . "Kode ini berlaku selama *5 menit*. Jangan berikan kode OTP ini kepada siapa pun.";

        return $this->sendMessage($nomorTujuan, $pesan);
    }

    /**
     * Mengirim pesan teks WhatsApp melalui WA Gateway
     */
    public function sendMessage(?string $nomorTujuan, string $pesan): array
    {
        return $this->dispatchGatewayPayload(
            $nomorTujuan,
            [
                'message' => $pesan,
            ],
            $pesan,
            15
        );
    }

    /**
     * Mengirim dokumen lampiran PDF (contoh: Slip Gaji PDF terenkripsi NIK) beserta caption via WA Gateway
     */
    public function sendDocument(?string $nomorTujuan, string $pdfBinary, string $filename, string $caption = ''): array
    {
        $normalizedTarget = $this->normalizePhone($nomorTujuan);

        if (empty($normalizedTarget)) {
            return [
                'success' => false,
                'simulated' => false,
                'normalized_phone' => null,
                'error' => 'Nomor WhatsApp tujuan tidak tersedia atau tidak valid.',
            ];
        }

        if ($pdfBinary === '') {
            return [
                'success' => false,
                'simulated' => false,
                'normalized_phone' => $normalizedTarget,
                'error' => 'Konten dokumen PDF kosong.',
            ];
        }

        $sizeBytes = strlen($pdfBinary);
        $logPreview = "[LAMPIRAN PDF: {$filename} ({$sizeBytes} bytes)]\n{$caption}";

        return $this->dispatchGatewayPayload(
            $nomorTujuan,
            [
                'message' => $caption,
                'caption' => $caption,
                'document_base64' => base64_encode($pdfBinary),
                'filename' => $filename,
                'mimetype' => 'application/pdf',
            ],
            $logPreview,
            30
        );
    }

    /**
     * Helper internal pengirim payload JSON ke WA Gateway (berbagi validasi nomor, konfigurasi auth, dan penanganan respons HTTP)
     */
    private function dispatchGatewayPayload(
        ?string $nomorTujuan,
        array $extraPayload,
        string $logPreview,
        int $minTimeoutSeconds = 15
    ): array {
        $normalizedTarget = $this->normalizePhone($nomorTujuan);

        if (empty($normalizedTarget)) {
            return [
                'success' => false,
                'simulated' => false,
                'normalized_phone' => null,
                'error' => 'Nomor WhatsApp tujuan tidak tersedia atau tidak valid.',
            ];
        }

        $gatewayUrl = config('services.whatsapp.url') ?: env('WA_GATEWAY_URL');
        $gatewayToken = config('services.whatsapp.token') ?: env('WA_GATEWAY_TOKEN');
        $authPrefix = (string) config('services.whatsapp.auth_prefix', 'auto');
        $configuredTimeout = (int) config('services.whatsapp.timeout', 15);
        $timeout = max(5, $minTimeoutSeconds, $configuredTimeout);

        // Fallback simulasi sukses jika endpoint WA gateway eksternal belum dikonfigurasi
        if (empty($gatewayUrl)) {
            Log::info("[WA SIMULASI] Mengirim ke {$normalizedTarget}:\n{$logPreview}");

            return [
                'success' => true,
                'simulated' => true,
                'normalized_phone' => $normalizedTarget,
                'message' => 'Simulasi pengiriman WhatsApp berhasil (WA_GATEWAY_URL belum dikonfigurasi).',
            ];
        }

        try {
            $request = Http::timeout($timeout);

            if (!empty($gatewayToken)) {
                $urlLower = strtolower((string) $gatewayUrl);
                $isRawAuthGateway = str_contains($urlLower, 'fonnte.com') || str_contains($urlLower, 'wablas.com');

                if ($authPrefix === '' || strtolower($authPrefix) === 'none' || (strtolower($authPrefix) === 'auto' && $isRawAuthGateway)) {
                    $request = $request->withHeaders([
                        'Authorization' => $gatewayToken,
                    ]);
                } elseif (strtolower($authPrefix) === 'auto' || strtolower($authPrefix) === 'bearer') {
                    $request = $request->withToken($gatewayToken);
                } else {
                    $request = $request->withHeaders([
                        'Authorization' => trim($authPrefix) . ' ' . $gatewayToken,
                    ]);
                }
            }

            $payload = array_merge([
                'target' => $normalizedTarget,
                'phone' => $normalizedTarget,
                'number' => $normalizedTarget,
                'countryCode' => '62',
            ], $extraPayload);

            $response = $request->post($gatewayUrl, $payload);

            if ($response->successful()) {
                $body = $response->json();
                if (is_array($body) && array_key_exists('status', $body) && $body['status'] === false) {
                    $reason = $body['reason'] ?? $body['message'] ?? 'Ditolak oleh WhatsApp Gateway.';
                    Log::warning("WA Gateway menolak pengiriman ke {$normalizedTarget}: {$reason}");

                    return [
                        'success' => false,
                        'simulated' => false,
                        'normalized_phone' => $normalizedTarget,
                        'error' => (string) $reason,
                    ];
                }

                return [
                    'success' => true,
                    'simulated' => false,
                    'normalized_phone' => $normalizedTarget,
                    'message' => isset($extraPayload['document_base64'])
                        ? 'Dokumen PDF Slip Gaji berhasil dikirim via WhatsApp Gateway.'
                        : 'Pesan WhatsApp berhasil dikirim via gateway.',
                ];
            }

            return [
                'success' => false,
                'simulated' => false,
                'normalized_phone' => $normalizedTarget,
                'error' => 'Gateway mengembalikan status HTTP ' . $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim WhatsApp ke {$normalizedTarget}: " . $e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'normalized_phone' => $normalizedTarget,
                'error' => $e->getMessage(),
            ];
        }
    }
}
