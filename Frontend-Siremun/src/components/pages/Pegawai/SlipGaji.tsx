import React, { useEffect, useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import { GajiService, type SlipGajiItem } from '../../../services/GajiService'
import logoRSD from '../../../assets/logorsdkalisat.png'

const SlipGaji = () => {
  const { id_periode } = useParams()
  const navigate = useNavigate()
  
  const [data, setData] = useState<SlipGajiItem | null>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [isDownloading, setIsDownloading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')

  const formatRp = (angka: number) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka || 0)
  }

  useEffect(() => {
    const fetchDetail = async () => {
      if (!id_periode) {
        setErrorMsg("Parameter ID Periode tidak ditemukan di URL.")
        return
      }
      
      setIsLoading(true)
      setErrorMsg('')
      
      try {
        const res = await GajiService.getSlipGaji(id_periode)
        setData(res)
      } catch (error: any) {
        console.error("Gagal memuat slip gaji", error)
        setErrorMsg(error.response?.data?.message || "Gagal memuat data slip gaji dari server.")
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
      console.error("Gagal mengunduh PDF", error)
      alert("Gagal mengunduh slip gaji. Silakan coba lagi.")
    } finally {
      setIsDownloading(false)
    }
  }

  if (isLoading) return (
    <div className='mx-3 sm:mx-7 font-jakarta min-w-0'>
      <Navbar />
      <div className="flex justify-center items-center p-10 sm:p-20 text-[#64748B] text-[13px] sm:text-[14px]">Memuat data slip gaji...</div>
    </div>
  )

  if (errorMsg) return (
    <div className='mx-3 sm:mx-7 font-jakarta min-w-0'>
      <Navbar />
      <div className="flex flex-col justify-center items-center p-10 sm:p-20 gap-4 text-center">
        <p className="text-red-500 font-medium text-[13px] sm:text-[14px] break-words">{errorMsg}</p>
        <Button namaBtn='Kembali' bg='bg-white' classname='border border-[#E2E8F0] w-full sm:w-auto' textColor='text-[#64748B]' onClick={() => navigate(-1)}/>
      </div>
    </div>
  )

  if (!data) return (
    <div className='mx-3 sm:mx-7 font-jakarta min-w-0'>
      <Navbar />
      <div className="flex flex-col justify-center items-center p-10 sm:p-20 gap-4 text-center">
        <p className="text-[#64748B] text-[13px] sm:text-[14px]">Data slip gaji tidak ditemukan.</p>
        <Button namaBtn='Kembali' bg='bg-white' classname='border border-[#E2E8F0] w-full sm:w-auto' textColor='text-[#64748B]' onClick={() => navigate(-1)}/>
      </div>
    </div>
  )

  return (
    <div className='mx-3 sm:mx-7 font-jakarta pb-8 sm:pb-10 min-w-0'>
      <Navbar />
      
      <div className='flex flex-col sm:flex-row sm:items-center justify-between gap-3 mt-4 sm:mt-5 mb-4 sm:mb-5'>
        <div className='min-w-0'>
            <Label namaLabel='Detail Slip Gaji' classname='font-bold text-[20px] sm:text-[24px] text-[#0F172A]'/>
            <Label namaLabel={`Periode ${data?.periode?.nama_periode || '-'} • Pratinjau slip gaji Anda sebelum diunduh.`} classname='text-[12px] sm:text-[14px] text-[#64748B]'/>
        </div>
        <div className='self-start sm:self-auto shrink-0'>
            <Button 
              namaBtn={isDownloading ? 'Mengunduh...' : 'Unduh PDF'} 
              icon='akar-icons:download' 
              bg='bg-[#14B8A6]' 
              classname='px-4 sm:px-6'
              onClick={handleDownloadPdf}
              disabled={isDownloading}
            />
        </div>
      </div>

      <div className='bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl p-2.5 sm:p-4 overflow-x-auto'>
        
        <div className='flex justify-between gap-2 text-[9px] sm:text-[10px] text-[#64748B] mb-2 px-1 sm:px-2 min-w-[320px]'>
          <span className='truncate'>• SLIP GAJI • {data?.periode?.nama_periode?.toUpperCase()}</span>
          <span className='shrink-0'>A4 • PDF • 1 Halaman</span>
        </div>

        <div className='bg-white mx-auto w-[794px] min-h-[1123px] p-12 shadow-sm border border-gray-200 text-[#1E293B]'>
          
          <div className='flex justify-between items-center border-b-2 border-[#16B5A8] pb-4 mb-6'>
            <div className='flex items-center gap-3'>
              <div className=''>
                <img src={logoRSD} alt="logo rsd" className='w-15 h-15'/>
              </div>
              <div>
                <h1 className='font-bold text-lg text-[#0F172A]'>SIREMUN</h1>
                <p className='text-xs text-[#64748B]'>RSD Kalisat Jember</p>
              </div>
            </div>
            <div className='text-right'>
              <h2 className='font-bold text-[16px] text-[#0F172A]'>RSD KALISAT JEMBER</h2>
              <p className='text-[11px] text-[#64748B]'>Sistem Informasi Remunerasi</p>
            </div>
          </div>

          <div className='text-center mb-8'>
            <h3 className='text-[20px] font-bold text-[#0F172A] uppercase'>Slip Gaji</h3>
            <p className='text-[12px] text-[#475569]'>Periode remunerasi {data?.periode?.nama_periode}</p>
          </div>

          <div className='grid grid-cols-[150px_1fr] gap-2 text-[12px] mb-8'>
            <div className='text-[#475569]'>Nama</div>
            <div className='font-medium text-[#0F172A]'>: {data?.pegawai?.nama_pegawai || '-'}</div>
            
            <div className='text-[#475569]'>NIP</div>
            <div className='font-medium text-[#0F172A]'>: {data?.pegawai?.nip || '-'}</div>
            
            <div className='text-[#475569]'>Profesi</div>
            <div className='font-medium text-[#0F172A]'>: {data?.pegawai?.profesi || '-'}</div>
          </div>

          <div className='mb-6'>
            <h4 className='font-bold text-[12px] text-[#0F172A] mb-2 uppercase'>RINCIAN REMUNERASI</h4>
            <table className='w-full text-[11px] border-collapse'>
              <thead>
                <tr className='bg-[#F8FAFC] border-y border-[#E2E8F0] text-[#475569]'>
                  <th className='py-2 px-3 text-left font-semibold w-12'>No.</th>
                  <th className='py-2 px-3 text-left font-semibold'>Komponen remunerasi</th>
                  <th className='py-2 px-3 text-right font-semibold'>Jumlah (Rp)</th>
                </tr>
              </thead>
              <tbody>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>01</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa Rajal</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_rajal)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>02</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa Ranap</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_ranap)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>03</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa Operasi</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_operasi)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>04</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa Anestesi</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_anestesi)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>05</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Insentif ERACS</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.insentif_eracs)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>06</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa IGD</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_igd)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>07</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Radiologi (X-Ray)</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_radiologi_xray)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>08</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Radiologi (USG)</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_radiologi_usg)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>09</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Patologi Klinik</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_patologi_klinik)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>10</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Ekokardiografi</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_ekokardiografi)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>11</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Operasi Mata</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_operasi_mata)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>12</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Jasa Penunjang</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.jasa_penunjang)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>13</td>
                  <td className='py-2 px-3 text-[#1E293B]'>Penyesuaian Kepantasan</td>
                  <td className='py-2 px-3 text-right text-[#1E293B]'>{formatRp(data?.komponen_pendapatan?.penyesuaian_kepantasan)}</td>
                </tr>
                <tr className='border-b border-[#F1F5F9]'>
                  <td className='py-2 px-3 text-[#64748B]'>14</td>
                  <td className='py-2 px-3 text-[#1E293B] text-red-500'>Pajak PPh 21</td>
                  <td className='py-2 px-3 text-right text-red-500'>({formatRp(data?.ringkasan?.total_pajak)})</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div className='bg-[#F0FDFA] border border-[#CCFBF1] rounded p-4 flex justify-between items-center mt-6'>
            <span className='font-bold text-[#0F766E] text-[12px] uppercase'>TOTAL AKHIR REMUNERASI</span>
            <span className='font-bold text-[#0F766E] text-[18px]'>{data?.ringkasan?.total_diterima_format || formatRp(data?.ringkasan?.total_diterima)}</span>
          </div>

          <div className='text-[10px] text-[#64748B] italic mt-2'>
            Status: {data?.ringkasan?.status_perhitungan?.toUpperCase()}
          </div>

          <div className='flex justify-between items-end mt-24 pt-4 border-t border-[#E2E8F0] text-[10px] text-[#64748B]'>
            <div>
              <p>Data contoh • Normalnya mengikuti rincian remunerasi {data?.periode?.nama_periode}.</p>
              <p>SIREMUN • RSD Kalisat Jember</p>
            </div>
            <div>
              <p>Halaman 1 dari 1</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default SlipGaji