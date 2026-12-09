<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji Remunerasi - {{ $pegawai->nama_pegawai ?? '-' }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            margin: 22px;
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
        }
        .header p {
            margin: 3px 0 0;
            font-size: 11px;
            color: #4b5563;
        }
        .info-table {
            width: 100%;
            margin-bottom: 14px;
        }
        .info-table td {
            padding: 3px 4px;
        }
        table.rincian {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.rincian th, table.rincian td {
            border: 1px solid #d1d5db;
            padding: 5px 8px;
        }
        table.rincian th {
            background-color: #0f766e;
            color: #ffffff;
            text-align: left;
        }
        table.rincian td.num {
            text-align: right;
        }
        .summary-box {
            border: 1px solid #0f766e;
            background-color: #f0fdfa;
            padding: 10px 12px;
        }
        .summary-table {
            width: 100%;
        }
        .summary-table td {
            padding: 3px 0;
        }
        .summary-table td.num {
            text-align: right;
        }
        .netto {
            font-size: 13px;
            font-weight: bold;
            color: #0f766e;
            border-top: 1px solid #99f6e4;
            padding-top: 6px;
        }
        .footer {
            margin-top: 20px;
            font-size: 9px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $excelCol = isset($excelDetails) ? collect($excelDetails) : collect();
        $jasaRajal = (float) ($remun->jasa_rajal ?? 0);
        $jasaRanap = (float) ($remun->jasa_ranap ?? 0);
        $jasaOperasiOk = (float) max(0, ($remun->jasa_operasi ?? 0) - ($remun->jasa_operasi_mata ?? 0));
        $jasaOperasiMata = (float) ($remun->jasa_operasi_mata ?? 0);
        $jasaIgd = (float) ($remun->jasa_igd ?? $remun->jasa_jaga_visite ?? 0);
        $jasaAnestesi = (float) ($remun->jasa_anestesi ?? 0);
        $insentifEracs = (float) ($remun->insentif_eracs ?? 0);
        $jasaXray = (float) ($remun->jasa_radiologi_xray ?? 0);
        $jasaUsg = (float) ($remun->jasa_radiologi_usg ?? 0);
        $jasaPatologi = (float) ($remun->jasa_patologi_klinik ?? 0);
        $jasaEko = (float) ($remun->jasa_ekokardiografi ?? 0);
        $sumPenunjangRinci = $jasaXray + $jasaUsg + $jasaPatologi + $jasaEko;
        $jasaPenunjangLain = (float) max(0, ($remun->jasa_penunjang ?? 0) - $sumPenunjangRinci);
        $jasaKepantasan = (float) ($remun->penyesuaian_kepantasan ?? 0);
    @endphp

    <div class="header">
        <h2>RUMAH SAKIT DAERAH KALISAT JEMBER</h2>
        <p>SLIP PENERIMAAN REMUNERASI TENAGA MEDIS</p>
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 22%;"><strong>Nama</strong></td>
            <td style="width: 38%;">: {{ $pegawai->nama_pegawai ?? '-' }}</td>
            <td style="width: 18%;"><strong>Periode</strong></td>
            <td style="width: 22%;">: {{ $namaPeriode ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>NIP / NIK</strong></td>
            <td>: {{ $pegawai->nip ?? '-' }} / {{ $pegawai->nik ?? '-' }}</td>
            <td><strong>Status</strong></td>
            <td>: Terverifikasi</td>
        </tr>
        <tr>
            <td><strong>Profesi</strong></td>
            <td>: {{ $pegawai->profesi ?? '-' }}</td>
            <td><strong>Unit Kerja</strong></td>
            <td>: {{ $pegawai->unit_kerja ?? '-' }}</td>
        </tr>
    </table>

    <table class="rincian">
        <thead>
            <tr>
                <th>Komponen Jasa Pelayanan</th>
                <th style="text-align: right; width: 32%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Jasa Rawat Jalan (Umum &amp; BPJS)</td>
                <td class="num">Rp {{ number_format($jasaRajal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Rawat Inap &amp; Raber (Umum, BPJS &amp; ICU)</td>
                <td class="num">Rp {{ number_format($jasaRanap, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Operasi (OK)</td>
                <td class="num">Rp {{ number_format($jasaOperasiOk, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Jaga IGD</td>
                <td class="num">Rp {{ number_format($jasaIgd, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Anestesi</td>
                <td class="num">Rp {{ number_format($jasaAnestesi, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Insentif ERACS</td>
                <td class="num">Rp {{ number_format($insentifEracs, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Radiologi (X-Ray &amp; USG)</td>
                <td class="num">Rp {{ number_format($jasaXray + $jasaUsg, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Jasa Patologi Klinik &amp; Ekokardiografi</td>
                <td class="num">Rp {{ number_format($jasaPatologi + $jasaEko + $jasaPenunjangLain, 0, ',', '.') }}</td>
            </tr>
            @if ($jasaOperasiMata > 0)
            <tr>
                <td>Jasa Operasi Mata</td>
                <td class="num">Rp {{ number_format($jasaOperasiMata, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td>Penyesuaian Jasa Kepantasan</td>
                <td class="num">Rp {{ number_format($jasaKepantasan, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>Total Bruto</strong></td>
                <td class="num">Rp {{ number_format((float) ($remun->total_bruto ?? 0), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Potongan Pajak (PPh 21)</strong></td>
                <td class="num">- Rp {{ number_format((float) ($remun->total_pajak ?? 0), 0, ',', '.') }}</td>
            </tr>
            <tr class="netto">
                <td class="netto">Total Remunerasi Diterima (Netto)</td>
                <td class="num netto">Rp {{ number_format((float) ($remun->total_diterima ?? 0), 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    @if (!empty($remun->catatan_penyesuaian))
        <div style="margin-top: 10px; font-size: 9.5px; color: #374151;">
            <strong>Catatan:</strong> {{ $remun->catatan_penyesuaian }}
        </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh SIREMUN RSD Kalisat pada {{ $tanggalCetak ?? '-' }}.
    </div>
</body>
</html>
