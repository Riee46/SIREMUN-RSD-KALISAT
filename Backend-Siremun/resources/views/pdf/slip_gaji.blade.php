<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji Remunerasi - {{ $pegawai->nama_pegawai ?? '-' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 15mm 15mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #16b5a8;
            margin-bottom: 12px;
        }
        .header-table td {
            padding-bottom: 8px;
            vertical-align: middle;
        }
        .logo-cell {
            width: 48px;
        }
        .logo-img {
            width: 40px;
            height: auto;
        }
        .brand-main {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .brand-sub {
            font-size: 9px;
            color: #64748b;
            margin: 1px 0 0;
        }
        .doc-heading {
            text-align: center;
            margin-bottom: 12px;
        }
        .doc-heading h2 {
            margin: 0;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .doc-heading p {
            margin: 2px 0 0;
            font-size: 9.5px;
            color: #475569;
        }
        .identity-box {
            width: 100%;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .identity-box td {
            padding: 4.5px 8px;
            font-size: 9px;
            vertical-align: top;
        }
        .id-label {
            color: #64748b;
            width: 17%;
        }
        .id-val {
            font-weight: bold;
            color: #0f172a;
            width: 33%;
        }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0 4px 0;
            letter-spacing: 0.3px;
        }
        .title-excel {
            color: #2563eb;
        }
        .title-manual {
            color: #be185d;
        }
        table.comp-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.comp-table th,
        table.comp-table td {
            border: 1px solid #e2e8f0;
            padding: 4.5px 8px;
            font-size: 9px;
        }
        table.comp-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            text-align: left;
        }
        table.comp-table th.num,
        table.comp-table td.num {
            text-align: right;
            white-space: nowrap;
        }
        .text-danger {
            color: #dc2626;
        }
        .total-box {
            width: 100%;
            border: 1.5px solid #99f6e4;
            background-color: #ecfdf5;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .total-box td {
            padding: 9px 12px;
            vertical-align: middle;
        }
        .total-label {
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #047857;
        }
        .total-val {
            font-size: 14px;
            font-weight: bold;
            text-align: right;
            color: #047857;
        }
        .footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 8.5px;
            color: #64748b;
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    @php
        $fmtRp = fn($v) => 'Rp ' . number_format((float) ($v ?? 0), 0, ',', '.');
        $rc = $rincian ?? [];
        $excelCol = isset($excelDetails) ? collect($excelDetails) : collect();

        $rjUmum = $rc['rj_umum'] ?? (float) $excelCol->where('kategori', 'rj_umum')->sum('nominal_jasa');
        $riUmum = $rc['ri_umum'] ?? (float) $excelCol->where('kategori', 'ri_umum')->sum('nominal_jasa');
        $riBpjs = $rc['ri_bpjs'] ?? (float) $excelCol->where('kategori', 'ri_bpjs')->sum('nominal_jasa');
        $rjBpjs = $rc['rj_bpjs'] ?? (float) $excelCol->where('kategori', 'rj_bpjs')->sum('nominal_jasa');
        $raber = $rc['raber'] ?? (float) $excelCol->whereIn('kategori', ['raber', 'raber_icu'])->sum('nominal_jasa');

        $jasaIgd = $rc['jasa_igd'] ?? (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
        $jasaAnestesi = $rc['jasa_anestesi'] ?? (float) ($remun->jasa_anestesi ?? 0);
        $insentifEracs = $rc['insentif_eracs'] ?? (float) ($remun->insentif_eracs ?? 0);
        $jasaXray = $rc['jasa_radiologi_xray'] ?? (float) ($remun->jasa_radiologi_xray ?? 0);
        $jasaUsg = $rc['jasa_radiologi_usg'] ?? (float) ($remun->jasa_radiologi_usg ?? 0);
        $jasaPatologi = $rc['jasa_patologi_klinik'] ?? (float) ($remun->jasa_patologi_klinik ?? 0);
        $jasaEko = $rc['jasa_ekokardiografi'] ?? (float) ($remun->jasa_ekokardiografi ?? 0);
        $jasaOperasiMata = $rc['jasa_operasi_mata'] ?? (float) ($remun->jasa_operasi_mata ?? 0);
        $jasaOperasiOk = $rc['jasa_operasi'] ?? (float) max(0, ($remun->jasa_operasi ?? 0) - $jasaOperasiMata);
        $penguranganJasa = $rc['pengurangan_jasa_pelayanan'] ?? (float) ($remun->potongan_pengganti ?? 0);
        $jasaKepantasan = $rc['penyesuaian_kepantasan'] ?? (float) ($remun->penyesuaian_kepantasan ?? 0);

        // Jumlah Pasien / Tindakan Informasional
        $pasienRjUmum = (int) ($rc['jumlah_pasien_rj_umum'] ?? ($remun->jumlah_pasien_rj_umum ?? $excelCol->where('kategori', 'rj_umum')->sum('jumlah_pasien')));
        $pasienRiUmum = (int) ($rc['jumlah_pasien_ri_umum'] ?? ($remun->jumlah_pasien_ri_umum ?? $excelCol->where('kategori', 'ri_umum')->sum('jumlah_pasien')));
        $pasienRiBpjs = (int) ($rc['jumlah_pasien_ri_bpjs'] ?? ($remun->jumlah_pasien_ri_bpjs ?? $excelCol->where('kategori', 'ri_bpjs')->sum('jumlah_pasien')));
        $pasienRjBpjs = (int) ($rc['jumlah_pasien_rj_bpjs'] ?? ($remun->jumlah_pasien_rj_bpjs ?? $excelCol->where('kategori', 'rj_bpjs')->sum('jumlah_pasien')));
        $pasienRaber = (int) ($rc['jumlah_pasien_raber'] ?? ($remun->jumlah_pasien_raber ?? $excelCol->whereIn('kategori', ['raber', 'raber_icu'])->sum('jumlah_pasien')));
        $pasienOperasi = (int) ($rc['jumlah_pasien_operasi'] ?? ($remun->jumlah_pasien_operasi ?? $excelCol->where('kategori', 'ok')->sum('jumlah_pasien')));
        $pasienAnestesi = (int) ($rc['jumlah_pasien_anestesi'] ?? ($remun->jumlah_pasien_anestesi ?? 0));

        $jmlShiftIgd = $jasaIgd > 0 ? max(1, (int) round($jasaIgd / 350000)) : 0;
        $jmlEracs = $insentifEracs > 0 ? max(1, (int) round($insentifEracs / 100000)) : 0;
        $jmlXray = $jasaXray > 0 ? max(1, (int) round($jasaXray / 8000)) : 0;
        $jmlUsg = $jasaUsg > 0 ? max(1, (int) round($jasaUsg / 50000)) : 0;
        $jmlPatologi = $jasaPatologi > 0 ? max(1, (int) round($jasaPatologi / 2000)) : 0;
        $jmlEko = $jasaEko > 0 ? max(1, (int) round($jasaEko / 75000)) : 0;
        $jmlOpMata = $jasaOperasiMata > 0 ? max(1, (int) round($jasaOperasiMata / 260000)) : 0;

        $statusRaw = strtolower((string) ($remun->status_perhitungan ?? 'terverifikasi'));
        $statusLabel = in_array($statusRaw, ['terverifikasi', 'final'], true)
            ? 'Terverifikasi'
            : ucwords(str_replace('_', ' ', $statusRaw));
    @endphp

    <!-- HEADER KOP -->
    <table class="header-table">
        <tr>
            @if (!empty($logo_base64))
                <td class="logo-cell">
                    <img src="{{ $logo_base64 }}" alt="Logo RSD Kalisat" class="logo-img">
                </td>
            @endif
            <td>
                <p class="brand-main">SIREMUN - RSD Kalisat Jember</p>
                <p class="brand-sub">Sistem Informasi Remunerasi Tenaga Medis</p>
            </td>
            <td style="text-align: right;">
                <p class="brand-main" style="font-size: 12px; color: #0f766e;">RSD KALISAT JEMBER</p>
                <p class="brand-sub">Pemerintah Kabupaten Jember</p>
            </td>
        </tr>
    </table>

    <div class="doc-heading">
        <h2>Slip Gaji Remunerasi</h2>
        <p>Periode Remunerasi: <strong>{{ $namaPeriode ?? '-' }}</strong></p>
    </div>

    <!-- IDENTITAS PEGAWAI -->
    <table class="identity-box">
        <tr>
            <td class="id-label">ID Pegawai</td>
            <td class="id-val">: {{ $pegawai->id_pegawai ?? '-' }}</td>
            <td class="id-label">Periode</td>
            <td class="id-val">: {{ $namaPeriode ?? '-' }}</td>
        </tr>
        <tr>
            <td class="id-label">Nama Dokter</td>
            <td class="id-val">: {{ $pegawai->nama_pegawai ?? '-' }}</td>
            <td class="id-label">NIK</td>
            <td class="id-val">: {{ $pegawai->nik ?? '-' }}</td>
        </tr>
        <tr>
            <td class="id-label">Profesi</td>
            <td class="id-val">: {{ $pegawai->profesi ?? '-' }}</td>
            <td class="id-label">NIP / Unit Kerja</td>
            <td class="id-val">: {{ $pegawai->nip ?? '-' }} / {{ $pegawai->unit_kerja ?? 'RSD Kalisat' }}</td>
        </tr>
    </table>

    <!-- BAGIAN 1: DATA EXCEL -->
    <div class="section-title title-excel">1. Rincian Data Excel</div>
    <table class="comp-table">
        <thead>
            <tr>
                <th style="width: 8%;">No.</th>
                <th>Komponen Data Excel</th>
                <th style="width: 24%; text-align: center;">Jumlah Pasien / Tindakan</th>
                <th class="num" style="width: 28%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>01</td><td>RJ Umum</td><td style="text-align: center;">{{ $pasienRjUmum }} pasien</td><td class="num">{{ $fmtRp($rjUmum) }}</td></tr>
            <tr><td>02</td><td>RI Umum</td><td style="text-align: center;">{{ $pasienRiUmum }} pasien</td><td class="num">{{ $fmtRp($riUmum) }}</td></tr>
            <tr><td>03</td><td>RI BPJS</td><td style="text-align: center;">{{ $pasienRiBpjs }} pasien</td><td class="num">{{ $fmtRp($riBpjs) }}</td></tr>
            <tr><td>04</td><td>RJ BPJS</td><td style="text-align: center;">{{ $pasienRjBpjs }} pasien</td><td class="num">{{ $fmtRp($rjBpjs) }}</td></tr>
            <tr><td>05</td><td>Raber</td><td style="text-align: center;">{{ $pasienRaber }} pasien</td><td class="num">{{ $fmtRp($raber) }}</td></tr>
        </tbody>
    </table>

    <!-- BAGIAN 2: TAMBAHAN MANUAL -->
    <div class="section-title title-manual">2. Rincian Tambahan Manual</div>
    <table class="comp-table">
        <thead>
            <tr>
                <th style="width: 8%;">No.</th>
                <th>Komponen Tambahan Manual</th>
                <th style="width: 24%; text-align: center;">Jumlah Pasien / Tindakan</th>
                <th class="num" style="width: 28%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>01</td><td>IGD</td><td style="text-align: center;">{{ $jmlShiftIgd }} shift</td><td class="num">{{ $fmtRp($jasaIgd) }}</td></tr>
            <tr><td>02</td><td>Anestesi</td><td style="text-align: center;">{{ $pasienAnestesi }} tindakan</td><td class="num">{{ $fmtRp($jasaAnestesi) }}</td></tr>
            <tr><td>03</td><td>ERACS</td><td style="text-align: center;">{{ $jmlEracs }} tindakan</td><td class="num">{{ $fmtRp($insentifEracs) }}</td></tr>
            <tr><td>04</td><td>Radiologi X-Ray</td><td style="text-align: center;">{{ $jmlXray }} pasien</td><td class="num">{{ $fmtRp($jasaXray) }}</td></tr>
            <tr><td>05</td><td>Radiologi USG</td><td style="text-align: center;">{{ $jmlUsg }} pasien</td><td class="num">{{ $fmtRp($jasaUsg) }}</td></tr>
            <tr><td>06</td><td>Patologi Klinik</td><td style="text-align: center;">{{ $jmlPatologi }} tindakan</td><td class="num">{{ $fmtRp($jasaPatologi) }}</td></tr>
            <tr><td>07</td><td>Ekokardiografi</td><td style="text-align: center;">{{ $jmlEko }} pasien</td><td class="num">{{ $fmtRp($jasaEko) }}</td></tr>
            <tr><td>08</td><td>Operasi Mata</td><td style="text-align: center;">{{ $jmlOpMata }} tindakan</td><td class="num">{{ $fmtRp($jasaOperasiMata) }}</td></tr>
            <tr><td>09</td><td>Operasi</td><td style="text-align: center;">{{ $pasienOperasi }} tindakan</td><td class="num">{{ $fmtRp($jasaOperasiOk) }}</td></tr>
            @if ($jasaKepantasan > 0)
                <tr><td>10</td><td>Jasa Kepantasan</td><td style="text-align: center;">-</td><td class="num">{{ $fmtRp($jasaKepantasan) }}</td></tr>
                <tr><td>11</td><td class="text-danger">Pengurangan Jasa Pelayanan</td><td style="text-align: center;">-</td><td class="num text-danger">{{ $penguranganJasa > 0 ? '- ' . $fmtRp($penguranganJasa) : $fmtRp(0) }}</td></tr>
            @else
                <tr><td>10</td><td class="text-danger">Pengurangan Jasa Pelayanan</td><td style="text-align: center;">-</td><td class="num text-danger">{{ $penguranganJasa > 0 ? '- ' . $fmtRp($penguranganJasa) : $fmtRp(0) }}</td></tr>
            @endif
        </tbody>
    </table>

    <!-- TOTAL REMUNERASI DITERIMA -->
    <table class="total-box">
        <tr>
            <td class="total-label">Total Remunerasi Diterima</td>
            <td class="total-val">{{ $fmtRp($remun->total_diterima ?? 0) }}</td>
        </tr>
    </table>

    @if (!empty($remun->catatan_penyesuaian))
        <div style="margin-top: 8px; font-size: 8.5px; color: #334155;">
            <strong>Catatan:</strong> {{ $remun->catatan_penyesuaian }}
        </div>
    @endif

    <table class="footer">
        <tr>
            <td>Status: <strong>{{ $statusLabel }}</strong> &bull; SIREMUN - RSD Kalisat Jember</td>
            <td style="text-align: right;">Dicetak pada {{ $tanggalCetak ?? '-' }}</td>
        </tr>
    </table>
</body>
</html>
