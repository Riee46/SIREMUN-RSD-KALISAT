<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Remunerasi RSD Kalisat</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h2 {
            margin: 0;
            font-size: 15px;
            color: #0f766e;
            text-transform: uppercase;
        }
        .header p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #4b5563;
        }
        .meta {
            width: 100%;
            margin-bottom: 12px;
        }
        .meta td {
            padding: 2px 4px;
            font-size: 10px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data th, table.data td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
        }
        table.data th {
            background-color: #0f766e;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
            font-size: 9px;
        }
        table.data td.num {
            text-align: right;
        }
        table.data td.center {
            text-align: center;
        }
        table.data tr.total-row td {
            background-color: #f0fdfa;
            font-weight: bold;
            border-top: 2px solid #0f766e;
        }
        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 9px;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>RUMAH SAKIT DAERAH KALISAT JEMBER</h2>
        <p>LAPORAN REKAPITULASI REMUNERASI TENAGA MEDIS (TERVERIFIKASI)</p>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 15%;"><strong>Periode</strong></td>
            <td style="width: 35%;">: {{ $periodeLabel }}</td>
            <td style="width: 15%;"><strong>Dicetak Oleh</strong></td>
            <td style="width: 35%;">: {{ $dicetakOleh }}</td>
        </tr>
        <tr>
            <td><strong>Filter Profesi</strong></td>
            <td>: {{ $profesiFilter }}</td>
            <td><strong>Tanggal Cetak</strong></td>
            <td>: {{ $tanggalCetak }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 12%;">Periode</th>
                <th style="width: 22%;">Nama Tenaga Medis</th>
                <th style="width: 14%;">NIP</th>
                <th style="width: 15%;">Profesi</th>
                <th style="width: 11%;">Total Bruto</th>
                <th style="width: 10%;">Pajak</th>
                <th style="width: 12%;">Total Diterima</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->periode->nama_periode ?? '-' }}</td>
                    <td>{{ $item->pegawai->nama_pegawai ?? '-' }}</td>
                    <td class="center">{{ $item->pegawai->nip ?? '-' }}</td>
                    <td>{{ $item->pegawai->profesi ?? '-' }}</td>
                    <td class="num">Rp {{ number_format((float) $item->total_bruto, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $item->total_pajak, 0, ',', '.') }}</td>
                    <td class="num"><strong>Rp {{ number_format((float) $item->total_diterima, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">Tidak ada data remunerasi terverifikasi untuk filter yang dipilih.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" class="center">TOTAL KESELURUHAN</td>
                <td class="num">Rp {{ number_format($totalBruto, 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($totalPajak, 0, ',', '.') }}</td>
                <td class="num">Rp {{ number_format($totalDiterima, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Dokumen resmi dihasilkan oleh Sistem Informasi Remunerasi (SIREMUN) RSD Kalisat.
    </div>
</body>
</html>
