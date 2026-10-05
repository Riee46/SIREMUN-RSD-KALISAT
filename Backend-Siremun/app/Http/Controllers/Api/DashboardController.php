<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelayanan;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

class DashboardController extends Controller
{
    /**
     * @OA\Get(
     *      path="/api/user/dashboard",
     *      operationId="getUserDashboard",
     *      tags={"Dashboard"},
     *      summary="Dashboard Pegawai / Tenaga Medis (Role: user)",
     *      description="Menampilkan data diri, periode remunerasi aktif, total tindakan pelayanan, dan rincian nominal remunerasi",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Berhasil memuat dashboard user",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Data Dashboard User berhasil dimuat"),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="pegawai", type="object"),
     *                  @OA\Property(property="periode", type="object"),
     *                  @OA\Property(property="ringkasan_tindakan", type="integer", example=97),
     *                  @OA\Property(property="rincian_remunerasi", type="object",
     *                      @OA\Property(property="total_pelayanan", type="integer", example=97),
     *                      @OA\Property(property="total_bruto", type="number", example=8500000),
     *                      @OA\Property(property="total_pajak", type="number", example=425000),
     *                      @OA\Property(property="total_diterima", type="number", example=8075000),
     *                      @OA\Property(property="status_perhitungan", type="string", example="final")
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(response=401, description="Unauthenticated"),
     *      @OA\Response(response=403, description="Akses ditolak (Role tidak sesuai)")
     * )
     */
    public function userDashboard(Request $request)
    {
        $user = $request->user();
        $idPegawai = $user->id_pegawai;
        $periode = PeriodeRemunerasi::latest('id_periode')->first();

        $ringkasanTindakan = Pelayanan::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->sum('jumlah_tindakan');

        $remunerasi = PerhitunganRemunerasi::where('id_pegawai', $idPegawai)
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->first();

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard User berhasil dimuat',
            'data' => [
                'pegawai' => [
                    'nip' => $user->nip,
                    'nama_pegawai' => $user->pegawai?->nama_pegawai ?? '-',
                    'profesi' => $user->pegawai?->profesi ?? '-',
                    'jabatan' => $user->pegawai?->jabatan ?? '-',
                    'unit_kerja' => $user->pegawai?->unit_kerja ?? '-',
                ],
                'periode' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                ] : null,
                'ringkasan_tindakan' => (int) $ringkasanTindakan,
                'rincian_remunerasi' => [
                    'total_pelayanan' => $remunerasi?->total_pelayanan ?? 0,
                    'total_bruto' => (float) ($remunerasi?->total_bruto ?? 0),
                    'total_pajak' => (float) ($remunerasi?->total_pajak ?? 0),
                    'total_diterima' => (float) ($remunerasi?->total_diterima ?? 0),
                    'status_perhitungan' => $remunerasi?->status_perhitungan ?? 'belum_ada',
                ]
            ]
        ], 200);
    }

    /**
     * @OA\Get(
     *      path="/api/ketua/dashboard",
     *      operationId="getKetuaDashboard",
     *      tags={"Dashboard"},
     *      summary="Dashboard Ketua Remunerasi (Role: ketua_remunerasi)",
     *      description="Menampilkan statistik agregasi pelayanan tertinggi dan terendah berdasarkan periode remunerasi aktif",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="Berhasil memuat dashboard monitoring ketua remunerasi",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Data Dashboard Ketua Remunerasi berhasil dimuat"),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="periode", type="object"),
     *                  @OA\Property(property="statistik_pelayanan_tertinggi", type="array", @OA\Items(type="object")),
     *                  @OA\Property(property="statistik_pelayanan_terendah", type="array", @OA\Items(type="object"))
     *              )
     *          )
     *      ),
     *      @OA\Response(response=401, description="Unauthenticated"),
     *      @OA\Response(response=403, description="Akses ditolak (Role tidak sesuai)")
     * )
     */
    public function ketuaDashboard(Request $request)
    {
        $periode = PeriodeRemunerasi::latest('id_periode')->first();

        $queryStatistik = Pelayanan::select(
            'id_pegawai',
            'jenis_tindakan',
            DB::raw('SUM(jumlah_tindakan) as total_pelayanan')
        )
            ->when($periode, fn($q) => $q->where('id_periode', $periode->id_periode))
            ->groupBy('id_pegawai', 'jenis_tindakan');

        $pelayananTertinggi = (clone $queryStatistik)
            ->orderByDesc('total_pelayanan')
            ->limit(5)
            ->get();

        $pelayananTerendah = (clone $queryStatistik)
            ->orderBy('total_pelayanan', 'asc')
            ->limit(5)
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Data Dashboard Ketua Remunerasi berhasil dimuat',
            'data' => [
                'periode' => $periode ? [
                    'id_periode' => $periode->id_periode,
                    'nama_periode' => $periode->nama_periode,
                ] : null,
                'statistik_pelayanan_tertinggi' => $pelayananTertinggi,
                'statistik_pelayanan_terendah' => $pelayananTerendah,
            ]
        ], 200);
    }

    /**
     * @OA\Get(
     *      path="/api/admin/dashboard",
     *      operationId="getAdminDashboard",
     *      tags={"Dashboard"},
     *      summary="Dashboard Super Admin (Role: super_admin)",
     *      description="Menampilkan ringkasan monitoring keseluruhan sistem bagi Super Administrator",
     *      security={{"sanctum":{}}},
     *      @OA\Response(response=200, description="Berhasil memuat dashboard admin"),
     *      @OA\Response(response=401, description="Unauthenticated"),
     *      @OA\Response(response=403, description="Akses ditolak (Bukan Super Admin)")
     * )
     */
    public function superAdminDashboard(Request $request)
    {
        return $this->ketuaDashboard($request);
    }
}