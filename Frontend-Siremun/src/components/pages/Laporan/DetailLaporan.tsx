import React, { useEffect, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import CardData from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/CardData'
import FilterPeriode from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/FilterPeriode'
import CardDetailLaporan from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/CardDetailLaporan'
import { LaporanService, type LaporanResponse } from '../../../services/LaporanService'

const DetailLaporan = () => {
  const [searchParams] = useSearchParams()
  const id_periode = searchParams.get('id_periode')
  const navigate = useNavigate()

  const [dataLaporan, setDataLaporan] = useState<LaporanResponse | null>(null)
  const [profesi, setProfesi] = useState('Semua Profesi')
  const [isLoading, setIsLoading] = useState(false)

  const fetchDetail = async () => {
    if (!id_periode) return
    setIsLoading(true)
    try {
      const res = await LaporanService.getLaporan({ 
        id_periode: id_periode,
        profesi: profesi !== 'Semua Profesi' ? profesi : undefined
      })
      setDataLaporan(res)
    } catch (error) {
      console.error("Gagal load detail", error)
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchDetail()
  }, [id_periode])

  const handleDownloadPdf = () => {
    if (!id_periode) return
    LaporanService.exportPdf({
      id_periode: id_periode,
      profesi: profesi !== 'Semua Profesi' ? profesi : undefined,
      password: 'SIREMUN2026'
    }).catch((err) => console.error("Gagal download PDF", err))
  }

  const ringkasan = dataLaporan?.data.ringkasan

  return (
    <div className='mx-7 font-jakarta'>
        <div>
            <Navbar/>
            <div className='flex items-center justify-between mt-5'>
                <div>
                    <Label namaLabel='Detail Laporan Remunerasi' classname='font-bold text-[24px] text-[#0F172A]'/>
                    <Label namaLabel={`Periode ${id_periode || '-'} · RSD Kalisat Jember`} classname='text-[#64748B] text-[12px]'/>
                </div>
                <div>
                    <Button namaBtn='Unduh PDF' icon='akar-icons:download' bg='bg-[#007F75]' onClick={handleDownloadPdf}/>
                </div>
            </div>
            
            <div className='grid grid-cols-3 grid-rows-1 gap-4 mt-5'>
                <CardData namaLabel='Periode Remunerasi' dataLabel={`Periode ${id_periode || '-'}`}/>
                <CardData namaLabel='Tenaga Medis' dataLabel={`${ringkasan?.jumlah_tenaga_medis || 0} Orang`}/>
                <CardData 
                  namaLabel='Total Remunerasi' 
                  dataLabel={ringkasan?.total_diterima_format || 'Rp 0'} 
                  classname='border-[#B9E7E1] bg-[#E7F7F5]' 
                  textColor='text-[#007F75]'
                />
            </div>

            <div className='mt-5'>
                <FilterPeriode 
                  selectedProfesi={profesi}
                  setSelectedProfesi={setProfesi}
                  onTerapkan={fetchDetail}
                  totalTenagaMedis={ringkasan?.jumlah_tenaga_medis || 0}
                />
            </div>

            <div className='mt-5'>
                <CardDetailLaporan data={dataLaporan} isLoading={isLoading} />
            </div>
        </div>
    </div>
  )
}

export default DetailLaporan