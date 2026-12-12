import React from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Label from '../../../atoms/Label'

interface RincianRemunerasiProps {
  data?: any;
  onBack?: () => void;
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

const ambilPertama = (...vals: any[]) => {
  for (const v of vals) {
    if (v !== undefined && v !== null && v !== '') return v
  }
  return undefined
}

const RincianRemunerasi = ({ data }: RincianRemunerasiProps) => {
  const navigate = useNavigate()
  const { id_periode } = useParams()

  const targetPeriodeId =
    id_periode ||
    data?.header?.id_periode ||
    data?.id_periode ||
    data?.periode?.id_periode

  const handleLihatSlipGaji = () => {
    if (!targetPeriodeId) return
    navigate(`/Pegawai/Slip-gaji/${targetPeriodeId}`)
  }

  const raw: any = data || {}
  const rincian: any = raw?.rincian_remunerasi || {}
  const dIdentitas: any =
    raw?.identitas_dokter || rincian?.identitas_dokter || raw?.pegawai || {}
  const dHeader: any = raw?.header || rincian?.header || {}
  const dExcel: any = raw?.data_excel || rincian?.data_excel || {}
  const dManual: any = raw?.tambahan_manual || rincian?.tambahan_manual || {}
  const dKomponen: any = raw?.komponen || rincian?.komponen || {}
  const dPengurangan: any = raw?.pengurangan || rincian?.pengurangan || {}
  const dHasil: any = raw?.hasil_akhir || rincian?.hasil_akhir || {}
  const dJumlah: any =
    raw?.jumlah_tindakan ||
    raw?.jumlah_pasien_tindakan ||
    rincian?.jumlah_tindakan ||
    {}

  const periodeLabel =
    raw?.periode?.nama_periode ||
    dHeader?.periode ||
    (typeof rincian?.periode === 'string' ? rincian.periode : rincian?.periode?.nama_periode) ||
    '-'

  const namaDokter =
    dIdentitas?.nama_dokter ||
    dIdentitas?.nama_pegawai ||
    dHeader?.tenaga_medis ||
    '-'
  const nikDokter = dIdentitas?.nik || '—'
  const profesiDokter = dIdentitas?.profesi || dHeader?.profesi || '-'

  const excelColumns = [
    {
      label: 'RJ Umum',
      subtitle: 'Nilai dari Excel',
      jumlah: ambilPertama(dExcel?.rj_umum, dJumlah?.rj_umum),
      subtotal: ambilPertama(dKomponen?.rj_umum, dKomponen?.jasa_rajal),
    },
    {
      label: 'RI Umum',
      subtitle: 'Nilai dari Excel',
      jumlah: ambilPertama(dExcel?.ri_umum, dJumlah?.ri_umum),
      subtotal: ambilPertama(dKomponen?.ri_umum, dKomponen?.jasa_ranap),
    },
    {
      label: 'RI BPJS',
      subtitle: 'Nilai dari Excel',
      jumlah: ambilPertama(dExcel?.ri_bpjs, dJumlah?.ri_bpjs),
      subtotal: ambilPertama(dKomponen?.ri_bpjs),
    },
    {
      label: 'RJ BPJS',
      subtitle: 'Nilai dari Excel',
      jumlah: ambilPertama(dExcel?.rj_bpjs, dJumlah?.rj_bpjs),
      subtotal: ambilPertama(dKomponen?.rj_bpjs),
    },
    {
      label: 'Raber',
      subtitle: 'Nilai dari Excel',
      jumlah: ambilPertama(dExcel?.raber, dExcel?.raber_icu, dJumlah?.raber),
      subtotal: ambilPertama(dKomponen?.raber, dKomponen?.jasa_jaga_visite),
    },
  ]

  const manualColumns = [
    {
      label: 'IGD',
      subtitle: 'Rp350.000 / Rp250.000 per shift',
      jumlah: ambilPertama(dManual?.jumlah_shift_igd, dManual?.shift_igd, dJumlah?.igd),
      subtotal: ambilPertama(dManual?.igd, dKomponen?.jasa_igd),
    },
    {
      label: 'Anestesi',
      subtitle: '40% × nilai operator',
      jumlah: ambilPertama(dManual?.jumlah_anestesi, dJumlah?.anestesi),
      subtotal: ambilPertama(dManual?.anestesi, dKomponen?.jasa_anestesi),
    },
    {
      label: 'ERACS',
      subtitle: 'Tambahan Rp100.000',
      jumlah: ambilPertama(dManual?.jumlah_eracs, dJumlah?.eracs),
      subtotal: ambilPertama(dManual?.eracs, dKomponen?.insentif_eracs),
    },
    {
      label: 'Radiologi X-Ray',
      subtitle: 'Rp8.000 / pasien',
      jumlah: ambilPertama(dManual?.jumlah_pasien_xray, dJumlah?.radiologi_xray),
      subtotal: ambilPertama(dManual?.radiologi_xray, dKomponen?.jasa_radiologi_xray),
    },
    {
      label: 'Radiologi USG',
      subtitle: 'Rp50.000 / pasien',
      jumlah: ambilPertama(dManual?.jumlah_pasien_usg, dJumlah?.radiologi_usg),
      subtotal: ambilPertama(dManual?.radiologi_usg, dKomponen?.jasa_radiologi_usg),
    },
    {
      label: 'Patologi Klinik',
      subtitle: 'Rp2.000 / tindakan',
      jumlah: ambilPertama(dManual?.jumlah_tindakan_patologi, dJumlah?.patologi_klinik),
      subtotal: ambilPertama(dManual?.patologi_klinik, dKomponen?.jasa_patologi_klinik),
    },
    {
      label: 'Ekokardiografi',
      subtitle: 'Rp75.000 / pasien',
      jumlah: ambilPertama(dManual?.jumlah_pasien_ekokardiografi, dJumlah?.ekokardiografi),
      subtotal: ambilPertama(dManual?.ekokardiografi, dKomponen?.jasa_ekokardiografi),
    },
    {
      label: 'Operasi Mata (Anestesi Mandiri)',
      subtitle: 'Tambahan Rp260.000',
      jumlah: ambilPertama(dManual?.jumlah_operasi_mata, dJumlah?.operasi_mata),
      subtotal: ambilPertama(dManual?.operasi_mata, dKomponen?.jasa_operasi_mata),
    },
    {
      label: 'Operasi',
      subtitle: 'Pasien/tindakan & subtotal',
      jumlah: ambilPertama(dManual?.jumlah_operasi, dJumlah?.operasi),
      subtotal: ambilPertama(dManual?.operasi, dKomponen?.jasa_operasi, dExcel?.operasi_ok),
    },
  ]

  const penguranganVal = ambilPertama(
    dPengurangan?.pengurangan_jasa_pelayanan,
    dKomponen?.pengurangan_jasa_pelayanan
  )

  const totalRemunerasiTampil =
    dHasil?.total_diterima_format ||
    dHeader?.total_diterima_format ||
    rincian?.total_remunerasi_format ||
    formatRp(
      ambilPertama(
        dHasil?.total_diterima,
        dHeader?.total_diterima,
        rincian?.total_remunerasi,
        raw?.total_remunerasi
      )
    )

  return (
    <div className='font-jakarta bg-white mt-5 rounded-xl border border-[#E2E8F0] overflow-hidden'>
      <div className='px-4 md:px-5 pt-4 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2'>
        <div>
          <Label
            namaLabel='Rincian remunerasi per kategori'
            classname='font-bold text-[14px] md:text-[15px] text-[#0F172A]'
          />
          <Label
            namaLabel={`Seluruh komponen per pegawai • ${periodeLabel} • Hanya baca • — = data belum tersedia`}
            classname='font-inter text-[11px] text-[#64748B]'
          />
        </div>
        <span className='text-[11px] text-[#64748B] shrink-0'>
          {periodeLabel}
        </span>
      </div>

      <div className='w-full overflow-x-auto border-t border-[#E2E8F0]'>
        <table className='w-max min-w-full table-fixed border-collapse text-left'>
          <colgroup>
            <col className='w-[190px]' />
            <col className='w-[115px]' />
            <col className='w-[155px]' />
            {excelColumns.map((c) => (
              <col key={c.label} className='w-[155px]' />
            ))}
            {manualColumns.map((c) => (
              <col key={c.label} className='w-[175px]' />
            ))}
            <col className='w-[175px]' />
            <col className='w-[175px]' />
          </colgroup>

          <thead>
            <tr className='border-b border-[#E2E8F0] text-[10px] font-bold tracking-wider uppercase'>
              <th
                colSpan={3}
                className='bg-[#F8FAFC] px-3.5 py-2 border-r border-[#E2E8F0] text-[#475569]'
              >
                IDENTITAS DOKTER · READ ONLY
              </th>
              <th
                colSpan={excelColumns.length}
                className='bg-[#F8FAFC] px-3.5 py-2 border-r border-[#E2E8F0] text-[#475569]'
              >
                DATA EXCEL · READ ONLY
              </th>
              <th
                colSpan={manualColumns.length}
                className='bg-[#F8FAFC] px-3.5 py-2 border-r border-[#E2E8F0] text-[#475569]'
              >
                TAMBAHAN MANUAL · RIWAYAT TERCATAT
              </th>
              <th className='bg-[#F8FAFC] px-3.5 py-2 border-r border-[#E2E8F0] text-[#475569]'>
                PENGURANGAN
              </th>
              <th className='bg-[#ECFDF5] px-3.5 py-2 text-[#047857] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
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
            <tr className='bg-white align-middle text-[11px]'>
              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white font-semibold text-[12px] text-[#0F172A] break-words'>
                {namaDokter}
              </td>
              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white text-[#64748B] break-words'>
                {nikDokter}
              </td>
              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white text-[#1E293B] break-words'>
                {profesiDokter}
              </td>

              {excelColumns.map((col) => (
                <td
                  key={col.label}
                  className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white leading-relaxed'
                >
                  <div className='text-[#64748B]'>
                    Pasien/tindakan:{' '}
                    <span className='font-semibold text-[#0F172A]'>
                      {formatPasienTindakan(col.jumlah)}
                    </span>
                  </div>
                  <div className='text-[#64748B] mt-0.5'>
                    Subtotal:{' '}
                    <span className='font-semibold text-[#0F172A]'>
                      {formatRp(col.subtotal)}
                    </span>
                  </div>
                </td>
              ))}

              {manualColumns.map((col) => (
                <td
                  key={col.label}
                  className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white leading-relaxed'
                >
                  <div className='text-[#64748B]'>
                    Pasien/tindakan:{' '}
                    <span className='font-semibold text-[#0F172A]'>
                      {formatPasienTindakan(col.jumlah)}
                    </span>
                  </div>
                  <div className='text-[#64748B] mt-0.5'>
                    Subtotal:{' '}
                    <span className='font-semibold text-[#0F172A]'>
                      {formatRp(col.subtotal)}
                    </span>
                  </div>
                </td>
              ))}

              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-white font-semibold text-[12px] text-[#0F172A]'>
                {penguranganVal !== undefined ? `- ${formatRp(penguranganVal)}` : '—'}
              </td>

              <td className='px-3.5 py-3.5 bg-[#ECFDF5] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)] font-bold text-[12px] text-[#047857] break-words'>
                {totalRemunerasiTampil}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div className='px-4 md:px-5 py-3 bg-[#F8FAFC] border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-[#64748B]'>
        <span>← Geser tabel ke kanan untuk melihat tambahan, pengurangan, dan remunerasi. →</span>
        <span>1 tenaga medis terpilih · — = rincian belum tersedia</span>
      </div>
    </div>
  )
}

export default RincianRemunerasi