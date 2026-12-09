<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Mengirim pesan WhatsApp melalui WA Gateway (dengan fallback simulasi jika endpoint eksternal belum diisi di .env)
     */
    public function sendMessage(?string $nomorTujuan, string $pesan): array
    {
        if (empty($nomorTujuan)) {
            return [
                'success' => false,
                'simulated' => false,
                'error' => 'Nomor WhatsApp tujuan tidak tersedia.',
            ];
        }

        $gatewayUrl = env('WA_GATEWAY_URL');
        $gatewayToken = env('WA_GATEWAY_TOKEN');

        // Fallback simulasi sukses jika endpoint WA gateway eksternal belum dikonfigurasi
        if (empty($gatewayUrl)) {
            Log::info("[WA SIMULASI] Mengirim pesan ke {$nomorTujuan}:\n{$pesan}");

            return [
                'success' => true,
                'simulated' => true,
                'message' => 'Simulasi pengiriman WhatsApp berhasil (WA_GATEWAY_URL belum dikonfigurasi).',
            ];
        }

        try {
            $request = Http::timeout(15);
            if (!empty($gatewayToken)) {
                $request = $request->withToken($gatewayToken);
            }

            $response = $request->post($gatewayUrl, [
                'target' => $nomorTujuan,
                'phone' => $nomorTujuan,
                'message' => $pesan,
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'simulated' => false,
                    'message' => 'Pesan WhatsApp berhasil dikirim via gateway.',
                ];
            }

            return [
                'success' => false,
                'simulated' => false,
                'error' => 'Gateway mengembalikan status HTTP ' . $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim WhatsApp ke {$nomorTujuan}: " . $e->getMessage());

            return [
                'success' => false,
                'simulated' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
