<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AkunDanPegawaiSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Data Pegawai (SIMPEG)
        $pegawaiData = [
            [
                'id_pegawai' => 'PEG-001',
                'nip' => '199001012022031001',
                'nama_pegawai' => 'dr. Budi Santoso, Sp.A',
                'profesi' => 'Dokter Spesialis Anak',
                'jabatan' => 'Tenaga Medis',
                'unit_kerja' => 'Poli Anak',
            ],
            [
                'id_pegawai' => 'PEG-002',
                'nip' => '198505122015021002',
                'nama_pegawai' => 'dr. Hendra Prasetya',
                'profesi' => 'Dokter Umum',
                'jabatan' => 'Ketua Remunerasi',
                'unit_kerja' => 'Tim Remunerasi RSD Kalisat',
            ],
            [
                'id_pegawai' => 'PEG-003',
                'nip' => 'admin01',
                'nama_pegawai' => 'Administrator SIM-RS',
                'profesi' => 'Pranata Komputer',
                'jabatan' => 'Super Admin',
                'unit_kerja' => 'Instalasi TI',
            ]
        ];

        foreach ($pegawaiData as $p) {
            DB::table('pegawai')->updateOrInsert(['id_pegawai' => $p['id_pegawai']], $p);
        }

        // 2. Data Akun Login (NIP & Password)
        $akunData = [
            [
                'id_pegawai' => 'PEG-001',
                'nip' => '199001012022031001',
                'role' => 'user',
                'password' => Hash::make('password123'),
                'email' => 'budi@rsdkalisat.com',
                'nomor_whatsapp' => '081234567891',
                'updated_at' => now(),
            ],
            [
                'id_pegawai' => 'PEG-002',
                'nip' => '198505122015021002',
                'role' => 'ketua_remunerasi',
                'password' => Hash::make('password123'),
                'email' => 'hendra@rsdkalisat.com',
                'nomor_whatsapp' => '081234567892',
                'updated_at' => now(),
            ],
            [
                'id_pegawai' => 'PEG-003',
                'nip' => 'admin01',
                'role' => 'super_admin',
                'password' => Hash::make('password123'),
                'email' => 'admin@rsdkalisat.com',
                'nomor_whatsapp' => '081234567893',
                'updated_at' => now(),
            ]
        ];

        foreach ($akunData as $a) {
            DB::table('akun')->updateOrInsert(
                ['nip' => $a['nip']],
                array_merge($a, ['created_at' => now()])
            );
        }

        // 3. Periode Remunerasi (Cek atau Buat ID 1)
        $periode = DB::table('periode_remunerasi')->where('id_periode', 1)->first();
        if (!$periode) {
            $periodeId = DB::table('periode_remunerasi')->insertGetId([
                'id_periode' => 1,
                'nama_periode' => 'September 2026',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2026-09-30',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $periodeId = $periode->id_periode;
        }

        // 4. Data Pelayanan (Hapus data periode ini dulu agar tidak dobel saat di-reseed)
        DB::table('pelayanan')->where('id_periode', $periodeId)->delete();
        DB::table('pelayanan')->insert([
            [
                'id_pegawai' => 'PEG-001',
                'id_periode' => $periodeId,
                'jenis_tindakan' => 'Konsultasi Spesialis Anak',
                'jumlah_tindakan' => 85,
                'jumlah_pasien' => 85,
                'tanggal_pelayanan' => '2026-09-15',
                'sumber_data' => 'excel',
                'status_validasi' => 'valid',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_pegawai' => 'PEG-001',
                'id_periode' => $periodeId,
                'jenis_tindakan' => 'Tindakan Nebulasi Anak',
                'jumlah_tindakan' => 12,
                'jumlah_pasien' => 12,
                'tanggal_pelayanan' => '2026-09-16',
                'sumber_data' => 'excel',
                'status_validasi' => 'valid',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // 5. Data Perhitungan Remunerasi Tenaga Medis (dr. Budi)
        DB::table('perhitungan_remunerasi')->where('id_periode', $periodeId)->delete();
        $idPerhitungan = DB::table('perhitungan_remunerasi')->insertGetId([
            'id_pegawai' => 'PEG-001',
            'id_periode' => $periodeId,
            'total_pelayanan' => 97,
            'total_pasien' => 97,
            'total_bruto' => 8500000.00,
            'total_pajak' => 425000.00,
            'total_diterima' => 8075000.00,
            'jenis_perhitungan' => 'reguler',
            'status_perhitungan' => 'final',
            'tanggal_perhitungan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 6. Data Slip Gaji
        DB::table('slip_gaji')->where('id_perhitungan', $idPerhitungan)->delete();
        DB::table('slip_gaji')->insert([
            'id_perhitungan' => $idPerhitungan,
            'nomor_slip' => 'SLIP/2026/09/PEG001',
            'tanggal_terbit' => '2026-09-30',
            'file_slip' => 'slips/slip_september_2026_peg001.pdf',
            'status_pengiriman' => 'terkirim',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}