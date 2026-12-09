import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import Label from '../../../ui/atoms/Label'
import Button from '../../../ui/atoms/Button'
import { Icon } from '@iconify/react'
import {
  dashboardService,
  type RincianRemunerasiUserData,
} from '../../../../services/Dashboard'

const formatRp = (val: any) => {
  const num = Number(val)
  if (!Number.isFinite(num)) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(num)
}

const formatAngka = (val: any) => {
  const num = Number(val)
  if (!Number.isFinite(num)) return '0'
  return new Intl.NumberFormat('id-ID').format(num)
}

const ambilNilaiPertama = (...vals: any[]) => {
  for (const v of vals) {
    if (v !== undefined && v !== null && v !== '') return v
  }
  return undefined
}

const RincianRemunerasi = () => {
  const navigate = useNavigate()
  const [data, setData] = useState<RincianRemunerasiUserData | null>(null)
  const [isLoading, setIsLoading] = useState<boolean>(true)
  const [errorMsg, setErrorMsg] = useState<string>('')

  useEffect(() => {
    const fetchRincian = async () => {
      setIsLoading(true)
      setErrorMsg('')
      try {
        const res = await dashboardService.getRincianRemunerasi()
        setData(res)
      } catch (err: any) {
        console.error('Gagal memuat rincian remunerasi:', err)
        setErrorMsg(
          err?.response?.data?.message || 'Gagal memuat rincian remunerasi.'
        )
      } finally {
        setIsLoading(false)
      }
    }

    fetchRincian()
  }, [])

  const rawData: any = data || {}
  const sumber: any = rawData?.rincian_remunerasi || rawData || {}
  const identitas: any = sumber?.identitas_dokter || rawData?.identitas_dokter || {}
  const header: any = sumber?.header || rawData?.header || {}
  const periodeNama =
    rawData?.periode?.nama_periode ||
    sumber?.periode ||
    header?.periode ||
    '-'

  const tersimpanLokal = React.useMemo(() => {
    try {
      const raw = localStorage.getItem('remunerasi_input_manual')
      if (!raw) return {}
      const parsed = JSON.parse(raw)
      const pegawaiKey = identitas?.id_pegawai || identitas?.nik || ''
      return (
        parsed?.[`${periodeNama}_${pegawaiKey}`] ||
        parsed?.[pegawaiKey] ||
        parsed ||
        {}
      )
    } catch {
      return {}
    }
  }, [identitas?.id_pegawai, identitas?.nik, periodeNama])

  const excel: any = sumber?.data_excel || rawData?.data_excel || {}
  const manual: any = sumber?.tambahan_manual || rawData?.tambahan_manual || {}
  const inputManualApi: any =
    sumber?.input_manual ||
    rawData?.input_manual ||
    manual?.input ||
    {}
  const hasilAkhir: any = sumber?.hasil_akhir || rawData?.hasil_akhir || {}

  const dataExcelRows = [
    { label: 'RJ Umum', value: excel?.rj_umum },
    { label: 'RI Umum', value: excel?.ri_umum },
    { label: 'RI BPJS', value: excel?.ri_bpjs },
    { label: 'RJ BPJS', value: excel?.rj_bpjs },
    { label: 'Raber', value: excel?.raber },
  ]

  const igdInput = ambilNilaiPertama(
    inputManualApi?.shiftIgd,
    inputManualApi?.jumlah_shift_igd,
    manual?.jumlah_shift_igd,
    manual?.shift_igd,
    tersimpanLokal?.shiftIgd
  )
  const anestesiInput = ambilNilaiPertama(
    inputManualApi?.anestesi,
    manual?.input_anestesi,
    manual?.nominal_anestesi,
    tersimpanLokal?.anestesi
  )
  const eracsInput = ambilNilaiPertama(
    inputManualApi?.eracs,
    manual?.jumlah_eracs,
    tersimpanLokal?.eracs
  )
  const xrayInput = ambilNilaiPertama(
    inputManualApi?.xray,
    inputManualApi?.jumlah_pasien_xray,
    manual?.jumlah_pasien_xray,
    manual?.jumlah_xray,
    tersimpanLokal?.xray
  )
  const usgInput = ambilNilaiPertama(
    inputManualApi?.usg,
    inputManualApi?.jumlah_pasien_usg,
    manual?.jumlah_pasien_usg,
    manual?.jumlah_usg,
    tersimpanLokal?.usg
  )
  const patologiInput = ambilNilaiPertama(
    inputManualApi?.patologi,
    inputManualApi?.jumlah_tindakan_patologi,
    manual?.jumlah_tindakan_patologi,
    manual?.jumlah_patologi,
    tersimpanLokal?.patologi
  )
  const echoInput = ambilNilaiPertama(
    inputManualApi?.ekokardiografi,
    inputManualApi?.jumlah_pasien_ekokardiografi,
    manual?.jumlah_pasien_ekokardiografi,
    manual?.jumlah_ekokardiografi,
    tersimpanLokal?.ekokardiografi
  )
  const operasiMataInput = ambilNilaiPertama(
    inputManualApi?.operasiMata,
    inputManualApi?.jumlah_operasi_mata,
    manual?.jumlah_operasi_mata,
    tersimpanLokal?.operasiMata
  )
  const operasiInput = ambilNilaiPertama(
    inputManualApi?.operasi,
    manual?.input_operasi,
    manual?.nominal_operasi,
    tersimpanLokal?.operasi
  )

  const anestesiNominal = Number(anestesiInput || 0)
  const anestesi15 = anestesiNominal * 0.15
  const anestesi40 = anestesi15 * 0.4

  const operasiNominal = Number(operasiInput || 0)
  const operasi15 = operasiNominal * 0.15

  const tambahanManualRows = [
    {
      label: 'IGD',
      inputVal: igdInput,
      satuan: 'shift',
      isCurrencyInput: false,
      perhitungan:
        igdInput !== undefined
          ? `${formatAngka(igdInput)} shift × Rp350.000 = ${formatRp(Number(igdInput || 0) * 350000)}`
          : 'Jumlah shift × Rp350.000',
      hasilVal: manual?.igd,
    },
    {
      label: 'Anestesi',
      inputVal: anestesiInput,
      satuan: '',
      isCurrencyInput: true,
      perhitungan:
        anestesiInput !== undefined
          ? `15% dari ${formatRp(anestesiNominal)} = ${formatRp(anestesi15)} → 40% = ${formatRp(anestesi40)}`
          : 'Rumus: (15% × 40%) × Nominal',
      hasilVal: manual?.anestesi,
    },
    {
      label: 'ERACS',
      inputVal: eracsInput,
      satuan: 'tindakan',
      isCurrencyInput: false,
      perhitungan:
        eracsInput !== undefined
          ? `${formatAngka(eracsInput)} × Rp100.000 = ${formatRp(Number(eracsInput || 0) * 100000)}`
          : 'Tarif: Rp100.000 × jumlah ERACS',
      hasilVal: manual?.eracs,
    },
    {
      label: 'Radiologi X-Ray',
      inputVal: xrayInput,
      satuan: 'pasien',
      isCurrencyInput: false,
      perhitungan:
        xrayInput !== undefined
          ? `${formatAngka(xrayInput)} pasien × Rp8.000 = ${formatRp(Number(xrayInput || 0) * 8000)}`
          : 'Tarif: Rp8.000 / pasien',
      hasilVal: manual?.radiologi_xray,
    },
    {
      label: 'Radiologi USG',
      inputVal: usgInput,
      satuan: 'pasien',
      isCurrencyInput: false,
      perhitungan:
        usgInput !== undefined
          ? `${formatAngka(usgInput)} pasien × Rp50.000 = ${formatRp(Number(usgInput || 0) * 50000)}`
          : 'Tarif: Rp50.000 / pasien',
      hasilVal: manual?.radiologi_usg,
    },
    {
      label: 'Patologi Klinik',
      inputVal: patologiInput,
      satuan: 'tindakan',
      isCurrencyInput: false,
      perhitungan:
        patologiInput !== undefined
          ? `${formatAngka(patologiInput)} tindakan × Rp2.000 = ${formatRp(Number(patologiInput || 0) * 2000)}`
          : 'Tarif: Rp2.000 / tindakan',
      hasilVal: manual?.patologi_klinik,
    },
    {
      label: 'Ekokardiografi',
      inputVal: echoInput,
      satuan: 'pasien',
      isCurrencyInput: false,
      perhitungan:
        echoInput !== undefined
          ? `${formatAngka(echoInput)} pasien × Rp75.000 = ${formatRp(Number(echoInput || 0) * 75000)}`
          : 'Tarif: Rp75.000 / pasien',
      hasilVal: manual?.ekokardiografi,
    },
    {
      label: 'Operasi Mata',
      inputVal: operasiMataInput,
      satuan: 'tindakan',
      isCurrencyInput: false,
      perhitungan:
        operasiMataInput !== undefined
          ? `${formatAngka(operasiMataInput)} × Rp260.000 = ${formatRp(Number(operasiMataInput || 0) * 260000)}`
          : 'Tarif: Rp260.000 × jumlah',
      hasilVal: manual?.operasi_mata,
    },
    {
      label: 'Operasi',
      inputVal: operasiInput,
      satuan: '',
      isCurrencyInput: true,
      perhitungan:
        operasiInput !== undefined
          ? `${formatRp(operasiNominal)} × 15% = ${formatRp(operasi15)}`
          : 'Nominal × 15%',
      hasilVal: manual?.operasi,
    },
  ]

  const totalDiterimaFormat =
    hasilAkhir?.total_diterima_format ||
    sumber?.total_remunerasi_format ||
    header?.total_diterima_format ||
    formatRp(hasilAkhir?.total_diterima ?? sumber?.total_remunerasi ?? 0)

  const totalBruto = hasilAkhir?.total_bruto ?? sumber?.total_bruto ?? 0
  const totalPajak = hasilAkhir?.total_pajak ?? sumber?.total_pajak ?? 0
  const statusVerifikasi =
    rawData?.status_perhitungan || sumber?.status_perhitungan || '-'

  return (
    <div className='mx-7 font-jakarta pb-10'>
      <Navbar />

      <div className='flex flex-col md:flex-row md:items-center justify-between gap-4 mt-5'>
        <div>
          <Label
            namaLabel='Rincian Remunerasi'
            classname='font-bold text-[24px] text-[#0F172A]'
          />
          <Label
            namaLabel={
              rawData?.pesan_status ||
              `Rincian remunerasi periode ${periodeNama} · RSD Kalisat Jember`
            }
            classname='text-[12px] text-[#64748B]'
          />
        </div>

        <Button
          namaBtn='Kembali ke Dashboard'
          bg='bg-white'
          classname='border border-[#E2E8F0] !w-auto px-4 !h-[40px] text-[13px]'
          textColor='text-[#007F75]'
          onClick={() => navigate('/')}
        />
      </div>

      {isLoading ? (
        <div className='bg-white border border-[#E2E8F0] rounded-xl mt-5 p-16 flex flex-col items-center justify-center gap-3'>
          <Icon icon={'svg-spinners:ring-resolver'} className='text-[#007F75] w-9 h-9' />
          <Label
            namaLabel='Memuat rincian remunerasi...'
            classname='text-[#64748B] text-[13px]'
          />
        </div>
      ) : errorMsg ? (
        <div className='bg-white border border-[#E2E8F0] rounded-xl mt-5 p-12 text-center'>
          <Label namaLabel={errorMsg} classname='text-red-500 font-medium text-[14px]' />
        </div>
      ) : (
        <>
          <div className='grid grid-cols-1 md:grid-cols-3 gap-4 mt-5'>
            <div className='bg-white border border-[#E2E8F0] rounded-xl p-5'>
              <span className='text-[11px] font-semibold uppercase text-[#64748B]'>
                Periode Remunerasi
              </span>
              <div className='text-[20px] font-bold text-[#0F172A] mt-1'>
                {periodeNama}
              </div>
              <span className='text-[12px] text-[#64748B] capitalize'>
                Status: <strong className='text-[#007F75]'>{statusVerifikasi}</strong>
              </span>
            </div>

            <div className='bg-white border border-[#E2E8F0] rounded-xl p-5'>
              <span className='text-[11px] font-semibold uppercase text-[#64748B]'>
                Total Bruto & Pajak
              </span>
              <div className='text-[20px] font-bold text-[#0F172A] mt-1'>
                {formatRp(totalBruto)}
              </div>
              <span className='text-[12px] text-red-500'>
                Pajak PPh 21: {formatRp(totalPajak)}
              </span>
            </div>

            <div className='bg-[#E7F7F5] border border-[#B9E7E1] rounded-xl p-5'>
              <span className='text-[11px] font-semibold uppercase text-[#007F75]'>
                Total Remunerasi Diterima
              </span>
              <div className='text-[22px] font-extrabold text-[#007F75] mt-1'>
                {totalDiterimaFormat}
              </div>
              <span className='text-[12px] text-[#0F766E]'>
                {identitas?.nama_dokter || header?.tenaga_medis || '-'} ·{' '}
                {identitas?.profesi || header?.profesi || '-'}
              </span>
            </div>
          </div>

          <div className='bg-white border border-[#E2E8F0] rounded-xl p-5 mt-5 grid grid-cols-1 md:grid-cols-4 gap-4 text-[13px]'>
            <div>
              <span className='block text-[11px] text-[#64748B] uppercase'>ID Pegawai</span>
              <span className='font-semibold text-[#0F172A]'>{identitas?.id_pegawai || '-'}</span>
            </div>
            <div>
              <span className='block text-[11px] text-[#64748B] uppercase'>Nama Dokter</span>
              <span className='font-semibold text-[#0F172A]'>
                {identitas?.nama_dokter || header?.tenaga_medis || '-'}
              </span>
            </div>
            <div>
              <span className='block text-[11px] text-[#64748B] uppercase'>NIK</span>
              <span className='font-semibold text-[#0F172A]'>{identitas?.nik || '-'}</span>
            </div>
            <div>
              <span className='block text-[11px] text-[#64748B] uppercase'>Profesi</span>
              <span className='font-semibold text-[#0F172A]'>
                {identitas?.profesi || header?.profesi || '-'}
              </span>
            </div>
          </div>

          <div className='grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5'>
            <div className='bg-white border border-[#E2E8F0] rounded-xl overflow-hidden'>
              <div className='px-5 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC]'>
                <Label
                  namaLabel='Data Excel'
                  classname='font-bold text-[14px] text-[#2563EB]'
                />
                <Label
                  namaLabel='Capaian pelayanan & tindakan dari file Excel'
                  classname='text-[11px] text-[#64748B]'
                />
              </div>
              <div className='divide-y divide-[#F1F5F9] text-[13px]'>
                {dataExcelRows.map((row) => (
                  <div
                    key={row.label}
                    className='px-5 py-3 flex items-center justify-between hover:bg-[#F8FAFC]'
                  >
                    <span className='text-[#334155] font-medium'>{row.label}</span>
                    <span className='font-semibold text-[#0F172A]'>
                      {formatAngka(row.value)}
                    </span>
                  </div>
                ))}
              </div>
            </div>

            <div className='bg-white border border-[#E2E8F0] rounded-xl overflow-hidden'>
              <div className='px-5 py-4 border-b border-[#E2E8F0] bg-[#FDF2F8]'>
                <Label
                  namaLabel='Tambahan Manual'
                  classname='font-bold text-[14px] text-[#BE185D]'
                />
                <Label
                  namaLabel='Input sebelumnya, perhitungan & nominal hasil komponen manual'
                  classname='text-[11px] text-[#64748B]'
                />
              </div>
              <div className='divide-y divide-[#F1F5F9] text-[13px]'>
                {tambahanManualRows.map((row) => {
                  const hasInput = row.inputVal !== undefined
                  const inputTampil = hasInput
                    ? row.isCurrencyInput
                      ? formatRp(row.inputVal)
                      : `${formatAngka(row.inputVal)}${row.satuan ? ` ${row.satuan}` : ''}`
                    : '-'

                  return (
                    <div
                      key={row.label}
                      className='px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F8FAFC]'
                    >
                      <div>
                        <span className='text-[#334155] font-medium block'>
                          {row.label}
                        </span>
                        <span className='text-[11px] text-[#64748B] block'>
                          Input: <strong className='text-[#BE185D]'>{inputTampil}</strong>
                        </span>
                        <span className='text-[11px] text-[#64748B] block'>
                          Perhitungan: <span className='text-[#334155]'>{row.perhitungan}</span>
                        </span>
                      </div>
                      <span className='font-semibold text-[#0F172A] shrink-0'>
                        {formatRp(row.hasilVal)}
                      </span>
                    </div>
                  )
                })}
              </div>
            </div>
          </div>

          <div className='grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5'>
            <div className='bg-[#ECFDF5] border border-[#B9E7E1] rounded-xl p-5 flex flex-col justify-between'>
              <div>
                <span className='text-[11px] font-bold uppercase text-[#047857]'>
                  Hasil Akhir Perhitungan
                </span>
                <div className='mt-3 space-y-2 text-[13px] text-[#065F46]'>
                  <div className='flex justify-between'>
                    <span>Total Bruto</span>
                    <span className='font-semibold'>{formatRp(totalBruto)}</span>
                  </div>
                  <div className='flex justify-between'>
                    <span>Total Pajak</span>
                    <span className='font-semibold text-red-600'>
                      ({formatRp(totalPajak)})
                    </span>
                  </div>
                </div>
              </div>

              <div className='mt-4 pt-3 border-t border-[#A7F3D0] flex items-center justify-between'>
                <span className='font-bold text-[13px] text-[#047857] uppercase'>
                  Total Diterima
                </span>
                <span className='font-extrabold text-[20px] text-[#047857]'>
                  {totalDiterimaFormat}
                </span>
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  )
}

export default RincianRemunerasi