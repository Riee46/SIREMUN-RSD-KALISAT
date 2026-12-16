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
  const dKategori: any = raw?.kategori || rincian?.kategori || {}
  const dInput: any = raw?.input_manual || rincian?.input_manual || dManual?.input || {}
  const dJumlah: any =
    raw?.jumlah_pasien_kategori ||
    rincian?.jumlah_pasien_kategori ||
    dExcel?.pasien ||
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

  const subRjUmum = ambilPertama(
    dKategori?.rj_umum?.nominal_jasa,
    dKomponen?.rj_umum,
    dExcel?.rj_umum,
    0
  )
  const subRiUmum = ambilPertama(
    dKategori?.ri_umum?.nominal_jasa,
    dKomponen?.ri_umum,
    dExcel?.ri_umum,
    0
  )
  const subRiBpjs = ambilPertama(
    dKategori?.ri_bpjs?.nominal_jasa,
    dKomponen?.ri_bpjs,
    dExcel?.ri_bpjs,
    0
  )
  const subRjBpjs = ambilPertama(
    dKategori?.rj_bpjs?.nominal_jasa,
    dKomponen?.rj_bpjs,
    dExcel?.rj_bpjs,
    0
  )
  const subRaber = ambilPertama(
    dKategori?.raber?.nominal_jasa,
    dKomponen?.raber,
    dExcel?.raber,
    dExcel?.raber_icu,
    0
  )

  const excelColumns = [
    {
      label: 'RJ Umum',
      subtitle: '17% × Tarif Pelayanan',
      jumlah: ambilPertama(
        dKategori?.rj_umum?.pasien,
        dJumlah?.rj_umum,
        raw?.jumlah_pasien_rj_umum,
        0
      ),
      subtotal: subRjUmum,
    },
    {
      label: 'RI Umum',
      subtitle: '7% × Tarif Pelayanan',
      jumlah: ambilPertama(
        dKategori?.ri_umum?.pasien,
        dJumlah?.ri_umum,
        raw?.jumlah_pasien_ri_umum,
        0
      ),
      subtotal: subRiUmum,
    },
    {
      label: 'RI BPJS',
      subtitle: '7% × Tarif Excel',
      jumlah: ambilPertama(
        dKategori?.ri_bpjs?.pasien,
        dJumlah?.ri_bpjs,
        raw?.jumlah_pasien_ri_bpjs,
        0
      ),
      subtotal: subRiBpjs,
    },
    {
      label: 'RJ BPJS',
      subtitle: '17% × Tarif Excel',
      jumlah: ambilPertama(
        dKategori?.rj_bpjs?.pasien,
        dJumlah?.rj_bpjs,
        raw?.jumlah_pasien_rj_bpjs,
        0
      ),
      subtotal: subRjBpjs,
    },
    {
      label: 'Raber',
      subtitle: 'Nilai langsung Excel',
      jumlah: ambilPertama(
        dKategori?.raber?.pasien,
        dJumlah?.raber,
        raw?.jumlah_pasien_raber,
        0
      ),
      subtotal: subRaber,
    },
  ]

  const subIgd = ambilPertama(dManual?.igd, dKomponen?.jasa_igd, 0)
  const subAnestesi = ambilPertama(dManual?.anestesi, dKomponen?.jasa_anestesi, 0)
  const subEracs = ambilPertama(dManual?.eracs, dKomponen?.insentif_eracs, 0)
  const subXray = ambilPertama(dManual?.radiologi_xray, dKomponen?.jasa_radiologi_xray, 0)
  const subUsg = ambilPertama(dManual?.radiologi_usg, dKomponen?.jasa_radiologi_usg, 0)
  const subPatologi = ambilPertama(dManual?.patologi_klinik, dKomponen?.jasa_patologi_klinik, 0)
  const subEko = ambilPertama(dManual?.ekokardiografi, dKomponen?.jasa_ekokardiografi, 0)
  const subOpMata = ambilPertama(dManual?.operasi_mata, dKomponen?.jasa_operasi_mata, 0)
  const subOperasi = ambilPertama(
    dKategori?.ok?.nominal_jasa,
    dManual?.operasi,
    dExcel?.operasi_ok,
    dKomponen?.operasi_ok,
    Math.max(0, Number(dKomponen?.jasa_operasi || 0) - Number(subOpMata || 0)),
    0
  )

  const manualColumns = [
    {
      label: 'IGD',
      subtitle: 'Rp350.000 per shift',
      jumlah: ambilPertama(
        dManual?.jumlah_shift_igd,
        dManual?.shift_igd,
        dInput?.shiftIgd,
        dJumlah?.igd,
        Number(subIgd) > 0 ? Math.round(Number(subIgd) / 350000) : 0
      ),
      subtotal: subIgd,
    },
    {
      label: 'Anestesi',
      subtitle: '(15% × 40%) × nilai operator',
      jumlah: ambilPertama(
        dManual?.jumlah_anestesi,
        dJumlah?.anestesi,
        raw?.jumlah_pasien_anestesi,
        dInput?.jumlahPasienAnestesi,
        0
      ),
      subtotal: subAnestesi,
    },
    {
      label: 'ERACS',
      subtitle: 'Tambahan Rp100.000',
      jumlah: ambilPertama(
        dManual?.jumlah_eracs,
        dInput?.eracs,
        dJumlah?.eracs,
        Number(subEracs) > 0 ? Math.round(Number(subEracs) / 100000) : 0
      ),
      subtotal: subEracs,
    },
    {
      label: 'Radiologi X-Ray',
      subtitle: 'Rp8.000 / pasien',
      jumlah: ambilPertama(
        dManual?.jumlah_pasien_xray,
        dInput?.xray,
        dJumlah?.radiologi_xray,
        Number(subXray) > 0 ? Math.round(Number(subXray) / 8000) : 0
      ),
      subtotal: subXray,
    },
    {
      label: 'Radiologi USG',
      subtitle: 'Rp50.000 / pasien',
      jumlah: ambilPertama(
        dManual?.jumlah_pasien_usg,
        dInput?.usg,
        dJumlah?.radiologi_usg,
        Number(subUsg) > 0 ? Math.round(Number(subUsg) / 50000) : 0
      ),
      subtotal: subUsg,
    },
    {
      label: 'Patologi Klinik',
      subtitle: 'Rp2.000 / tindakan',
      jumlah: ambilPertama(
        dManual?.jumlah_tindakan_patologi,
        dInput?.patologi,
        dJumlah?.patologi_klinik,
        Number(subPatologi) > 0 ? Math.round(Number(subPatologi) / 2000) : 0
      ),
      subtotal: subPatologi,
    },
    {
      label: 'Ekokardiografi',
      subtitle: 'Rp75.000 / pasien',
      jumlah: ambilPertama(
        dManual?.jumlah_pasien_ekokardiografi,
        dInput?.ekokardiografi,
        dJumlah?.ekokardiografi,
        Number(subEko) > 0 ? Math.round(Number(subEko) / 75000) : 0
      ),
      subtotal: subEko,
    },
    {
      label: 'Operasi Mata (Anestesi Mandiri)',
      subtitle: 'Tambahan Rp260.000',
      jumlah: ambilPertama(
        dManual?.jumlah_operasi_mata,
        dInput?.operasiMata,
        dJumlah?.operasi_mata,
        Number(subOpMata) > 0 ? Math.round(Number(subOpMata) / 260000) : 0
      ),
      subtotal: subOpMata,
    },
    {
      label: 'Operasi',
      subtitle: '15% × Tarif Operasi',
      jumlah: ambilPertama(
        dKategori?.ok?.pasien,
        dManual?.jumlah_operasi,
        dJumlah?.operasi,
        raw?.jumlah_pasien_operasi,
        dInput?.jumlahPasienOperasi,
        0
      ),
      subtotal: subOperasi,
    },
  ]

  const penguranganVal = ambilPertama(
    dPengurangan?.pengurangan_jasa_pelayanan,
    raw?.potongan_pengganti,
    rincian?.potongan_pengganti,
    dKomponen?.potongan_pengganti,
    dKomponen?.pengurangan_jasa_pelayanan,
    0
  )

  const kepantasanVal = ambilPertama(
    raw?.penyesuaian_kepantasan,
    rincian?.penyesuaian_kepantasan,
    dHasil?.penyesuaian_kepantasan,
    dManual?.penyesuaian_kepantasan,
    dManual?.jasa_kepantasan,
    dKomponen?.penyesuaian_kepantasan,
    0
  )

  const catatanPenyesuaianVal = ambilPertama(
    raw?.catatan_penyesuaian,
    rincian?.catatan_penyesuaian,
    rincian?.catatan,
    dHasil?.catatan_penyesuaian,
    dManual?.catatan_penyesuaian,
    dManual?.penyesuaian_remunerasi?.alasan
  )

  const totalBrutoVal = ambilPertama(
    raw?.total_bruto,
    dHasil?.total_bruto,
    rincian?.total_bruto
  )

  const pajakVal = ambilPertama(
    raw?.total_pajak,
    dHasil?.total_pajak,
    dPengurangan?.pajak_pph21,
    dPengurangan?.total_pajak,
    rincian?.total_pajak,
    0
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
            <col className='w-[195px]' />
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
              <th
                colSpan={3}
                className='bg-[#FFFBEB] px-3.5 py-2 border-r border-[#E2E8F0] text-[#B45309]'
              >
                PENYESUAIAN, PENGURANGAN & PAJAK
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

              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-[#FFFDF7] font-normal'>
                <div className='font-jakarta font-bold text-[12px] text-[#B45309] leading-tight'>
                  Penyesuaian Kepantasan
                </div>
                <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                  Standar profesi & catatan
                </div>
              </th>

              <th className='px-3.5 py-3 border-r border-[#E2E8F0] bg-[#FFFDF7] font-normal'>
                <div className='font-jakarta font-bold text-[12px] text-[#B45309] leading-tight'>
                  Pajak
                </div>
                <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5 leading-tight'>
                  PPh 21 (5% × Total Bruto)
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

              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-[#FFFDF7] leading-relaxed'>
                <div className='font-semibold text-[12px] text-[#B45309]'>
                  {Number(kepantasanVal || 0) >= 0
                    ? `+ ${formatRp(kepantasanVal)}`
                    : formatRp(kepantasanVal)}
                </div>
                {catatanPenyesuaianVal ? (
                  <div className='text-[10px] text-[#92400E] mt-1 bg-[#FEF3C7] border border-[#FDE68A] rounded px-2 py-1 break-words'>
                    <span className='font-bold'>Catatan:</span> {catatanPenyesuaianVal}
                  </div>
                ) : (
                  <div className='text-[10px] text-[#94A3B8] mt-0.5'>
                    Tanpa catatan tambahan
                  </div>
                )}
              </td>

              <td className='px-3.5 py-3.5 border-r border-[#E2E8F0] bg-[#FFFDF7] leading-relaxed'>
                {totalBrutoVal !== undefined && (
                  <div className='text-[10px] text-[#64748B]'>
                    Bruto:{' '}
                    <span className='font-semibold text-[#0F172A]'>
                      {formatRp(totalBrutoVal)}
                    </span>
                  </div>
                )}
                <div className='font-semibold text-[12px] text-[#DC2626] mt-0.5'>
                  - {formatRp(pajakVal)}
                </div>
              </td>

              <td className='px-3.5 py-3.5 bg-[#ECFDF5] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)] font-bold text-[12px] text-[#047857] break-words'>
                <div>{totalRemunerasiTampil}</div>
                <div className='font-normal text-[10px] text-[#0F766E] mt-0.5'>
                  Bruto − Pajak (5%)
                </div>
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