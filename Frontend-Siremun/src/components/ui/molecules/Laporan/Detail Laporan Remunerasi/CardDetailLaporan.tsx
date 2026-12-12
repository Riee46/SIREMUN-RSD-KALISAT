import React from 'react'
import Label from '../../../atoms/Label'
import { Icon } from '@iconify/react'

interface CardDetailLaporanProps {
  data: any;
  isLoading: boolean;
}

const ambilPertama = (...vals: any[]) => {
  for (const v of vals) {
    if (v !== undefined && v !== null && v !== '') return v
  }
  return undefined
}

const formatRp = (val: any) => {
  if (val === undefined || val === null || val === '') return '—'
  const num = Number(val)
  if (!Number.isFinite(num)) return '—'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(num)
}

const formatPasienTindakan = (val: any) => {
  if (val === undefined || val === null || val === '') return '—'
  const num = Number(val)
  if (!Number.isFinite(num)) return '—'
  return new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
  }).format(num)
}

const renderCellPair = (jumlah: any, subtotal: any) => {
  return (
    <div className='leading-relaxed text-[11px]'>
      <div className='text-[#64748B]'>
        Pasien/tindakan:{' '}
        <span className='font-semibold text-[#0F172A]'>
          {formatPasienTindakan(jumlah)}
        </span>
      </div>
      <div className='text-[#64748B] mt-0.5'>
        Subtotal:{' '}
        <span className='font-semibold text-[#0F172A]'>
          {formatRp(subtotal)}
        </span>
      </div>
    </div>
  )
}

const CardDetailLaporan = ({ data, isLoading }: CardDetailLaporanProps) => {
  const payload = data?.data ?? data
  const dataDokter: any[] = Array.isArray(payload?.rincian) ? payload.rincian : []
  const namaPeriode =
    dataDokter?.[0]?.nama_periode ||
    payload?.ringkasan?.nama_periode ||
    'Periode Remunerasi'

  if (isLoading) {
    return (
      <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 p-8 sm:p-10 flex flex-col items-center justify-center gap-3'>
        <Icon icon={'svg-spinners:ring-resolver'} className='text-[#0F766E] w-8 h-8' />
        <Label namaLabel='Memuat rincian tabel...' classname='text-[#64748B]' />
      </div>
    )
  }

  if (dataDokter.length === 0) {
    return (
      <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 p-8 sm:p-10 text-center'>
        <Label namaLabel='Data rincian tidak ditemukan untuk periode ini.' classname='text-[#64748B]' />
      </div>
    )
  }

  const excelColumns = [
    {
      label: 'RJ Umum',
      subtitle: 'Nilai dari Excel',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_rj_umum, d?.rj_umum),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_rajal, d?.subtotal_rj_umum),
    },
    {
      label: 'RI Umum',
      subtitle: 'Nilai dari Excel',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_ri_umum, d?.ri_umum),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_ranap, d?.subtotal_ri_umum),
    },
    {
      label: 'RI BPJS',
      subtitle: 'Nilai dari Excel',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_ri_bpjs, d?.ri_bpjs),
      getSubtotal: (d: any) => ambilPertama(d?.subtotal_ri_bpjs),
    },
    {
      label: 'RJ BPJS',
      subtitle: 'Nilai dari Excel',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_rj_bpjs, d?.rj_bpjs),
      getSubtotal: (d: any) => ambilPertama(d?.subtotal_rj_bpjs),
    },
    {
      label: 'Raber',
      subtitle: 'Nilai dari Excel',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_raber, d?.raber, d?.raber_icu),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_jaga_visite, d?.subtotal_raber),
    },
  ]

  const manualColumns = [
    {
      label: 'IGD',
      subtitle: 'Rp350.000 / Rp250.000 per shift',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_shift_igd, d?.shift_igd, d?.jumlah_igd),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_igd, d?.igd),
    },
    {
      label: 'Anestesi',
      subtitle: '40% × nilai operator',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_anestesi, d?.input_anestesi),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_anestesi, d?.anestesi),
    },
    {
      label: 'ERACS',
      subtitle: 'Tambahan Rp100.000',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_eracs),
      getSubtotal: (d: any) => ambilPertama(d?.insentif_eracs, d?.eracs),
    },
    {
      label: 'Radiologi X-Ray',
      subtitle: 'Rp8.000 / pasien',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_pasien_xray, d?.jumlah_radiologi_xray),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_radiologi_xray, d?.radiologi_xray),
    },
    {
      label: 'Radiologi USG',
      subtitle: 'Rp50.000 / pasien',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_pasien_usg, d?.jumlah_radiologi_usg),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_radiologi_usg, d?.radiologi_usg),
    },
    {
      label: 'Patologi Klinik',
      subtitle: 'Rp2.000 / tindakan',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_tindakan_patologi, d?.jumlah_patologi_klinik),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_patologi_klinik, d?.patologi_klinik),
    },
    {
      label: 'Ekokardiografi',
      subtitle: 'Rp75.000 / pasien',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_pasien_ekokardiografi, d?.jumlah_ekokardiografi),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_ekokardiografi, d?.ekokardiografi),
    },
    {
      label: 'Operasi Mata (Anestesi Mandiri)',
      subtitle: 'Tambahan Rp260.000',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_operasi_mata),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_operasi_mata, d?.operasi_mata),
    },
    {
      label: 'Operasi',
      subtitle: 'Pasien/tindakan & subtotal',
      getJumlah: (d: any) => ambilPertama(d?.jumlah_operasi),
      getSubtotal: (d: any) => ambilPertama(d?.jasa_operasi, d?.operasi, d?.operasi_ok),
    },
  ]

  const totalPengurangan = dataDokter.reduce((acc, d) => {
    const val = ambilPertama(d?.pengurangan_jasa_pelayanan, d?.pengurangan?.pengurangan_jasa_pelayanan)
    return acc + (Number(val) || 0)
  }, 0)

  const totalDiterimaRingkasan =
    payload?.ringkasan?.total_diterima_format ||
    formatRp(payload?.ringkasan?.total_diterima)

  return (
    <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 overflow-hidden'>
      <div className='px-4 md:px-6 py-4 md:py-5 border-b border-[#E2E8F0]'>
        <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-1.5 sm:gap-4'>
          <div>
            <Label
              namaLabel='Rincian remunerasi per kategori'
              classname='font-bold text-[15px] md:text-[16px] text-[#0F172A]'
            />
            <Label
              namaLabel={`Seluruh komponen per pegawai • ${namaPeriode} • Hanya baca • — = data belum tersedia`}
              classname='text-[12px] text-[#64748B] mt-1'
            />
          </div>
          <div className='text-[12px] text-[#64748B] shrink-0'>
            {namaPeriode}
          </div>
        </div>
      </div>

      <div className='w-full overflow-x-auto'>
        <table className='w-max min-w-full table-fixed border-collapse text-left'>
          <colgroup>
            <col className='w-[210px]' />
            <col className='w-[125px]' />
            <col className='w-[165px]' />
            {excelColumns.map((c) => (
              <col key={c.label} className='w-[165px]' />
            ))}
            {manualColumns.map((c) => (
              <col key={c.label} className='w-[185px]' />
            ))}
            <col className='w-[185px]' />
            <col className='w-[185px]' />
          </colgroup>

          <thead>
            <tr className='border-b border-[#E2E8F0] text-[10px] font-bold tracking-wider uppercase'>
              <th
                colSpan={3}
                className='bg-[#F8FAFC] px-3.5 py-2.5 border-r border-[#E2E8F0] text-[#475569]'
              >
                IDENTITAS DOKTER · READ ONLY
              </th>
              <th
                colSpan={excelColumns.length}
                className='bg-[#F8FAFC] px-3.5 py-2.5 border-r border-[#E2E8F0] text-[#475569]'
              >
                DATA EXCEL · READ ONLY
              </th>
              <th
                colSpan={manualColumns.length}
                className='bg-[#F8FAFC] px-3.5 py-2.5 border-r border-[#E2E8F0] text-[#475569]'
              >
                TAMBAHAN MANUAL · RIWAYAT TERCATAT
              </th>
              <th className='bg-[#F8FAFC] px-3.5 py-2.5 border-r border-[#E2E8F0] text-[#475569]'>
                PENGURANGAN
              </th>
              <th className='bg-[#ECFDF5] px-3.5 py-2.5 text-[#047857] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                REKAP REMUNERASI
              </th>
            </tr>

            <tr className='border-b border-[#E2E8F0] align-top bg-white'>
              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[12px] text-[#0F172A]'>
                  Nama Dokter
                </div>
              </th>
              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[12px] text-[#0F172A]'>
                  NIK
                </div>
              </th>
              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[12px] text-[#0F172A]'>
                  Profesi
                </div>
              </th>

              {excelColumns.map((col) => (
                <th
                  key={col.label}
                  className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white font-normal'
                >
                  <div className='font-jakarta font-bold text-[12px] text-[#0F172A] leading-tight'>
                    {col.label}
                  </div>
                  <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                    {col.subtitle}
                  </div>
                </th>
              ))}

              {manualColumns.map((col) => (
                <th
                  key={col.label}
                  className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white font-normal'
                >
                  <div className='font-jakarta font-bold text-[12px] text-[#0F172A] leading-tight'>
                    {col.label}
                  </div>
                  <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                    {col.subtitle}
                  </div>
                </th>
              ))}

              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-white font-normal'>
                <div className='font-jakarta font-bold text-[12px] text-[#0F172A] leading-tight'>
                  Pengurangan Jasa Pelayanan
                </div>
                <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                  Jasa yang digantikan dokter lain
                </div>
              </th>

              <th className='px-3.5 py-3 bg-[#ECFDF5] font-normal sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <div className='font-jakarta font-bold text-[12px] text-[#047857] leading-tight'>
                  Total Remunerasi
                </div>
                <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                  Diterima periode ini
                </div>
              </th>
            </tr>
          </thead>

          <tbody>
            {dataDokter.map((dokter: any, index: number) => {
              const penguranganVal = ambilPertama(
                dokter?.pengurangan_jasa_pelayanan,
                dokter?.pengurangan?.pengurangan_jasa_pelayanan
              )

              return (
                <tr
                  key={dokter.id_perhitungan ?? dokter.id_pegawai ?? index}
                  className='border-b border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] align-middle text-[12px]'
                >
                  <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white font-bold text-[#0F172A] break-words'>
                    {dokter.nama_pegawai || dokter.nama_dokter || '—'}
                  </td>
                  <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white text-[#64748B] break-words'>
                    {dokter.nik || '—'}
                  </td>
                  <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white text-[#1E293B] break-words'>
                    {dokter.profesi || '—'}
                  </td>

                  {excelColumns.map((col) => (
                    <td
                      key={col.label}
                      className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white'
                    >
                      {renderCellPair(col.getJumlah(dokter), col.getSubtotal(dokter))}
                    </td>
                  ))}

                  {manualColumns.map((col) => (
                    <td
                      key={col.label}
                      className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white'
                    >
                      {renderCellPair(col.getJumlah(dokter), col.getSubtotal(dokter))}
                    </td>
                  ))}

                  <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white font-semibold text-[#0F172A]'>
                    {penguranganVal !== undefined && penguranganVal !== null && penguranganVal !== ''
                      ? formatRp(penguranganVal)
                      : '—'}
                  </td>

                  <td className='px-3.5 py-3.5 bg-[#ECFDF5] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)] font-bold text-[#047857] break-words'>
                    {dokter.total_diterima_format || formatRp(dokter.total_diterima)}
                  </td>
                </tr>
              )
            })}
          </tbody>

          <tfoot>
            <tr className='bg-[#F8FAFC] border-t border-[#E2E8F0] text-[12px] font-bold text-[#0F172A]'>
              <td colSpan={3} className='px-3.5 py-3.5 border-r border-[#E2E8F0]'>
                Total · {dataDokter.length} tenaga medis
              </td>

              {excelColumns.map((col) => (
                <td key={col.label} className='px-3.5 py-3.5 border-r border-[#E2E8F0]'>
                  —
                </td>
              ))}

              {manualColumns.map((col) => (
                <td key={col.label} className='px-3.5 py-3.5 border-r border-[#E2E8F0]'>
                  —
                </td>
              ))}

              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0]'>
                {formatRp(totalPengurangan)}
              </td>

              <td className='px-3.5 py-3.5 bg-[#ECFDF5] text-[#047857] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                {totalDiterimaRingkasan}
              </td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div className='px-4 md:px-6 py-4 border-t border-[#E2E8F0]'>
        <div className='flex items-center gap-2 text-[#64748B] text-[12px]'>
          <Icon icon={'akar-icons:arrow-left'} className='text-[10px] shrink-0' />
          <span>Geser tabel ke kanan untuk melihat tambahan, pengurangan, dan total remunerasi.</span>
          <Icon icon={'akar-icons:arrow-right'} className='text-[10px] shrink-0' />
        </div>
        <div className='mt-2.5 text-[11px] text-[#94A3B8]'>
          {dataDokter.length} dari {dataDokter.length} tenaga medis · Semua profesi · — = rincian belum tersedia, bukan Rp0.
        </div>
      </div>
    </div>
  )
}

export default CardDetailLaporan