<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Remunerasi - {{ $periode ?? 'RSD Kalisat' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 7mm 10mm 7mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 7px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }

        /* Kop Surat Resmi */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }
        .kop-logo-cell {
            width: 64px;
            vertical-align: middle;
            text-align: center;
        }
        .kop-logo {
            width: 48px;
            height: auto;
        }
        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
            padding: 0 6px;
        }
        .kop-spacer-cell {
            width: 64px;
        }
        .kop-gov {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0f172a;
            margin: 0;
        }
        .kop-hospital {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0f766e;
            margin: 1px 0;
        }
        .kop-address {
            font-size: 8px;
            color: #475569;
            margin: 0;
        }
        .kop-divider-thick {
            border-top: 2px solid #0f172a;
            margin-top: 4px;
        }
        .kop-divider-thin {
            border-top: 0.8px solid #0f172a;
            margin-top: 1.2px;
            margin-bottom: 8px;
        }

        /* Judul Laporan */
        .doc-title {
            text-align: center;
            margin-bottom: 8px;
        }
        .doc-title h3 {
            margin: 0;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }
        .doc-title p {
            margin: 1px 0 0;
            font-size: 8px;
            color: #475569;
        }

        /* Kotak Metadata Laporan */
        .meta-box {
            width: 100%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .meta-box td {
            padding: 3px 6px;
            font-size: 7.5px;
            vertical-align: middle;
        }
        .meta-label {
            color: #475569;
            width: 14%;
        }
        .meta-colon {
            width: 1%;
            text-align: center;
            color: #475569;
        }
        .meta-val {
            font-weight: bold;
            color: #0f172a;
            width: 18%;
        }
        .meta-val-highlight {
            font-weight: bold;
            color: #047857;
            width: 18%;
        }

        /* Tabel Landscape Seluruh Kolom UI */
        table.data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table thead th {
            font-weight: bold;
            font-size: 6px;
            line-height: 1.15;
            border: 0.6px solid #cbd5e1;
            padding: 3.5px 2px;
            vertical-align: middle;
            text-align: center;
            word-wrap: break-word;
        }
        .th-group-identitas {
            background-color: #f1f5f9;
            color: #334155;
            text-transform: uppercase;
        }
        .th-group-excel {
            background-color: #eff6ff;
            color: #1e3a8a;
            text-transform: uppercase;
        }
        .th-group-manual {
            background-color: #fdf2f8;
            color: #9d174d;
            text-transform: uppercase;
        }
        .th-group-hasil {
            background-color: #ecfdf5;
            color: #047857;
            text-transform: uppercase;
        }
        .th-sub-identitas {
            background-color: #f8fafc;
            color: #0f172a;
        }
        .th-sub-excel {
            background-color: #f8fafc;
            color: #0f172a;
        }
        .th-sub-manual {
            background-color: #fffcfd;
            color: #9d174d;
        }
        .th-sub-hasil {
            background-color: #ecfdf5;
            color: #047857;
        }

        table.data-table tbody td {
            border: 0.6px solid #e2e8f0;
            padding: 3px 2px;
            font-size: 6px;
            color: #1e293b;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.data-table tbody tr:nth-child(even) td {
            background-color: #fcfdfe;
        }
        .cell-no {
            text-align: center;
            color: #64748b;
        }
        .cell-nama {
            text-align: left;
            font-weight: bold;
            font-size: 6.3px;
            color: #0f172a;
        }
        .cell-nik {
            text-align: left;
            font-size: 5.8px;
            color: #475569;
        }
        .cell-profesi {
            text-align: left;
            font-size: 5.9px;
            color: #334155;
        }
        .cell-money {
            text-align: right;
            font-size: 5.9px;
            white-space: nowrap;
        }
        .cell-manual {
            text-align: right;
            font-size: 5.9px;
            background-color: #fffefe;
            white-space: nowrap;
        }
        .cell-remun {
            text-align: right;
            font-weight: bold;
            font-size: 6.2px;
            background-color: #f0fdf4 !important;
            color: #047857;
            white-space: nowrap;
        }

        /* Baris GRAND TOTAL per Kolom */
        table.data-table tr.total-row td {
            background-color: #e6f7f4 !important;
            border-top: 1.2px solid #0f766e;
            border-bottom: 1.2px solid #0f766e;
            font-weight: bold;
            font-size: 5.9px;
            color: #0f766e;
            padding: 4px 2px;
        }
        table.data-table tr.total-row td.total-final {
            background-color: #d1fae5 !important;
            color: #065f46;
            font-size: 6.3px;
        }

        .currency-note {
            font-size: 6.8px;
            color: #64748b;
            margin-bottom: 3px;
            text-align: right;
        }

        /* Blok Tanda Tangan Kanan Bawah */
        .signature-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }
        .signature-left {
            width: 72%;
            vertical-align: top;
            font-size: 7px;
            color: #64748b;
        }
        .signature-right {
            width: 28%;
            text-align: center;
            vertical-align: top;
            font-size: 8px;
            color: #0f172a;
        }
        .signature-space {
            height: 44px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $fmtRp = function ($val) {
            $num = (float) ($val ?? 0);
            return 'Rp ' . number_format($num, 0, ',', '.');
        };
        $gt = $grand_totals ?? [];
    @endphp

    <!-- KOP SURAT RESMI -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if (!empty($logo_base64))
                    <img src="{{ $logo_base64 }}" alt="Logo RSD Kalisat" class="kop-logo">
                @endif
            </td>
            <td class="kop-text-cell">
                <p class="kop-gov">PEMERINTAH KABUPATEN JEMBER</p>
                <p class="kop-hospital">RUMAH SAKIT DAERAH KALISAT</p>
                <p class="kop-address">
                    Jl. MH. Thamrin No. 31, Kalisat, Kabupaten Jember, Jawa Timur 68193 &bull; Telp. (0331) 591038 &bull; Sistem Informasi Remunerasi (SIREMUN)
                </p>
            </td>
            <td class="kop-spacer-cell"></td>
        </tr>
    </table>
    <div class="kop-divider-thick"></div>
    <div class="kop-divider-thin"></div>

    <!-- JUDUL LAPORAN -->
    <div class="doc-title">
        <h3>LAPORAN RINCIAN REMUNERASI TENAGA MEDIS</h3>
        <p>{{ ($filter_profesi ?? 'Semua Profesi') === 'Semua Profesi' ? 'Rekapitulasi Seluruh Komponen Remunerasi Tenaga Medis Terverifikasi' : 'Filter Profesi: ' . $filter_profesi }}</p>
    </div>

    <!-- METADATA LAPORAN -->
    <table class="meta-box">
        <tr>
            <td class="meta-label">Periode Remunerasi</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $periode ?? '-' }}</td>
            <td class="meta-label">Total Jasa Pelayanan</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $fmtRp($grand_total_jasa ?? 0) }}</td>
            <td class="meta-label">Total Pajak (PPh 21)</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $fmtRp($grand_total_pajak ?? ($gt['total_pajak'] ?? 0)) }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Tenaga Medis</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $jumlah_tenaga_medis ?? 0 }} Orang</td>
            <td class="meta-label">Total Potongan</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $fmtRp($grand_total_potongan ?? 0) }}</td>
            <td class="meta-label">Total Remunerasi Bersih</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-highlight">{{ $fmtRp($grand_total_remunerasi ?? 0) }}</td>
        </tr>
        <tr>
            <td class="meta-label">Filter Profesi</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $filter_profesi ?? 'Semua Profesi' }}</td>
            <td class="meta-label">Total Bruto</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $fmtRp($grand_total_bruto ?? ($gt['total_bruto'] ?? 0)) }}</td>
            <td class="meta-label">Tanggal Cetak</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $tanggal_cetak ?? '-' }}</td>
        </tr>
    </table>

    <!-- TABEL RINCIAN SELURUH KOLOM (LANDSCAPE) -->
    <table class="data-table">
        <colgroup>
            <col style="width: 2.0%;">  <!-- No -->
            <col style="width: 8.6%;">  <!-- Nama Dokter -->
            <col style="width: 5.8%;">  <!-- NIK -->
            <col style="width: 6.4%;">  <!-- Profesi -->
            <col style="width: 4.8%;">  <!-- RJ Umum -->
            <col style="width: 4.8%;">  <!-- RI Umum -->
            <col style="width: 4.8%;">  <!-- RI BPJS -->
            <col style="width: 4.8%;">  <!-- RJ BPJS -->
            <col style="width: 4.8%;">  <!-- Raber -->
            <col style="width: 4.7%;">  <!-- IGD -->
            <col style="width: 4.7%;">  <!-- Anestesi -->
            <col style="width: 4.5%;">  <!-- ERACS -->
            <col style="width: 4.6%;">  <!-- Radiologi X-Ray -->
            <col style="width: 4.6%;">  <!-- Radiologi USG -->
            <col style="width: 4.6%;">  <!-- Patologi Klinik -->
            <col style="width: 4.6%;">  <!-- Ekokardiografi -->
            <col style="width: 4.7%;">  <!-- Operasi Mata -->
            <col style="width: 4.8%;">  <!-- Operasi -->
            <col style="width: 4.9%;">  <!-- Pengurangan Jasa Pelayanan -->
            <col style="width: 6.5%;">  <!-- Total Remunerasi -->
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2" class="th-group-identitas">NO</th>
                <th colspan="3" class="th-group-identitas">IDENTITAS DOKTER</th>
                <th colspan="5" class="th-group-excel">DATA EXCEL</th>
                <th colspan="10" class="th-group-manual">TAMBAHAN MANUAL</th>
                <th colspan="1" class="th-group-hasil">HASIL</th>
            </tr>
            <tr>
                <th class="th-sub-identitas">Nama Dokter</th>
                <th class="th-sub-identitas">NIK</th>
                <th class="th-sub-identitas">Profesi</th>

                <th class="th-sub-excel">RJ Umum</th>
                <th class="th-sub-excel">RI Umum</th>
                <th class="th-sub-excel">RI BPJS</th>
                <th class="th-sub-excel">RJ BPJS</th>
                <th class="th-sub-excel">Raber</th>

                <th class="th-sub-manual">IGD</th>
                <th class="th-sub-manual">Anestesi</th>
                <th class="th-sub-manual">ERACS</th>
                <th class="th-sub-manual">Radiologi X-Ray</th>
                <th class="th-sub-manual">Radiologi USG</th>
                <th class="th-sub-manual">Patologi Klinik</th>
                <th class="th-sub-manual">Ekokardiografi</th>
                <th class="th-sub-manual">Operasi Mata</th>
                <th class="th-sub-manual">Operasi</th>
                <th class="th-sub-manual">Pengurangan Jasa</th>

                <th class="th-sub-hasil">Total Remunerasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pegawai ?? [] as $index => $row)
                <tr>
                    <td class="cell-no">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="cell-nama">{{ $row['nama_pegawai'] ?? $row['nama_tenaga_medis'] ?? '-' }}</td>
                    <td class="cell-nik">{{ $row['nik'] ?? '-' }}</td>
                    <td class="cell-profesi">{{ $row['profesi'] ?? '-' }}</td>

                    <!-- Data Excel -->
                    <td class="cell-money">{{ $fmtRp($row['jasa_rajal'] ?? $row['rj_umum'] ?? 0) }}</td>
                    <td class="cell-money">{{ $fmtRp($row['jasa_ranap'] ?? $row['ri_umum'] ?? 0) }}</td>
                    <td class="cell-money">{{ $fmtRp($row['ri_bpjs'] ?? 0) }}</td>
                    <td class="cell-money">{{ $fmtRp($row['rj_bpjs'] ?? 0) }}</td>
                    <td class="cell-money">{{ $fmtRp($row['raber'] ?? 0) }}</td>

                    <!-- Tambahan Manual & Pengurangan -->
                    <td class="cell-manual">{{ $fmtRp($row['jasa_igd'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_anestesi'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['insentif_eracs'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_radiologi_xray'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_radiologi_usg'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_patologi_klinik'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_ekokardiografi'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_operasi_mata'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['jasa_operasi'] ?? 0) }}</td>
                    <td class="cell-manual">{{ $fmtRp($row['pengurangan_jasa_pelayanan'] ?? 0) }}</td>

                    <!-- Hasil -->
                    <td class="cell-remun">{{ $fmtRp($row['total_diterima'] ?? $row['remunerasi'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="20" style="text-align: center; padding: 14px; color: #64748b; font-size: 8px;">
                        Data Remunerasi Tidak Ditemukan!
                    </td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="4" style="text-align: left; padding-left: 6px;">
                    GRAND TOTAL &bull; {{ $jumlah_tenaga_medis ?? 0 }} Tenaga Medis
                </td>
                <td class="cell-money">{{ $fmtRp($gt['rj_umum'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['ri_umum'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['ri_bpjs'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['rj_bpjs'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['raber'] ?? 0) }}</td>

                <td class="cell-money">{{ $fmtRp($gt['jasa_igd'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_anestesi'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['insentif_eracs'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_radiologi_xray'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_radiologi_usg'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_patologi_klinik'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_ekokardiografi'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_operasi_mata'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['jasa_operasi'] ?? 0) }}</td>
                <td class="cell-money">{{ $fmtRp($gt['pengurangan_jasa_pelayanan'] ?? 0) }}</td>

                <td class="cell-money total-final">{{ $fmtRp($gt['total_diterima'] ?? $grand_total_remunerasi ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- TANDA TANGAN KANAN BAWAH -->
    <table class="signature-wrapper">
        <tr>
            <td class="signature-left">
                Catatan: Total Remunerasi merupakan nilai bersih diterima setelah memperhitungkan Jasa Kepantasan (jika berlaku), Pengurangan Jasa Pelayanan, dan Pajak PPh 21 (5%).
            </td>
            <td class="signature-right">
                <div>Jember, {{ $tanggal_cetak ?? '-' }}</div>
                <div style="margin-top: 2px;">Ketua Remunerasi,</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $ketua_remunerasi ?? 'dr. Koeshar Yudaryarto' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
