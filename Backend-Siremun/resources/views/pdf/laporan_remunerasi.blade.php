<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Laporan Remunerasi - {{ $periode ?? 'RSD Kalisat Jember' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 8mm 10mm 8mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 7px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        /* Header Kop SIREMUN - RSD Kalisat Jember */
        .header-bar {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #007f75;
            margin-bottom: 10px;
        }
        .header-bar td {
            padding-bottom: 7px;
            vertical-align: middle;
        }
        .brand-logo-cell {
            width: 44px;
        }
        .brand-logo {
            width: 36px;
            height: auto;
        }
        .brand-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            letter-spacing: 0.4px;
        }
        .brand-sub {
            font-size: 8.5px;
            color: #64748b;
            margin: 1px 0 0;
        }
        .header-right {
            text-align: right;
        }
        .page-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .page-subtitle {
            font-size: 8.5px;
            color: #64748b;
            margin: 2px 0 0;
        }

        /* 3 Kotak Ringkasan Identik Halaman /Laporan/Detail */
        .summary-cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px -8px;
        }
        .summary-card {
            width: 33.33%;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            border-radius: 6px;
            padding: 8px 10px;
            vertical-align: top;
        }
        .summary-card-highlight {
            width: 33.33%;
            border: 1px solid #b9e7e1;
            background-color: #e7f7f5;
            border-radius: 6px;
            padding: 8px 10px;
            vertical-align: top;
        }
        .card-label {
            font-size: 7.5px;
            color: #64748b;
            margin: 0 0 3px 0;
        }
        .card-label-highlight {
            font-size: 7.5px;
            color: #007f75;
            margin: 0 0 3px 0;
        }
        .card-value {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .card-value-highlight {
            font-size: 12.5px;
            font-weight: bold;
            color: #007f75;
            margin: 0;
        }

        /* Sub-header Tabel Rincian */
        .section-head {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        .section-head-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .section-head-sub {
            font-size: 7.5px;
            color: #64748b;
        }

        /* Tabel 4 Grup Header (19 Kolom Persis /Laporan/Detail) */
        table.data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th,
        table.data-table td {
            border: 0.6px solid #e2e8f0;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .th-group {
            font-size: 6px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 4px 3px;
            text-align: left;
            letter-spacing: 0.3px;
        }
        .grp-identitas {
            background-color: #f8fafc;
            color: #475569;
        }
        .grp-excel {
            background-color: #f8fafc;
            color: #475569;
        }
        .grp-manual {
            background-color: #fdf2f8;
            color: #be185d;
        }
        .grp-hasil {
            background-color: #ecfdf5;
            color: #047857;
        }

        .th-col {
            font-size: 6.1px;
            font-weight: bold;
            padding: 4px 2.5px;
            text-align: left;
            background-color: #ffffff;
            color: #0f172a;
        }
        .th-col-manual {
            font-size: 5.9px;
            font-weight: bold;
            padding: 4px 2px;
            text-align: left;
            background-color: #fffcfd;
            color: #be185d;
        }
        .th-col-hasil {
            font-size: 6.2px;
            font-weight: bold;
            padding: 4px 3px;
            text-align: right;
            background-color: #ecfdf5;
            color: #047857;
        }
        .th-subnote {
            display: block;
            font-size: 5px;
            font-weight: normal;
            color: #64748b;
            margin-top: 1px;
        }

        table.data-table tbody td {
            padding: 3.5px 2.5px;
            font-size: 6px;
            color: #1e293b;
        }
        table.data-table tbody tr:nth-child(even) td {
            background-color: #fcfdfe;
        }
        .td-nama {
            font-weight: bold;
            font-size: 6.3px;
            color: #0f172a;
        }
        .td-nik {
            font-size: 5.8px;
            color: #475569;
        }
        .td-profesi {
            font-size: 5.9px;
            color: #475569;
        }
        .td-num {
            text-align: right;
            white-space: nowrap;
            font-size: 5.9px;
        }
        .td-manual {
            text-align: right;
            white-space: nowrap;
            font-size: 5.9px;
            background-color: #fffcfd;
        }
        .td-hasil {
            text-align: right;
            white-space: nowrap;
            font-weight: bold;
            font-size: 6.3px;
            background-color: #ecfdf5 !important;
            color: #047857;
        }
        .pasien-sub {
            display: block;
            font-size: 5px;
            font-weight: normal;
            color: #64748b;
            margin-top: 1px;
        }

        /* Footer Row: Total • N tenaga medis */
        table.data-table tr.footer-total td {
            background-color: #f8fafc !important;
            border-top: 1.2px solid #cbd5e1;
            border-bottom: 1.2px solid #cbd5e1;
            font-weight: bold;
            font-size: 6px;
            color: #0f172a;
            padding: 4.5px 2.5px;
        }
        table.data-table tr.footer-total td.footer-hasil {
            background-color: #ecfdf5 !important;
            border-top: 1.2px solid #047857;
            border-bottom: 1.2px solid #047857;
            color: #047857;
            font-size: 6.5px;
            text-align: right;
            white-space: nowrap;
        }

        /* Tanda Tangan */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }
        .sig-left {
            width: 72%;
            vertical-align: bottom;
            font-size: 6.8px;
            color: #64748b;
        }
        .sig-right {
            width: 28%;
            text-align: center;
            font-size: 8px;
            color: #0f172a;
        }
        .sig-space {
            height: 42px;
        }
        .sig-name {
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
        $gtp = $grand_totals_pasien ?? [];
        $jmlMedis = (int) ($jumlah_tenaga_medis ?? count($pegawai ?? []));
        $labelProfesi = ($filter_profesi ?? 'Semua Profesi');
    @endphp

    <!-- HEADER KOP SIREMUN - RSD KALISAT JEMBER -->
    <table class="header-bar">
        <tr>
            @if (!empty($logo_base64))
                <td class="brand-logo-cell">
                    <img src="{{ $logo_base64 }}" alt="Logo RSD Kalisat" class="brand-logo">
                </td>
            @endif
            <td>
                <p class="brand-title">SIREMUN - RSD Kalisat Jember</p>
                <p class="brand-sub">Sistem Informasi Remunerasi Tenaga Medis &bull; Pemerintah Kabupaten Jember</p>
            </td>
            <td class="header-right">
                <p class="page-title">Detail Laporan Remunerasi</p>
                <p class="page-subtitle">{{ $periode ?? '-' }} &middot; Filter: {{ $labelProfesi }}</p>
            </td>
        </tr>
    </table>

    <!-- 3 KOTAK RINGKASAN (PERIODE REMUNERASI, TENAGA MEDIS, TOTAL REMUNERASI) -->
    <table class="summary-cards">
        <tr>
            <td class="summary-card">
                <p class="card-label">Periode Remunerasi</p>
                <p class="card-value">{{ $periode ?? '-' }}</p>
            </td>
            <td class="summary-card">
                <p class="card-label">Tenaga Medis</p>
                <p class="card-value">{{ $jmlMedis }} Orang</p>
            </td>
            <td class="summary-card-highlight">
                <p class="card-label-highlight">Total Remunerasi</p>
                <p class="card-value-highlight">{{ $fmtRp($grand_total_remunerasi ?? ($gt['total_diterima'] ?? 0)) }}</p>
            </td>
        </tr>
    </table>

    <!-- SUB-HEADER TABEL -->
    <table class="section-head">
        <tr>
            <td>
                <div class="section-head-title">Rincian remunerasi per kategori</div>
                <div class="section-head-sub">Seluruh komponen remunerasi per pegawai &bull; {{ $periode ?? '-' }} &bull; {{ $labelProfesi }}</div>
            </td>
            <td style="text-align: right;" class="section-head-sub">
                Tanggal Cetak: {{ $tanggal_cetak ?? '-' }}
            </td>
        </tr>
    </table>

    <!-- TABEL 4 GRUP HEADER (19 KOLOM PERSIS /Laporan/Detail) -->
    <table class="data-table">
        <colgroup>
            <!-- 1. IDENTITAS DOKTER (3 kolom = 22.0%) -->
            <col style="width: 9.2%;">  <!-- Nama Dokter -->
            <col style="width: 6.2%;">  <!-- NIK -->
            <col style="width: 6.6%;">  <!-- Profesi -->
            <!-- 2. DATA EXCEL (5 kolom = 24.5%) -->
            <col style="width: 4.9%;">  <!-- RJ Umum -->
            <col style="width: 4.9%;">  <!-- RI Umum -->
            <col style="width: 4.9%;">  <!-- RI BPJS -->
            <col style="width: 4.9%;">  <!-- RJ BPJS -->
            <col style="width: 4.9%;">  <!-- Raber -->
            <!-- 3. TAMBAHAN MANUAL (10 kolom = 47.0%) -->
            <col style="width: 4.7%;">  <!-- IGD -->
            <col style="width: 4.7%;">  <!-- Anestesi -->
            <col style="width: 4.5%;">  <!-- ERACS -->
            <col style="width: 4.7%;">  <!-- Radiologi X-Ray -->
            <col style="width: 4.7%;">  <!-- Radiologi USG -->
            <col style="width: 4.7%;">  <!-- Patologi Klinik -->
            <col style="width: 4.7%;">  <!-- Ekokardiografi -->
            <col style="width: 4.7%;">  <!-- Operasi Mata -->
            <col style="width: 4.8%;">  <!-- Operasi -->
            <col style="width: 4.8%;">  <!-- Pengurangan Jasa Pelayanan -->
            <!-- 4. PREVIEW HASIL (1 kolom = 6.5%) -->
            <col style="width: 6.5%;">  <!-- Total Remunerasi -->
        </colgroup>
        <thead>
            <tr>
                <th colspan="3" class="th-group grp-identitas">IDENTITAS DOKTER</th>
                <th colspan="5" class="th-group grp-excel">DATA EXCEL</th>
                <th colspan="9" class="th-group grp-manual">TAMBAHAN MANUAL</th>
                <th colspan="1" class="th-group grp-identitas" style="text-align: right;">PENGURANGAN</th>
                <th colspan="1" class="th-group grp-hasil" style="text-align: right;">REKAP REMUNERASI</th>
            </tr>
            <tr>
                <th class="th-col">Nama Dokter</th>
                <th class="th-col">NIK</th>
                <th class="th-col">Profesi</th>

                <th class="th-col" style="text-align: right;">RJ Umum<span class="th-subnote">Nilai dari Excel</span></th>
                <th class="th-col" style="text-align: right;">RI Umum<span class="th-subnote">Nilai dari Excel</span></th>
                <th class="th-col" style="text-align: right;">RI BPJS<span class="th-subnote">Nilai dari Excel</span></th>
                <th class="th-col" style="text-align: right;">RJ BPJS<span class="th-subnote">Nilai dari Excel</span></th>
                <th class="th-col" style="text-align: right;">Raber<span class="th-subnote">Nilai dari Excel</span></th>

                <th class="th-col-manual" style="text-align: right;">IGD</th>
                <th class="th-col-manual" style="text-align: right;">Anestesi</th>
                <th class="th-col-manual" style="text-align: right;">ERACS</th>
                <th class="th-col-manual" style="text-align: right;">Radiologi X-Ray</th>
                <th class="th-col-manual" style="text-align: right;">Radiologi USG</th>
                <th class="th-col-manual" style="text-align: right;">Patologi Klinik</th>
                <th class="th-col-manual" style="text-align: right;">Ekokardiografi</th>
                <th class="th-col-manual" style="text-align: right;">Operasi Mata</th>
                <th class="th-col-manual" style="text-align: right;">Operasi</th>
                <th class="th-col-manual" style="text-align: right;">Pengurangan Jasa Pelayanan</th>

                <th class="th-col-hasil">Total Remunerasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pegawai ?? [] as $row)
                <tr>
                    <td class="td-nama">{{ $row['nama_pegawai'] ?? $row['nama_dokter'] ?? $row['nama_tenaga_medis'] ?? '-' }}</td>
                    <td class="td-nik">{{ $row['nik'] ?? '-' }}</td>
                    <td class="td-profesi">{{ $row['profesi'] ?? '-' }}</td>

                    <td class="td-num">
                        {{ $fmtRp($row['subtotal_rj_umum'] ?? $row['jasa_rajal'] ?? $row['rj_umum'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_rj_umum'] ?? $row['jumlah_rj_umum'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-num">
                        {{ $fmtRp($row['subtotal_ri_umum'] ?? $row['jasa_ranap'] ?? $row['ri_umum'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_ri_umum'] ?? $row['jumlah_ri_umum'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-num">
                        {{ $fmtRp($row['subtotal_ri_bpjs'] ?? $row['ri_bpjs'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_ri_bpjs'] ?? $row['jumlah_ri_bpjs'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-num">
                        {{ $fmtRp($row['subtotal_rj_bpjs'] ?? $row['rj_bpjs'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_rj_bpjs'] ?? $row['jumlah_rj_bpjs'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-num">
                        {{ $fmtRp($row['subtotal_raber'] ?? $row['raber'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_raber'] ?? $row['jumlah_raber'] ?? 0) }} pasien</span>
                    </td>

                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_igd'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_shift_igd'] ?? 0) }} shift</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_anestesi'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_anestesi'] ?? $row['jumlah_anestesi'] ?? 0) }} tindakan</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['insentif_eracs'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_eracs'] ?? 0) }} tindakan</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_radiologi_xray'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_xray'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_radiologi_usg'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_usg'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_patologi_klinik'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_tindakan_patologi'] ?? 0) }} tindakan</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_ekokardiografi'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_ekokardiografi'] ?? 0) }} pasien</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_operasi_mata'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_operasi_mata'] ?? 0) }} tindakan</span>
                    </td>
                    <td class="td-manual">
                        {{ $fmtRp($row['jasa_operasi'] ?? 0) }}
                        <span class="pasien-sub">{{ (int) ($row['jumlah_pasien_operasi'] ?? $row['jumlah_operasi'] ?? 0) }} tindakan</span>
                    </td>
                    <td class="td-manual">{{ $fmtRp($row['pengurangan_jasa_pelayanan'] ?? 0) }}</td>

                    <td class="td-hasil">{{ $fmtRp($row['total_diterima'] ?? $row['remunerasi'] ?? 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="19" style="text-align: center; padding: 14px; color: #64748b; font-size: 8px;">
                        Data Remunerasi Tidak Ditemukan!
                    </td>
                </tr>
            @endforelse
            <tr class="footer-total">
                <td colspan="3">Total &bull; {{ $jmlMedis }} tenaga medis</td>
                <td class="td-num">
                    {{ $fmtRp($gt['rj_umum'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['rj_umum'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['ri_umum'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['ri_umum'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['ri_bpjs'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['ri_bpjs'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['rj_bpjs'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['rj_bpjs'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['raber'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['raber'] ?? 0) }} pasien</span>
                </td>

                <td class="td-num">
                    {{ $fmtRp($gt['jasa_igd'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['igd'] ?? 0) }} shift</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_anestesi'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['anestesi'] ?? 0) }} tindakan</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['insentif_eracs'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['eracs'] ?? 0) }} tindakan</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_radiologi_xray'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['xray'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_radiologi_usg'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['usg'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_patologi_klinik'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['patologi'] ?? 0) }} tindakan</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_ekokardiografi'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['eko'] ?? 0) }} pasien</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_operasi_mata'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['operasi_mata'] ?? 0) }} tindakan</span>
                </td>
                <td class="td-num">
                    {{ $fmtRp($gt['jasa_operasi'] ?? 0) }}
                    <span class="pasien-sub">{{ (int) ($gtp['operasi'] ?? 0) }} tindakan</span>
                </td>
                <td class="td-num">{{ $fmtRp($gt['pengurangan_jasa_pelayanan'] ?? 0) }}</td>

                <td class="footer-hasil">{{ $fmtRp($gt['total_diterima'] ?? $grand_total_remunerasi ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <table class="signature-table">
        <tr>
            <td class="sig-left">
                Menampilkan {{ $jmlMedis }} dari {{ $jmlMedis }} tenaga medis &bull; {{ $labelProfesi }} &bull; SIREMUN RSD Kalisat Jember
            </td>
            <td class="sig-right">
                <div>Jember, {{ $tanggal_cetak ?? '-' }}</div>
                <div style="margin-top: 2px;">Ketua Remunerasi,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $ketua_remunerasi ?? 'dr. Koeshar Yudaryarto' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
