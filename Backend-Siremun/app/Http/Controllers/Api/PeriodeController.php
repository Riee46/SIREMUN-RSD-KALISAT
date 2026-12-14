<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PerhitunganRemunerasi;
use App\Models\PeriodeRemunerasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class PeriodeController extends Controller
{
    /**
     * GET /api/periode/aktif (Helper endpoint opsional untuk mengambil / menginisialisasi periode bulan berjalan)
     */
    public function aktif()
    {
        $periode = PeriodeRemunerasi::getOrCreateCurrentPeriode();

        return response()->json([
            'status' => 'success',
            'message' => 'Periode remunerasi aktif berhasil dimuat.',
            'data' => $periode,
        ], 200);
    }

    /**
     * POST /api/periode
     * Membuat periode remunerasi baru (Khusus Super Admin).
     * Jika parameter tidak dikirim, otomatis firstOrCreate periode bulan & tahun berjalan (Asia/Jakarta).
     */
    public function store(Request $request)
    {
        if (!$request->filled('nama_periode') && !$request->filled('tanggal_mulai') && !$request->filled('tanggal_selesai')) {
            $periode = PeriodeRemunerasi::getOrCreateCurrentPeriode();

            return response()->json([
                'status' => 'success',
                'message' => 'Periode remunerasi bulan berjalan berhasil disiapkan.',
                'data' => $periode,
            ], 200);
        }

        $now = Carbon::now('Asia/Jakarta');
        $defaultNama = (PeriodeRemunerasi::BULAN_INDO[(int) $now->month] ?? $now->format('F')) . ' ' . $now->year;

        if (!$request->filled('nama_periode')) {
            $request->merge(['nama_periode' => $defaultNama]);
        }
        if (!$request->filled('tanggal_mulai')) {
            $request->merge(['tanggal_mulai' => $now->copy()->startOfMonth()->toDateString()]);
        }
        if (!$request->filled('tanggal_selesai')) {
            $request->merge(['tanggal_selesai' => $now->copy()->endOfMonth()->toDateString()]);
        }

        $validator = Validator::make($request->all(), [
            'nama_periode' => 'required|string|max:50',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'nullable|in:aktif,selesai',
        ], [
            'nama_periode.required' => 'Nama periode wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.in' => 'Status periode harus bernilai aktif atau selesai.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $hasStatus = Schema::hasColumn('periode_remunerasi', 'status');
        $statusTarget = $request->input('status', 'aktif');

        $payload = [
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
        ];
        if ($hasStatus) {
            $payload['status'] = $statusTarget;
        }
        if (Schema::hasColumn('periode_remunerasi', 'bulan')) {
            $payload['bulan'] = (int) Carbon::parse($request->tanggal_mulai)->month;
        }
        if (Schema::hasColumn('periode_remunerasi', 'tahun')) {
            $payload['tahun'] = (int) Carbon::parse($request->tanggal_mulai)->year;
        }

        $periode = PeriodeRemunerasi::firstOrCreate(
            ['nama_periode' => $request->nama_periode],
            $payload
        );

        if ($hasStatus && $statusTarget === 'aktif') {
            if ($periode->status !== 'aktif') {
                $periode->status = 'aktif';
                $periode->save();
            }

            PeriodeRemunerasi::where('id_periode', '!=', $periode->id_periode)
                ->whereDate('tanggal_mulai', '<', $periode->tanggal_mulai)
                ->where('status', '!=', 'selesai')
                ->update(['status' => 'selesai']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Periode remunerasi berhasil dibuat.',
            'data' => $periode,
        ], 201);
    }

    /**
     * PUT /api/periode/{id_periode}
     * Memperbarui nama, rentang tanggal, atau status periode (Khusus Super Admin)
     */
    public function update(Request $request, $id_periode)
    {
        $periode = PeriodeRemunerasi::find($id_periode);

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_periode' => 'sometimes|required|string|max:50',
            'tanggal_mulai' => 'sometimes|required|date',
            'tanggal_selesai' => 'sometimes|required|date|after_or_equal:tanggal_mulai',
            'status' => 'sometimes|required|in:aktif,selesai',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.in' => 'Status periode harus bernilai aktif atau selesai.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        if ($request->filled('nama_periode')) {
            $periode->nama_periode = $request->nama_periode;
        }
        if ($request->filled('tanggal_mulai')) {
            $periode->tanggal_mulai = $request->tanggal_mulai;
        }
        if ($request->filled('tanggal_selesai')) {
            $periode->tanggal_selesai = $request->tanggal_selesai;
        }
        if ($request->filled('status') && Schema::hasColumn('periode_remunerasi', 'status')) {
            $periode->status = $request->status;
        }

        $periode->save();

        if (Schema::hasColumn('periode_remunerasi', 'status') && $periode->status === 'aktif' && !empty($periode->tanggal_mulai)) {
            PeriodeRemunerasi::where('id_periode', '!=', $periode->id_periode)
                ->whereDate('tanggal_mulai', '<', $periode->tanggal_mulai)
                ->where('status', '!=', 'selesai')
                ->update(['status' => 'selesai']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data periode remunerasi berhasil diperbarui.',
            'data' => $periode,
        ], 200);
    }

    /**
     * DELETE /api/periode/{id_periode}
     * Menghapus periode jika belum memiliki data perhitungan_remunerasi (Khusus Super Admin)
     */
    public function destroy($id_periode)
    {
        $periode = PeriodeRemunerasi::find($id_periode);

        if (!$periode) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data periode remunerasi tidak ditemukan.',
            ], 404);
        }

        if (PerhitunganRemunerasi::where('id_periode', $id_periode)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Periode tidak dapat dihapus karena sudah memiliki data perhitungan remunerasi.',
            ], 422);
        }

        $periode->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Periode remunerasi berhasil dihapus.',
        ], 200);
    }
}
