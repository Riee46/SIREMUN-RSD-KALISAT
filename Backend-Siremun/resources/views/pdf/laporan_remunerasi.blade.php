<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Remunerasi - {{ $periode ?? 'RSD Kalisat' }}</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }
        /* Kop Surat Resmi */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .kop-logo-cell {
            width: 72px;
            vertical-align: middle;
            text-align: center;
        }
        .kop-logo {
            width: 58px;
            height: auto;
        }
        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
            padding: 0 6px;
        }
        .kop-spacer-cell {
            width: 52px;
        }
        .kop-gov {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0f172a;
            margin: 0;
        }
        .kop-hospital {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0f766e;
            margin: 2px 0;
        }
        .kop-address {
            font-size: 8.5px;
            color: #475569;
            margin: 0;
        }
        .kop-divider-thick {
            border-top: 2.5px solid #0f172a;
            margin-top: 6px;
        }
        .kop-divider-thin {
            border-top: 1px solid #0f172a;
            margin-top: 1.5px;
            margin-bottom: 14px;
        }

        /* Judul Laporan */
        .doc-title {
            text-align: center;
            margin-bottom: 14px;
        }
        .doc-title h3 {
            margin: 0;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }
        .doc-title p {
            margin: 2px 0 0;
            font-size: 9px;
            color: #475569;
        }

        /* Kotak Metadata Laporan */
        .meta-box {
            width: 100%;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .meta-box td {
            padding: 4px 8px;
            font-size: 9px;
            vertical-align: top;
        }
        .meta-label {
            color: #475569;
            width: 22%;
        }
        .meta-colon {
            width: 2%;
            text-align: center;
            color: #475569;
        }
        .meta-val {
            font-weight: bold;
            color: #0f172a;
            width: 26%;
        }
        .meta-val-highlight {
            font-weight: bold;
            color: #0f766e;
            width: 26%;
        }

        /* Tabel Data 6 Kolom */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.data-table thead th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1.5px solid #94a3b8;
            border-left: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            padding: 7px 6px;
        }
        table.data-table tbody td {
            border: 1px solid #e2e8f0;
            padding: 6px 6px;
            font-size: 9px;
            color: #1e293b;
            vertical-align: middle;
        }
        table.data-table tbody tr:nth-child(even) td {
            background-color: #fcfdfe;
        }
        .col-no {
            width: 6%;
            text-align: center;
        }
        .col-nama {
            width: 29%;
            text-align: left;
        }
        .col-profesi {
            width: 22%;
            text-align: left;
        }
        .col-money {
            width: 14.33%;
            text-align: right;
            white-space: nowrap;
        }
        .col-remun {
            width: 14.33%;
            text-align: right;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }

        /* Baris TOTAL di Bagian Bawah */
        table.data-table tr.total-row td {
            background-color: #e6f7f4 !important;
            border-top: 1.5px solid #0f766e;
            border-bottom: 1.5px solid #0f766e;
            font-weight: bold;
            font-size: 9.5px;
            color: #0f766e;
            padding: 7px 6px;
        }

        /* Blok Tanda Tangan Kanan Bawah */
        .signature-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
        }
        .signature-left {
            width: 58%;
        }
        .signature-right {
            width: 42%;
            text-align: center;
            vertical-align: top;
            font-size: 9.5px;
            color: #0f172a;
        }
        .signature-space {
            height: 58px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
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
                    Jl. MH. Thamrin No. 31, Kalisat, Kabupaten Jember, Jawa Timur 68193<br>
                    Telp. (0331) 591038 &bull; Sistem Informasi Remunerasi (SIREMUN)
                </p>
            </td>
            <td class="kop-spacer-cell"></td>
        </tr>
    </table>
    <div class="kop-divider-thick"></div>
    <div class="kop-divider-thin"></div>

    <!-- JUDUL LAPORAN -->
    <div class="doc-title">
        <h3>LAPORAN REMUNERASI TENAGA MEDIS</h3>
        <p>{{ ($filter_profesi ?? 'Semua Profesi') === 'Semua Profesi' ? 'Rekapitulasi Seluruh Tenaga Medis Terverifikasi' : 'Filter Profesi: ' . $filter_profesi }}</p>
    </div>

    <!-- METADATA LAPORAN -->
    <table class="meta-box">
        <tr>
            <td class="meta-label">Periode Remunerasi</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $periode ?? '-' }}</td>
            <td class="meta-label">Total Jasa Pelayanan</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">Rp {{ number_format((float) ($grand_total_jasa ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jumlah Tenaga Medis</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $jumlah_tenaga_medis ?? 0 }} Orang</td>
            <td class="meta-label">Total Potongan</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">Rp {{ number_format((float) ($grand_total_potongan ?? 0), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="meta-label">Filter Profesi</td>
            <td class="meta-colon">:</td>
            <td class="meta-val">{{ $filter_profesi ?? 'Semua Profesi' }}</td>
            <td class="meta-label">Total Remunerasi</td>
            <td class="meta-colon">:</td>
            <td class="meta-val-highlight">Rp {{ number_format((float) ($grand_total_remunerasi ?? 0), 0, ',', '.') }}</td>
        </tr>
    </table>

    <!-- TABEL 6 KOLOM UTAMA -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="col-no">NO</th>
                <th class="col-nama" style="text-align: left;">NAMA TENAGA MEDIS</th>
                <th class="col-profesi" style="text-align: left;">PROFESI</th>
                <th class="col-money" style="text-align: right;">JASA PELAYANAN</th>
                <th class="col-money" style="text-align: right;">POTONGAN</th>
                <th class="col-money" style="text-align: right;">REMUNERASI</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pegawai ?? [] as $index => $row)
                <tr>
                    <td class="col-no">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="col-nama">{{ $row['nama_tenaga_medis'] ?? $row['nama_pegawai'] ?? '-' }}</td>
                    <td class="col-profesi">{{ $row['profesi'] ?? '-' }}</td>
                    <td class="col-money">Rp {{ number_format((float) ($row['jasa_pelayanan'] ?? 0), 0, ',', '.') }}</td>
                    <td class="col-money">Rp {{ number_format((float) ($row['potongan'] ?? 0), 0, ',', '.') }}</td>
                    <td class="col-remun">Rp {{ number_format((float) ($row['remunerasi'] ?? 0), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 14px; color: #64748b;">
                        Data Remunerasi Tidak Ditemukan!
                    </td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" style="text-align: left; padding-left: 12px;">TOTAL</td>
                <td class="col-money">Rp {{ number_format((float) ($grand_total_jasa ?? 0), 0, ',', '.') }}</td>
                <td class="col-money">Rp {{ number_format((float) ($grand_total_potongan ?? 0), 0, ',', '.') }}</td>
                <td class="col-money">Rp {{ number_format((float) ($grand_total_remunerasi ?? 0), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- TANDA TANGAN KANAN BAWAH -->
    <table class="signature-wrapper">
        <tr>
            <td class="signature-left"></td>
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
