<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PeriodeRemunerasi extends Model
{
    protected $table = 'periode_remunerasi';
    protected $primaryKey = 'id_periode';

    public const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    protected $fillable = [
        'nama_periode',
        'bulan',
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    /**
     * Ambil atau buat otomatis (firstOrCreate) periode remunerasi untuk bulan & tahun berjalan
     * berdasarkan zona waktu Asia/Jakarta (contoh: "Desember 2026", bulan = 12, tahun = 2026).
     * Otomatis menandai periode bulan-bulan sebelumnya sebagai 'selesai' (tidak aktif) jika kolom status tersedia.
     */
    public static function getOrCreateCurrentPeriode(): self
    {
        $now = Carbon::now('Asia/Jakarta');
        $bulan = (int) $now->month;
        $tahun = (int) $now->year;
        $namaBulan = self::BULAN_INDO[$bulan] ?? $now->format('F');
        $namaPeriode = "{$namaBulan} {$tahun}";
        $tanggalMulai = $now->copy()->startOfMonth()->toDateString();
        $tanggalSelesai = $now->copy()->endOfMonth()->toDateString();

        $hasStatus = Schema::hasColumn('periode_remunerasi', 'status');
        $hasBulan = Schema::hasColumn('periode_remunerasi', 'bulan');
        $hasTahun = Schema::hasColumn('periode_remunerasi', 'tahun');

        // Tandai seluruh periode bulan-bulan sebelumnya menjadi 'selesai' (tidak aktif)
        if ($hasStatus) {
            self::whereDate('tanggal_mulai', '<', $tanggalMulai)
                ->where('status', '!=', 'selesai')
                ->update(['status' => 'selesai']);

            if ($hasBulan && $hasTahun) {
                self::where(function ($q) use ($bulan, $tahun) {
                    $q->where('tahun', '<', $tahun)
                      ->orWhere(function ($sub) use ($bulan, $tahun) {
                          $sub->where('tahun', $tahun)->where('bulan', '<', $bulan);
                      });
                })
                ->where('status', '!=', 'selesai')
                ->update(['status' => 'selesai']);
            }
        }

        // Cek apakah periode bulan & tahun berjalan sudah ada di database
        $currentMonthQuery = self::query()->where(function ($q) use ($namaPeriode, $bulan, $tahun, $hasBulan, $hasTahun) {
            $q->where('nama_periode', $namaPeriode)
              ->orWhere('nama_periode', 'like', $namaPeriode . ' (%')
              ->orWhere(function ($sub) use ($bulan, $tahun) {
                  $sub->whereYear('tanggal_mulai', $tahun)
                      ->whereMonth('tanggal_mulai', $bulan);
              });

            if ($hasBulan && $hasTahun) {
                $q->orWhere(function ($sub) use ($bulan, $tahun) {
                    $sub->where('bulan', $bulan)->where('tahun', $tahun);
                });
            }
        });

        if ($currentMonthQuery->exists()) {
            // Jika ada siklus aktif pada bulan berjalan (atau siklus baru setelah bulan berjalan selesai diverifikasi), gunakan siklus aktif tersebut
            if ($hasStatus) {
                $activeCurrentOrFuture = self::where('status', 'aktif')
                    ->whereDate('tanggal_mulai', '>=', $tanggalMulai)
                    ->orderByDesc('id_periode')
                    ->first();

                if ($activeCurrentOrFuture) {
                    return $activeCurrentOrFuture;
                }
            }

            $existingCurrent = (clone $currentMonthQuery)->orderByDesc('id_periode')->first();
            if ($existingCurrent && $hasStatus && $existingCurrent->status !== 'aktif') {
                $existingCurrent->status = 'aktif';
                $existingCurrent->save();
            }

            return $existingCurrent;
        }

        // Buat otomatis (firstOrCreate) untuk bulan & tahun berjalan
        $matchAttrs = ($hasBulan && $hasTahun)
            ? ['bulan' => $bulan, 'tahun' => $tahun]
            : ['nama_periode' => $namaPeriode];

        $createAttrs = [
            'nama_periode' => $namaPeriode,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ];
        if ($hasStatus) {
            $createAttrs['status'] = 'aktif';
        }
        if ($hasBulan) {
            $createAttrs['bulan'] = $bulan;
        }
        if ($hasTahun) {
            $createAttrs['tahun'] = $tahun;
        }

        $periode = self::firstOrCreate($matchAttrs, $createAttrs);

        if ($hasStatus) {
            if ($periode->status !== 'aktif') {
                $periode->status = 'aktif';
                $periode->save();
            }

            self::where('id_periode', '!=', $periode->id_periode)
                ->where(function ($q) use ($tanggalMulai) {
                    $q->whereDate('tanggal_mulai', '<', $tanggalMulai)
                      ->orWhereNull('tanggal_mulai');
                })
                ->where('status', '!=', 'selesai')
                ->update(['status' => 'selesai']);
        }

        return $periode;
    }

    /**
     * Resolusi periode berdasarkan id_periode eksplisit jika dikirim, atau firstOrCreate periode aktif bulan berjalan
     */
    public static function resolveTargetOrCurrent($idPeriodeInput = null): ?self
    {
        if ($idPeriodeInput !== null && $idPeriodeInput !== '' && (string) $idPeriodeInput !== '0') {
            return self::find($idPeriodeInput);
        }

        return self::getOrCreateCurrentPeriode();
    }
}
