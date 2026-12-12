<?php

namespace Database\Seeders;

use App\Models\SimpegPegawaiSumber;
use Illuminate\Database\Seeder;

class SimpegPegawaiSeeder extends Seeder
{
    /**
     * Seed tabel simpeg_pegawai_sumber dengan data realistis Tenaga Medis RSD Kalisat
     * beserta data pegawai Non-Medis sebagai pembanding filter sinkronisasi.
     * Aman dijalankan berulang kali tanpa duplikasi (updateOrCreate).
     */
    public function run(): void
    {
        $dataSimpeg = [
            // === KELOMPOK TENAGA MEDIS & TENAGA KESEHATAN (AKAN TERSINKRONISASI) ===
            [
                'nip' => '199001012022031001',
                'nik' => '3509011508900001',
                'nama' => 'dr. Budi Santoso, Sp.A',
                'kategori_profesi' => 'Dokter Spesialis Anak',
                'jabatan' => 'Dokter Ahli Muda',
                'unit_kerja' => 'Poli Anak',
                'golongan' => 'III/c',
                'nomor_whatsapp' => '081234567891',
            ],
            [
                'nip' => '198505122015021002',
                'nik' => '3509011205850002',
                'nama' => 'dr. Koeshar Yudaryarto',
                'kategori_profesi' => 'Dokter Umum',
                'jabatan' => 'Ketua Remunerasi',
                'unit_kerja' => 'Tim Remunerasi RSD Kalisat',
                'golongan' => 'IV/a',
                'nomor_whatsapp' => '081234567892',
            ],
            [
                'nip' => '198803152019032004',
                'nik' => '3509011503880004',
                'nama' => 'dr. Siti Aminah, Sp.OG',
                'kategori_profesi' => 'Dokter Spesialis Kandungan',
                'jabatan' => 'Dokter Ahli Madya',
                'unit_kerja' => 'Poli Kandungan',
                'golongan' => 'IV/a',
                'nomor_whatsapp' => '081234567894',
            ],
            [
                'nip' => '199207202020121005',
                'nik' => '3509012007920005',
                'nama' => 'dr. Dimas Setiawan, Sp.B',
                'kategori_profesi' => 'Dokter Spesialis Bedah',
                'jabatan' => 'Dokter Ahli Muda',
                'unit_kerja' => 'Instalasi Bedah Sentral',
                'golongan' => 'III/d',
                'nomor_whatsapp' => '081234567895',
            ],
            [
                'nip' => '199411052022032006',
                'nik' => '3509010511940006',
                'nama' => 'dr. Maya Kartika, Sp.An',
                'kategori_profesi' => 'Dokter Spesialis Anestesi',
                'jabatan' => 'Dokter Ahli Pertama',
                'unit_kerja' => 'Instalasi Anestesi & ICU',
                'golongan' => 'III/b',
                'nomor_whatsapp' => '081234567896',
            ],
            [
                'nip' => '198604182014031007',
                'nik' => '3509011804860007',
                'nama' => 'dr. Arif Rahman, Sp.A',
                'kategori_profesi' => 'Dokter Spesialis Anak',
                'jabatan' => 'Dokter Ahli Madya',
                'unit_kerja' => 'Poli Anak',
                'golongan' => 'IV/a',
                'nomor_whatsapp' => '081234567897',
            ],
            [
                'nip' => '198709222016011008',
                'nik' => '3509012209870008',
                'nama' => 'dr. Hendro Wicaksono, Sp.PD',
                'kategori_profesi' => 'Dokter Spesialis Penyakit Dalam',
                'jabatan' => 'Dokter Ahli Muda',
                'unit_kerja' => 'Poli Penyakit Dalam',
                'golongan' => 'III/d',
                'nomor_whatsapp' => '081234567898',
            ],
            [
                'nip' => '198912102018022009',
                'nik' => '3509011012890009',
                'nama' => 'dr. Retno Wulandari, Sp.M',
                'kategori_profesi' => 'Dokter Spesialis Mata',
                'jabatan' => 'Dokter Ahli Muda',
                'unit_kerja' => 'Poli Mata',
                'golongan' => 'III/c',
                'nomor_whatsapp' => '081234567899',
            ],
            [
                'nip' => '199106142019031010',
                'nik' => '3509011406910010',
                'nama' => 'dr. Fajar Hidayat, Sp.Rad',
                'kategori_profesi' => 'Dokter Spesialis Radiologi',
                'jabatan' => 'Dokter Ahli Pertama',
                'unit_kerja' => 'Instalasi Radiologi',
                'golongan' => 'III/b',
                'nomor_whatsapp' => '081234567900',
            ],
            [
                'nip' => '199302252020122011',
                'nik' => '3509012502930011',
                'nama' => 'dr. Dwi Lestari',
                'kategori_profesi' => 'Dokter Umum',
                'jabatan' => 'Dokter Jaga IGD',
                'unit_kerja' => 'Instalasi Gawat Darurat',
                'golongan' => 'III/b',
                'nomor_whatsapp' => '081234567901',
            ],
            [
                'nip' => '199108032019032012',
                'nik' => '3509010308910012',
                'nama' => 'drg. Ratna Puspita',
                'kategori_profesi' => 'Dokter Gigi',
                'jabatan' => 'Dokter Gigi Pertama',
                'unit_kerja' => 'Poli Gigi & Mulut',
                'golongan' => 'III/b',
                'nomor_whatsapp' => '081234567902',
            ],
            [
                'nip' => '199205172018032013',
                'nik' => '3509011705920013',
                'nama' => 'Ns. Rina Kartikasari, S.Kep.',
                'kategori_profesi' => 'Perawat',
                'jabatan' => 'Perawat Ahli Pertama',
                'unit_kerja' => 'Instalasi Rawat Inap',
                'golongan' => 'III/a',
                'nomor_whatsapp' => '081234567903',
            ],
            [
                'nip' => '199408212020122014',
                'nik' => '3509012108940014',
                'nama' => 'Nurul Hidayati, A.Md.Keb.',
                'kategori_profesi' => 'Bidan',
                'jabatan' => 'Bidan Terampil',
                'unit_kerja' => 'Ruang Bersalin (VK)',
                'golongan' => 'II/c',
                'nomor_whatsapp' => '081234567904',
            ],
            [
                'nip' => '199010112017031015',
                'nik' => '3509011110900015',
                'nama' => 'apt. Wahyu Pratama, S.Farm.',
                'kategori_profesi' => 'Apoteker',
                'jabatan' => 'Apoteker Ahli Muda',
                'unit_kerja' => 'Instalasi Farmasi',
                'golongan' => 'III/c',
                'nomor_whatsapp' => '081234567905',
            ],

            // === KELOMPOK NON-MEDIS / PEMBANDING FILTER (TIDAK DISINKRONKAN KE TENAGA MEDIS) ===
            [
                'nip' => 'admin01',
                'nik' => '3509012001950003',
                'nama' => 'Husyainus Sobri, S.Kom.',
                'kategori_profesi' => 'Pranata Komputer',
                'jabatan' => 'Super Admin TI',
                'unit_kerja' => 'Instalasi TI',
                'golongan' => 'III/a',
                'nomor_whatsapp' => '081234567893',
            ],
            [
                'nip' => '198703092014021021',
                'nik' => '3509010903870021',
                'nama' => 'Bambang Suryono, S.E.',
                'kategori_profesi' => 'Bendahara Keuangan',
                'jabatan' => 'Staf Keuangan',
                'unit_kerja' => 'Bagian Keuangan',
                'golongan' => 'III/b',
                'nomor_whatsapp' => '081234567921',
            ],
            [
                'nip' => '199104122018012022',
                'nik' => '3509011204910022',
                'nama' => 'Lilik Handayani, S.AP.',
                'kategori_profesi' => 'Administrasi Umum',
                'jabatan' => 'Pengadministrasi Umum',
                'unit_kerja' => 'Subbagian Tata Usaha',
                'golongan' => 'III/a',
                'nomor_whatsapp' => '081234567922',
            ],
            [
                'nip' => null,
                'nik' => '3509012807950023',
                'nama' => 'Sugeng Riyadi',
                'kategori_profesi' => 'Petugas Keamanan',
                'jabatan' => 'Komandan Regu Satpam',
                'unit_kerja' => 'Unit Pengamanan RS',
                'golongan' => '-',
                'nomor_whatsapp' => '081234567923',
            ],
        ];

        foreach ($dataSimpeg as $item) {
            SimpegPegawaiSumber::updateOrCreate(
                ['nik' => $item['nik']],
                $item
            );
        }
    }
}
