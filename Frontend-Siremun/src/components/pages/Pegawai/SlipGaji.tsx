import React, { useEffect, useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import { GajiService, type SlipGajiItem } from '../../../services/GajiService'
import logoRSD from '../../../assets/logorsdkalisat.png'

const ambilPertama = (...vals: any[]) => {
  for (const v of vals) {
    if (v !== undefined && v !== null && v !== '') return v
  }
  return undefined
}

const formatRp = (angka: any) => {
  const num = Number(angka)
  if (!Number.isFinite(num)) return 'Rp0'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  })
    .format(num)
    .replace(/\s+/g, '')
}

const formatJumlah = (val: any) => {
  if (val === undefined || val === null || val === '') return '0'
  const num = Number(val)
  if (!Number.isFinite(num)) return '0'
  return new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
  }).format(num)
}

const terbilangId = (n: number): string => {
  const num = Math.floor(Math.abs(Number(n) || 0))
  if (num === 0) return 'Nol rupiah'

  const satuan = [
    '',
    'satu',
    'dua',
    'tiga',
    'empat',
    'lima',
    'enam',
    'tujuh',
    'delapan',
    'sembilan',
    'sepuluh',
    'sebelas',
  ]

  const baca = (x: number): string => {
    if (x < 12) return satuan[x]
    if (x < 20) return `${satuan[x - 10]} belas`
    if (x < 100) return `${satuan[Math.floor(x / 10)]} puluh ${baca(x % 10)}`.trim()
    if (x < 200) return `seratus ${baca(x % 100)}`.trim()
    if (x < 1000) return `${satuan[Math.floor(x / 100)]} ratus ${baca(x % 100)}`.trim()
    if (x < 2000) return `seribu ${baca(x % 1000)}`.trim()
    if (x < 1000000) return `${baca(Math.floor(x / 1000))} ribu ${baca(x % 1000)}`.trim()
    if (x < 1000000000) {
      return `${baca(Math.floor(x / 1000000))} juta ${baca(x % 1000000)}`.trim()
    }
    if (x < 1000000000000) {
      return `${baca(Math.floor(x / 1000000000))} miliar ${baca(x % 1000000000)}`.trim()
    }
    return `${baca(Math.floor(x / 1000000000000))} triliun ${baca(x % 1000000000000)}`.trim()
  }

  const hasil = baca(num)
  return `${hasil.charAt(0).toUpperCase()}${hasil.slice(1)} rupiah`
}

const SlipGaji = () => {
  const { id_periode } = useParams()
  const navigate = useNavigate()

  const [data, setData] = useState<SlipGajiItem | null>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [isDownloading, setIsDownloading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')

  useEffect(() => {
    const fetchDetail = async () => {
      if (!id_periode) {
        setErrorMsg('Parameter ID Periode tidak ditemukan di URL.')
        return
      }

      setIsLoading(true)
      setErrorMsg('')

      try {
        const res = await GajiService.getSlipGaji(id_periode)
        setData(res)
      } catch (error: any) {
        console.error('Gagal memuat slip gaji', error)
        setErrorMsg(
          error?.response?.data?.message ||
            'Gagal memuat data slip gaji dari server.'
        )
      } finally {
        setIsLoading(false)
      }
    }
    fetchDetail()
  }, [id_periode])

  const handleDownloadPdf = async () => {
    if (!id_periode) return
    setIsDownloading(true)
    try {
      await GajiService.downloadSlipGaji(id_periode)
    } catch (error) {
      console.error('Gagal mengunduh PDF', error)
      alert('Gagal mengunduh slip gaji. Silakan coba lagi.')
    } finally {
      setIsDownloading(false)
    }
  }

  if (isLoading) {
    return (
      <div className='mx-4 md:mx-7 font-jakarta'>
        <Navbar />
        <div className='flex justify-center items-center p-12 md:p-20 text-[#64748B]'>
          Memuat data slip gaji...
        </div>
      </div>
    )
  }

  if (errorMsg) {
    return (
      <div className='mx-4 md:mx-7 font-jakarta'>
        <Navbar />
        <div className='flex flex-col justify-center items-center p-12 md:p-20 gap-4 text-center'>
          <p className='text-red-500 font-medium'>{errorMsg}</p>
          <Button
            namaBtn='Kembali'
            bg='bg-white'
            classname='border border-[#E2E8F0] w-full sm:w-auto justify-center'
            textColor='text-[#64748B]'
            onClick={() => navigate(-1)}
          />
        </div>
      </div>
    )
  }

  if (!data) {
    return (
      <div className='mx-4 md:mx-7 font-jakarta'>
        <Navbar />
        <div className='flex flex-col justify-center items-center p-12 md:p-20 gap-4 text-center'>
          <p className='text-[#64748B]'>Data slip gaji tidak ditemukan.</p>
          <Button
            namaBtn='Kembali'
            bg='bg-white'
            classname='border border-[#E2E8F0] w-full sm:w-auto justify-center'
            textColor='text-[#64748B]'
            onClick={() => navigate(-1)}
          />
        </div>
      </div>
    )
  }

  const raw: any = data
  const rincian: any = raw?.rincian_remunerasi || {}
  const komponenPendapatan: any =
    raw?.komponen_pendapatan || rincian?.komponen || {}
  const dataExcel: any =
    raw?.data_excel || rincian?.data_excel || {}
  const tambahanManual: any =
    raw?.tambahan_manual || rincian?.tambahan_manual || {}
  const jumlahTindakan: any =
    raw?.jumlah_tindakan ||
    raw?.jumlah_pasien_tindakan ||
    raw?.kuantitas ||
    rincian?.jumlah_tindakan ||
    {}
  const pengurangan: any =
    raw?.pengurangan || rincian?.pengurangan || {}
  const hasilAkhir: any =
    raw?.hasil_akhir || rincian?.hasil_akhir || {}
  const pegawai: any =
    raw?.pegawai || rincian?.identitas_dokter || raw?.identitas_dokter || {}

  const rows = [
    {
      no: '01',
      label: 'RJ Umum',
      jumlah: ambilPertama(
        dataExcel?.rj_umum,
        jumlahTindakan?.rj_umum,
        jumlahTindakan?.jumlah_rj_umum,
        0
      ),
      nominal: ambilPertama(
        komponenPendapatan?.rj_umum,
        komponenPendapatan?.jasa_rajal,
        0
      ),
    },
    {
      no: '02',
      label: 'RI Umum',
      jumlah: ambilPertama(
        dataExcel?.ri_umum,
        jumlahTindakan?.ri_umum,
        jumlahTindakan?.jumlah_ri_umum,
        0
      ),
      nominal: ambilPertama(
        komponenPendapatan?.ri_umum,
        komponenPendapatan?.jasa_ranap,
        0
      ),
    },
    {
      no: '03',
      label: 'RI BPJS',
      jumlah: ambilPertama(
        dataExcel?.ri_bpjs,
        jumlahTindakan?.ri_bpjs,
        jumlahTindakan?.jumlah_ri_bpjs,
        0
      ),
      nominal: ambilPertama(komponenPendapatan?.ri_bpjs, 0),
    },
    {
      no: '04',
      label: 'RJ BPJS',
      jumlah: ambilPertama(
        dataExcel?.rj_bpjs,
        jumlahTindakan?.rj_bpjs,
        jumlahTindakan?.jumlah_rj_bpjs,
        0
      ),
      nominal: ambilPertama(komponenPendapatan?.rj_bpjs, 0),
    },
    {
      no: '06',
      label: 'Raber',
      jumlah: ambilPertama(
        dataExcel?.raber,
        jumlahTindakan?.raber,
        jumlahTindakan?.jumlah_raber,
        0
      ),
      nominal: ambilPertama(
        komponenPendapatan?.raber,
        komponenPendapatan?.jasa_jaga_visite,
        0
      ),
    },
    {
      no: '07',
      label: 'IGD',
      jumlah: ambilPertama(
        jumlahTindakan?.igd,
        jumlahTindakan?.jumlah_igd,
        tambahanManual?.jumlah_shift_igd,
        tambahanManual?.shift_igd,
        tambahanManual?.igd,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.igd,
        komponenPendapatan?.igd,
        komponenPendapatan?.jasa_igd,
        0
      ),
    },
    {
      no: '08',
      label: 'Patologi Klinik',
      jumlah: ambilPertama(
        jumlahTindakan?.patologi_klinik,
        jumlahTindakan?.jumlah_patologi_klinik,
        tambahanManual?.jumlah_tindakan_patologi,
        tambahanManual?.patologi_klinik,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.patologi_klinik,
        komponenPendapatan?.patologi_klinik,
        komponenPendapatan?.jasa_patologi_klinik,
        0
      ),
    },
    {
      no: '09',
      label: 'Anestesi',
      jumlah: ambilPertama(
        jumlahTindakan?.anestesi,
        jumlahTindakan?.jumlah_anestesi,
        tambahanManual?.anestesi,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.anestesi,
        komponenPendapatan?.anestesi,
        komponenPendapatan?.jasa_anestesi,
        0
      ),
    },
    {
      no: '10',
      label: 'ERACS',
      jumlah: ambilPertama(
        jumlahTindakan?.eracs,
        jumlahTindakan?.jumlah_eracs,
        tambahanManual?.jumlah_eracs,
        tambahanManual?.eracs,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.eracs,
        komponenPendapatan?.eracs,
        komponenPendapatan?.insentif_eracs,
        0
      ),
    },
    {
      no: '11',
      label: 'Radiologi X-Ray',
      jumlah: ambilPertama(
        jumlahTindakan?.radiologi_xray,
        jumlahTindakan?.jumlah_radiologi_xray,
        tambahanManual?.jumlah_pasien_xray,
        tambahanManual?.radiologi_xray,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.radiologi_xray,
        komponenPendapatan?.radiologi_xray,
        komponenPendapatan?.jasa_radiologi_xray,
        0
      ),
    },
    {
      no: '11',
      label: 'Radiologi USG',
      jumlah: ambilPertama(
        jumlahTindakan?.radiologi_usg,
        jumlahTindakan?.jumlah_radiologi_usg,
        tambahanManual?.jumlah_pasien_usg,
        tambahanManual?.radiologi_usg,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.radiologi_usg,
        komponenPendapatan?.radiologi_usg,
        komponenPendapatan?.jasa_radiologi_usg,
        0
      ),
    },
    {
      no: '12',
      label: 'Ekokardiografi',
      jumlah: ambilPertama(
        jumlahTindakan?.ekokardiografi,
        jumlahTindakan?.jumlah_ekokardiografi,
        tambahanManual?.jumlah_pasien_ekokardiografi,
        tambahanManual?.ekokardiografi,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.ekokardiografi,
        komponenPendapatan?.ekokardiografi,
        komponenPendapatan?.jasa_ekokardiografi,
        0
      ),
    },
    {
      no: '13',
      label: 'Operasi Mata',
      jumlah: ambilPertama(
        jumlahTindakan?.operasi_mata,
        jumlahTindakan?.jumlah_operasi_mata,
        tambahanManual?.jumlah_operasi_mata,
        tambahanManual?.operasi_mata,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.operasi_mata,
        komponenPendapatan?.operasi_mata,
        komponenPendapatan?.jasa_operasi_mata,
        0
      ),
    },
    {
      no: '15',
      label: 'Operasi',
      jumlah: ambilPertama(
        jumlahTindakan?.operasi,
        jumlahTindakan?.jumlah_operasi,
        dataExcel?.operasi_ok,
        tambahanManual?.operasi,
        0
      ),
      nominal: ambilPertama(
        tambahanManual?.operasi,
        komponenPendapatan?.operasi,
        komponenPendapatan?.jasa_operasi,
        dataExcel?.operasi_ok,
        0
      ),
    },
    {
      no: '16',
      label: 'Pengurangan Jasa Pelayanan',
      jumlah: undefined,
      nominal: ambilPertama(
        pengurangan?.pengurangan_jasa_pelayanan,
        komponenPendapatan?.pengurangan_jasa_pelayanan,
        0
      ),
    },
  ]

  const totalDiterimaAngka = Number(
    ambilPertama(
      raw?.ringkasan?.total_diterima,
      hasilAkhir?.total_diterima,
      rincian?.total_remunerasi,
      raw?.total_diterima,
      raw?.total_remunerasi,
      0
    )
  )

  const totalDiterimaTampil =
    ambilPertama(
      raw?.ringkasan?.total_diterima_format,
      hasilAkhir?.total_diterima_format,
      rincian?.total_remunerasi_format,
      formatRp(totalDiterimaAngka)
    )

  const terbilangTeks = raw?.terbilang || terbilangId(totalDiterimaAngka)
  const namaTampil = pegawai?.nama_pegawai || pegawai?.nama_dokter || '-'
  const nikTampil = pegawai?.nik || '— (Belum tersedia)'
  const profesiTampil = pegawai?.profesi || '-'

  return (
    <div className='mx-4 md:mx-7 font-jakarta pb-10'>
      <Navbar />

      <div className='flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mt-4 md:mt-5 mb-5'>
        <div>
          <Label
            namaLabel='Detail Slip Gaji'
            classname='font-bold text-[20px] md:text-[24px] text-[#0F172A]'
          />
          <Label
            namaLabel={`Periode ${data?.periode?.nama_periode || rincian?.periode || '-'} • Pratinjau slip gaji Anda sebelum diunduh.`}
            classname='text-[13px] md:text-[14px] text-[#64748B]'
          />
        </div>
        <div className='flex items-center gap-2 w-full sm:w-auto'>
          <Button
            namaBtn='Kembali'
            icon='akar-icons:arrow-left'
            bg='bg-white'
            classname='border border-[#E2E8F0] px-4 w-full sm:w-auto justify-center'
            textColor='text-[#475569]'
            onClick={() => navigate(-1)}
          />
          <Button
            namaBtn={isDownloading ? 'Mengunduh...' : 'Unduh PDF'}
            icon='akar-icons:download'
            bg='bg-[#14B8A6]'
            classname='px-6 w-full sm:w-auto justify-center'
            onClick={handleDownloadPdf}
            disabled={isDownloading}
          />
        </div>
      </div>

      <div className='bg-[#F1F5F9] border border-[#E2E8F0] rounded-xl p-3 sm:p-6 overflow-x-auto'>
        <div className='bg-white mx-auto w-[794px] min-h-[1123px] px-11 py-10 shadow-sm border border-[#E2E8F0] text-[#0F172A]'>
          <div className='flex justify-between items-center border-b-2 border-[#0F766E] pb-4 mb-6'>
            <div className='flex items-center gap-3'>
              <img
                src={logoRSD}
                alt='logo rsd'
                className='w-11 h-11 object-contain shrink-0'
              />
              <div>
                <h1 className='font-extrabold text-[17px] leading-tight tracking-tight text-[#0F172A]'>
                  SIREMUN
                </h1>
                <p className='text-[11px] text-[#64748B] leading-tight mt-0.5'>
                  RSD Kalisat Jember
                </p>
              </div>
            </div>
            <div className='text-right'>
              <h2 className='font-extrabold text-[15px] leading-tight tracking-tight text-[#0F172A]'>
                RSD KALISAT JEMBER
              </h2>
              <p className='text-[11px] text-[#64748B] leading-tight mt-0.5'>
                Sistem Informasi Remunerasi
              </p>
            </div>
          </div>

          <div className='text-center mb-7'>
            <h3 className='text-[20px] font-extrabold text-[#0F172A] tracking-wide uppercase'>
              SLIP GAJI
            </h3>
            <p className='text-[12px] text-[#64748B] mt-1'>
              Periode remunerasi: {data?.periode?.nama_periode || rincian?.periode || '-'}
            </p>
          </div>

          <div className='grid grid-cols-[90px_14px_1fr] gap-y-1.5 text-[12px] mb-7'>
            <div className='text-[#64748B]'>Nama</div>
            <div className='text-[#64748B]'>:</div>
            <div className='font-bold text-[#0F172A]'>{namaTampil}</div>

            <div className='text-[#64748B]'>NIK</div>
            <div className='text-[#64748B]'>:</div>
            <div className='font-bold text-[#0F172A]'>{nikTampil}</div>

            <div className='text-[#64748B]'>Profesi</div>
            <div className='text-[#64748B]'>:</div>
            <div className='font-bold text-[#0F172A]'>{profesiTampil}</div>
          </div>

          <div className='mb-6'>
            <h4 className='font-extrabold text-[11.5px] text-[#0F172A] mb-2.5 tracking-wide uppercase'>
              RINCIAN REMUNERASI
            </h4>
            <table className='w-full text-[11.5px] border-collapse'>
              <thead>
                <tr className='bg-[#F1F5F9] text-[#334155]'>
                  <th className='py-2.5 px-3 text-left font-bold w-14 rounded-tl-md'>
                    No.
                  </th>
                  <th className='py-2.5 px-3 text-left font-bold'>
                    Komponen remunerasi
                  </th>
                  <th className='py-2.5 px-3 text-right font-bold w-44'>
                    Jumlah Pasien/Tindakan
                  </th>
                  <th className='py-2.5 px-3 text-right font-bold w-36 rounded-tr-md'>
                    Jumlah (Rp)
                  </th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row, idx) => (
                  <tr
                    key={`${row.no}-${row.label}`}
                    className={idx % 2 === 1 ? 'bg-[#F8FAFC]' : 'bg-white'}
                  >
                    <td className='py-2.5 px-3 text-[#64748B] font-medium'>
                      {row.no}
                    </td>
                    <td className='py-2.5 px-3 text-[#1E293B] font-medium'>
                      {row.label}
                    </td>
                    <td className='py-2.5 px-3 text-right text-[#1E293B] font-medium'>
                      {row.jumlah !== undefined ? formatJumlah(row.jumlah) : ''}
                    </td>
                    <td className='py-2.5 px-3 text-right text-[#0F172A] font-semibold'>
                      {formatRp(row.nominal)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className='bg-[#E6F7F1] rounded-lg px-5 py-4 flex justify-between items-center mt-5'>
            <span className='font-extrabold text-[#047857] text-[12px] tracking-wide uppercase'>
              TOTAL AKHIR REMUNERASI
            </span>
            <span className='font-extrabold text-[#047857] text-[18px]'>
              {totalDiterimaTampil}
            </span>
          </div>

          <p className='text-[11px] text-[#64748B] mt-3'>
            Terbilang: {terbilangTeks}
          </p>
        </div>
      </div>
    </div>
  )
}

export default SlipGaji