<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use App\Models\RiwayatPengirimanRemunerasi;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PengirimanRemunerasiController extends Controller
{
    protected WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Endpoint 1: GET /api/remunerasi/pengiriman
     * Menampilkan daftar tenaga medis terverifikasi beserta status pengiriman hasil remunerasi
     */
    public function index(Request $request)
    {
        $idPeriode = $request->query('id_periode');
        $statusFilter = $request->query('status_pengiriman');

        $periode = $idPeriode
            ? PeriodeRemunerasi::find($idPeriode)
            : PeriodeRemunerasi::latest('id_periode')->first();

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi belum tersedia.'
            ], 404);
        }

        $verifiedList = PerhitunganRemunerasi::with(['pegawai.akun'])
            ->where('id_periode', $periode->id_periode)
            ->whereIn('status_perhitungan', ['terverifikasi', 'final'])
            ->get();

        // Ambil log pengiriman terakhir per id_perhitungan
        $riwayatMap = RiwayatPengirimanRemunerasi::where('id_periode', $periode->id_periode)
            ->orderBy('id_pengiriman', 'desc')
            ->get()
            ->unique('id_perhitungan')
            ->keyBy('id_perhitungan');

        $daftar = $verifiedList->map(function ($remun) use ($riwayatMap) {
            $log = $riwayatMap->get($remun->id_perhitungan);
            $akun = $remun->pegawai?->akun;
            $nomorWa = $akun?->nomor_whatsapp ?? $akun?->no_wa ?? $akun?->no_hp ?? null;
            $statusPengiriman = $log ? $log->status_pengiriman : 'belum_dikirim';

            return [
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $remun->id_pegawai,
                'nama_pegawai' => $remun->pegawai->nama_pegawai ?? '-',
                'nip' => $remun->pegawai->nip ?? '-',
                'nik' => $remun->pegawai->nik ?? '-',
                'profesi' => $remun->pegawai->profesi ?? '-',
                'nomor_whatsapp' => $log->nomor_tujuan ?? $nomorWa,
                'total_diterima' => (float) $remun->total_diterima,
                'total_diterima_format' => 'Rp ' . number_format((float) $remun->total_diterima, 0, ',', '.'),
                'status_pengiriman' => $statusPengiriman,
                'waktu_kirim' => $log?->waktu_kirim?->format('Y-m-d H:i:s'),
                'dikirim_oleh' => $log?->dikirim_oleh,
            ];
        });

        if ($statusFilter) {
            $daftar = $daftar->where('status_pengiriman', $statusFilter);
        }

        $daftar = $daftar->values();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar status pengiriman remunerasi berhasil dimuat.',
            'data' => [
                'periode' => [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                ],
                'ringkasan' => [
                    'total_terverifikasi' => $verifiedList->count(),
                    'terkirim' => $daftar->where('status_pengiriman', 'terkirim')->count(),
                    'belum_dikirim' => $daftar->where('status_pengiriman', 'belum_dikirim')->count(),
                    'gagal' => $daftar->where('status_pengiriman', 'gagal')->count(),
                ],
                'daftar_pengiriman' => $daftar,
            ],
        ], 200);
    }

    /**
     * Endpoint 2: POST /api/remunerasi/pengiriman/kirim
     * Merender file Slip Gaji PDF terenkripsi NIK dan mengirimkannya langsung sebagai lampiran dokumen via WhatsApp
     */
    public function kirim(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_periode' => 'required|exists:periode_remunerasi,id_periode',
            'id_pegawai_list' => 'nullable|array',
            'kirim_semua' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $idPeriode = $request->input('id_periode');
        $periode = PeriodeRemunerasi::find($idPeriode);
        $kirimSemua = filter_var($request->input('kirim_semua', false), FILTER_VALIDATE_BOOLEAN);
        $idPegawaiList = $request->input('id_pegawai_list', []);

        $query = PerhitunganRemunerasi::with(['pegawai.akun'])
            ->where('id_periode', $idPeriode)
            ->whereIn('status_perhitungan', ['terverifikasi', 'final']);

        if (!$kirimSemua && !empty($idPegawaiList)) {
            $query->whereIn('id_pegawai', $idPegawaiList);
        }

        $targets = $query->get();

        if ($targets->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data remunerasi terverifikasi yang dapat dikirim pada periode ini.'
            ], 404);
        }

        $currentUser = $request->user();
        $pengirim = $currentUser?->nama ?? ($currentUser?->pegawai?->nama_pegawai ?? $currentUser?->nik ?? 'Sistem');
        $laporanController = app(LaporanController::class);

        $jumlahTerkirim = 0;
        $jumlahGagal = 0;
        $hasil = [];

        foreach ($targets as $remun) {
            $pegawai = $remun->pegawai;
            $akun = $pegawai?->akun;
            $rawNomorWa = $akun?->nomor_whatsapp ?? $akun?->no_wa ?? $akun?->no_hp ?? null;
            $normalizedWa = $this->whatsAppService->normalizePhone($rawNomorWa) ?? $rawNomorWa;

            $safeName = trim((string) preg_replace('/[^A-Za-z0-9_\-]/', '_', $pegawai?->nama_pegawai ?? $remun->id_pegawai), '_');
            if ($safeName === '') {
                $safeName = (string) $remun->id_pegawai;
            }
            $filename = "Slip_Gaji_{$safeName}_Periode_{$idPeriode}.pdf";

            $potonganJasa = (float) ($remun->potongan_pengganti ?? 0);
            $barisPotongan = $potonganJasa > 0
                ? "• Pengurangan Jasa Pelayanan: Rp " . number_format($potonganJasa, 0, ',', '.') . "\n"
                : '';

            $pesan = "*SIREMUN RSD KALISAT*\n"
                . "Yth. " . ($pegawai?->nama_pegawai ?? 'Tenaga Medis') . ",\n"
                . "Hasil remunerasi Anda untuk periode *{$periode->nama_periode}* telah terverifikasi.\n\n"
                . $barisPotongan
                . "• *Total Remunerasi Diterima: Rp " . number_format((float) $remun->total_diterima, 0, ',', '.') . "*\n\n"
                . "Dokumen PDF Slip Gaji Anda terlampir langsung pada pesan ini.\n"
                . "(File PDF terproteksi password menggunakan NIK Anda)";

            $status = 'gagal';
            $simulated = false;
            $keterangan = null;
            $nomorTercatat = $normalizedWa;

            try {
                $pdfRequest = Request::create(
                    "/api/remunerasi/slip-gaji/{$idPeriode}/download",
                    'GET',
                    ['id_pegawai' => $remun->id_pegawai]
                );
                $pdfRequest->setUserResolver(fn () => $currentUser);

                $pdfResponse = $laporanController->downloadSlipGaji($pdfRequest, $idPeriode);

                if ($pdfResponse->getStatusCode() === 200) {
                    $pdfBinary = (string) $pdfResponse->getContent();

                    if ($pdfBinary !== '') {
                        $sendResult = $this->whatsAppService->sendDocument($rawNomorWa, $pdfBinary, $filename, $pesan);
                        $status = !empty($sendResult['success']) ? 'terkirim' : 'gagal';
                        $simulated = (bool) ($sendResult['simulated'] ?? false);
                        $keterangan = $sendResult['message'] ?? $sendResult['error'] ?? null;
                        $nomorTercatat = $sendResult['normalized_phone'] ?? $normalizedWa;
                    } else {
                        $keterangan = 'Gagal membuat PDF slip gaji: konten dokumen kosong.';
                    }
                } else {
                    $errPayload = json_decode((string) $pdfResponse->getContent(), true);
                    $errMsg = is_array($errPayload) && !empty($errPayload['message'])
                        ? $errPayload['message']
                        : ('HTTP ' . $pdfResponse->getStatusCode());
                    $keterangan = "Gagal membuat PDF slip gaji ({$errMsg}).";
                }
            } catch (\Throwable $e) {
                Log::error("Gagal memproses lampiran PDF Slip Gaji untuk {$remun->id_pegawai}: " . $e->getMessage());
                $status = 'gagal';
                $keterangan = 'Gagal membuat PDF slip gaji: ' . $e->getMessage();
            }

            RiwayatPengirimanRemunerasi::create([
                'id_perhitungan' => $remun->id_perhitungan,
                'id_pegawai' => $remun->id_pegawai,
                'id_periode' => $idPeriode,
                'nomor_tujuan' => $nomorTercatat,
                'status_pengiriman' => $status,
                'pesan_terkirim' => $pesan,
                'dikirim_oleh' => $pengirim,
                'waktu_kirim' => now(),
            ]);

            if ($status === 'terkirim') {
                $jumlahTerkirim++;
            } else {
                $jumlahGagal++;
            }

            $hasil[] = [
                'id_pegawai' => $remun->id_pegawai,
                'nama_pegawai' => $pegawai?->nama_pegawai ?? '-',
                'nomor_tujuan' => $nomorTercatat,
                'filename' => $filename,
                'status_pengiriman' => $status,
                'simulated' => $simulated,
                'keterangan' => $keterangan,
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => "Proses pengiriman selesai: {$jumlahTerkirim} terkirim, {$jumlahGagal} gagal.",
            'data' => [
                'id_periode' => (int) $idPeriode,
                'jumlah_terkirim' => $jumlahTerkirim,
                'jumlah_gagal' => $jumlahGagal,
                'detail' => $hasil,
            ],
        ], 200);
    }
}
