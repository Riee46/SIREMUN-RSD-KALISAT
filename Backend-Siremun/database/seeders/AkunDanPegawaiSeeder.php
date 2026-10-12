<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AkunDanPegawaiSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Data Pegawai (SIMPEG) - Dilengkapi variasi dokter untuk statistik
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
            ],
            [
                'id_pegawai' => 'PEG-004',
                'nip' => '198803152019032004',
                'nama_pegawai' => 'dr. Siti Aminah, Sp.OG',
                'profesi' => 'Dokter Spesialis Kandungan',
                'jabatan' => 'Tenaga Medis',
                'unit_kerja' => 'Poli Kandungan',
            ],
            [
                'id_pegawai' => 'PEG-005',
                'nip' => '199207202020121005',
                'nama_pegawai' => 'dr. Dimas Setiawan, Sp.B',
                'profesi' => 'Dokter Spesialis Bedah',
                'jabatan' => 'Tenaga Medis',
                'unit_kerja' => 'Instalasi Bedah Sentral',
            ],
            [
                'id_pegawai' => 'PEG-006',
                'nip' => '199411052022032006',
                'nama_pegawai' => 'dr. Maya Kartika',
                'profesi' => 'Dokter Umum',
                'jabatan' => 'Tenaga Medis',
                'unit_kerja' => 'IGD',
            ],
        ];

        foreach ($pegawaiData as $p) {
            DB::table('pegawai')->updateOrInsert(['id_pegawai' => $p['id_pegawai']], $p);
        }

        // 2. Data Akun Login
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
            ],
            [
                'id_pegawai' => 'PEG-004',
                'nip' => '198803152019032004',
                'role' => 'user',
                'password' => Hash::make('password123'),
                'email' => 'siti@rsdkalisat.com',
                'nomor_whatsapp' => '081234567894',
                'updated_at' => now(),
            ],
            [
                'id_pegawai' => 'PEG-005',
                'nip' => '199207202020121005',
                'role' => 'user',
                'password' => Hash::make('password123'),
                'email' => 'dimas@rsdkalisat.com',
                'nomor_whatsapp' => '081234567895',
                'updated_at' => now(),
            ],
            [
                'id_pegawai' => 'PEG-006',
                'nip' => '199411052022032006',
                'role' => 'user',
                'password' => Hash::make('password123'),
                'email' => 'maya@rsdkalisat.com',
                'nomor_whatsapp' => '081234567896',
                'updated_at' => now(),
            ],
        ];

        foreach ($akunData as $a) {
            DB::table('akun')->updateOrInsert(
                ['nip' => $a['nip']],
                array_merge($a, ['created_at' => now()])
            );
        }

        // 3. Data Periode (Juli, Agustus, September 2026)
        $periodeList = [
            [
                'id_periode' => 1,
                'nama_periode' => 'Juli 2026',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-07-31',
            ],
            [
                'id_periode' => 2,
                'nama_periode' => 'Agustus 2026',
                'tanggal_mulai' => '2026-08-01',
                'tanggal_selesai' => '2026-08-31',
            ],
            [
                'id_periode' => 3,
                'nama_periode' => 'September 2026',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2026-09-30',
            ],
        ];

        foreach ($periodeList as $peri) {
            DB::table('periode_remunerasi')->updateOrInsert(
                ['id_periode' => $peri['id_periode']],
                array_merge($peri, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        // 4. Bersihkan tabel transaksi secara aman
        Schema::disableForeignKeyConstraints();
        DB::table('detail_remunerasi')->truncate();
        DB::table('slip_gaji')->truncate();
        DB::table('perhitungan_remunerasi')->truncate();
        DB::table('pelayanan')->truncate();
        Schema::enableForeignKeyConstraints();

        // 5. Data Transaksi Pelayanan (Jumlah Diset Belasan: 10 - 19)
        // --- Periode 1: Juli 2026 ---
        DB::table('pelayanan')->insert([
            ['id_pegawai' => 'PEG-001', 'id_periode' => 1, 'jenis_tindakan' => 'Konsultasi Spesialis Anak', 'jumlah_tindakan' => 16, 'jumlah_pasien' => 16, 'tanggal_pelayanan' => '2026-07-15', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-004', 'id_periode' => 1, 'jenis_tindakan' => 'Pemeriksaan USG Kandungan', 'jumlah_tindakan' => 18, 'jumlah_pasien' => 18, 'tanggal_pelayanan' => '2026-07-14', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-005', 'id_periode' => 1, 'jenis_tindakan' => 'Tindakan Bedah Minor', 'jumlah_tindakan' => 14, 'jumlah_pasien' => 14, 'tanggal_pelayanan' => '2026-07-18', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-006', 'id_periode' => 1, 'jenis_tindakan' => 'Triase & Penanganan IGD', 'jumlah_tindakan' => 19, 'jumlah_pasien' => 19, 'tanggal_pelayanan' => '2026-07-10', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-002', 'id_periode' => 1, 'jenis_tindakan' => 'Pemeriksaan Umum Rawat Jalan', 'jumlah_tindakan' => 12, 'jumlah_pasien' => 12, 'tanggal_pelayanan' => '2026-07-12', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-001', 'id_periode' => 1, 'jenis_tindakan' => 'Tindakan Nebulasi Anak', 'jumlah_tindakan' => 10, 'jumlah_pasien' => 10, 'tanggal_pelayanan' => '2026-07-20', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('perhitungan_remunerasi')->insert([
            'id_pegawai' => 'PEG-001',
            'id_periode' => 1,
            'total_pelayanan' => 16,
            'total_pasien' => 16,
            'total_bruto' => 7000000.00,
            'total_pajak' => 350000.00,
            'total_diterima' => 6650000.00,
            'jenis_perhitungan' => 'reguler',
            'status_perhitungan' => 'final',
            'tanggal_perhitungan' => '2026-07-31',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // --- Periode 2: Agustus 2026 ---
        DB::table('pelayanan')->insert([
            ['id_pegawai' => 'PEG-001', 'id_periode' => 2, 'jenis_tindakan' => 'Konsultasi Spesialis Anak', 'jumlah_tindakan' => 18, 'jumlah_pasien' => 18, 'tanggal_pelayanan' => '2026-08-14', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-004', 'id_periode' => 2, 'jenis_tindakan' => 'Pemeriksaan USG Kandungan', 'jumlah_tindakan' => 19, 'jumlah_pasien' => 19, 'tanggal_pelayanan' => '2026-08-15', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-005', 'id_periode' => 2, 'jenis_tindakan' => 'Tindakan Bedah Minor', 'jumlah_tindakan' => 15, 'jumlah_pasien' => 15, 'tanggal_pelayanan' => '2026-08-18', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-006', 'id_periode' => 2, 'jenis_tindakan' => 'Triase & Penanganan IGD', 'jumlah_tindakan' => 17, 'jumlah_pasien' => 17, 'tanggal_pelayanan' => '2026-08-11', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-002', 'id_periode' => 2, 'jenis_tindakan' => 'Pemeriksaan Umum Rawat Jalan', 'jumlah_tindakan' => 13, 'jumlah_pasien' => 13, 'tanggal_pelayanan' => '2026-08-10', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-001', 'id_periode' => 2, 'jenis_tindakan' => 'Tindakan Nebulasi Anak', 'jumlah_tindakan' => 11, 'jumlah_pasien' => 11, 'tanggal_pelayanan' => '2026-08-16', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('perhitungan_remunerasi')->insert([
            'id_pegawai' => 'PEG-001',
            'id_periode' => 2,
            'total_pelayanan' => 18,
            'total_pasien' => 18,
            'total_bruto' => 7900000.00,
            'total_pajak' => 395000.00,
            'total_diterima' => 7505000.00,
            'jenis_perhitungan' => 'reguler',
            'status_perhitungan' => 'final',
            'tanggal_perhitungan' => '2026-08-31',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // --- Periode 3: September 2026 ---
        DB::table('pelayanan')->insert([
            ['id_pegawai' => 'PEG-001', 'id_periode' => 3, 'jenis_tindakan' => 'Konsultasi Spesialis Anak', 'jumlah_tindakan' => 19, 'jumlah_pasien' => 19, 'tanggal_pelayanan' => '2026-09-15', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-004', 'id_periode' => 3, 'jenis_tindakan' => 'Pemeriksaan USG Kandungan', 'jumlah_tindakan' => 18, 'jumlah_pasien' => 18, 'tanggal_pelayanan' => '2026-09-16', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-005', 'id_periode' => 3, 'jenis_tindakan' => 'Tindakan Bedah Minor', 'jumlah_tindakan' => 16, 'jumlah_pasien' => 16, 'tanggal_pelayanan' => '2026-09-20', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-006', 'id_periode' => 3, 'jenis_tindakan' => 'Triase & Penanganan IGD', 'jumlah_tindakan' => 17, 'jumlah_pasien' => 17, 'tanggal_pelayanan' => '2026-09-12', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-002', 'id_periode' => 3, 'jenis_tindakan' => 'Pemeriksaan Umum Rawat Jalan', 'jumlah_tindakan' => 14, 'jumlah_pasien' => 14, 'tanggal_pelayanan' => '2026-09-18', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
            ['id_pegawai' => 'PEG-001', 'id_periode' => 3, 'jenis_tindakan' => 'Tindakan Nebulasi Anak', 'jumlah_tindakan' => 12, 'jumlah_pasien' => 12, 'tanggal_pelayanan' => '2026-09-16', 'sumber_data' => 'excel', 'status_validasi' => 'valid', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $idPerhitungan3 = DB::table('perhitungan_remunerasi')->insertGetId([
            'id_pegawai' => 'PEG-001',
            'id_periode' => 3,
            'total_pelayanan' => 19,
            'total_pasien' => 19,
            'total_bruto' => 8500000.00,
            'total_pajak' => 425000.00,
            'total_diterima' => 8075000.00,
            'jenis_perhitungan' => 'reguler',
            'status_perhitungan' => 'final',
            'tanggal_perhitungan' => '2026-09-30',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        DB::table('slip_gaji')->insert([
            'id_perhitungan' => $idPerhitungan3,
            'nomor_slip' => 'SLIP/2026/09/PEG001',
            'tanggal_terbit' => '2026-09-30',
            'file_slip' => 'slips/slip_september_2026_peg001.pdf',
            'status_pengiriman' => 'terkirim',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}