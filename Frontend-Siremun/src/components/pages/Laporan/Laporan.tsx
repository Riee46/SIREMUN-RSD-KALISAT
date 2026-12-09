import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import CardPeriode from '../../ui/molecules/Laporan/Laporan Remunerasi/CardPeriode'
import CardLaporanPerPeriode from '../../ui/molecules/Laporan/Laporan Remunerasi/CardLaporanPerPeriode'
import { LaporanService, type LaporanResponse } from '../../../services/LaporanService'
import { Icon } from '@iconify/react'
import { useNavigate } from 'react-router-dom'

const Laporan = () => {
  const navigate = useNavigate();
  const [activeTab, setActiveTab] = useState<'Tahun' | 'Rentang' | 'Bulan'>('Tahun')
  const [filter, setFilter] = useState({ tahun: '2026', bulan: '', bulanMulai: '', bulanAkhir: '' })
  const [dataLaporan, setDataLaporan] = useState<LaporanResponse | null>(null)
  const [isLoading, setIsLoading] = useState(false)

  const fetchLaporan = async () => {
    setIsLoading(true)
    try {
      const params: any = {}
      if (activeTab === 'Tahun') {
        if (filter.tahun) params.tahun = filter.tahun
      } else if (activeTab === 'Bulan') {
        if (filter.tahun) params.tahun = filter.tahun
        if (filter.bulan) params.bulan = filter.bulan
      } else if (activeTab === 'Rentang') {
        if (filter.tahun) params.tahun = filter.tahun
        if (filter.bulanMulai && filter.bulanAkhir) {
          params.rentang = `${filter.bulanMulai}-${filter.bulanAkhir}`
        }
      }

      const res = await LaporanService.getLaporan(params)
      setDataLaporan(res)
    } catch (error) {
      console.error("Gagal load data", error)
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchLaporan()
  }, [])

  const handleReset = () => {
    setFilter({ tahun: '2026', bulan: '', bulanMulai: '', bulanAkhir: '' })
  }

  const rincianList = dataLaporan?.data?.rincian || []

  return (
    <div className='font-jakarta pb-8'>
      <div className='mx-4 md:mx-7'>
        <Navbar />
        <div className='mt-4 md:mt-5'>
          <div>
            <Label namaLabel='Laporan Remunerasi' classname='font-bold text-[20px] md:text-[24px] text-[#0F172A]' />
            <Label namaLabel='Lihat laporan seluruh tenaga medis berdasarkan periode remunerasi.' classname='text-[12px] text-[#64748B]' />
          </div>

          <div className='mt-5'>
            <CardPeriode
              activeTab={activeTab}
              setActiveTab={setActiveTab}
              filter={filter}
              setFilter={setFilter}
              handleReset={handleReset}
              handleTerapkan={fetchLaporan}
            />

            {isLoading ? (
              <div className='flex flex-col justify-center items-center py-20 gap-4'>
                <Icon icon={'svg-spinners:ring-resolver'} className='text-[#16B5A8] w-10 h-10' />
                <Label namaLabel='Memuat data...' classname='text-[#64748B] text-[14px] font-medium animate-pulse' />
              </div>
            ) : (
              <CardLaporanPerPeriode
                dataLaporan={rincianList}
                tahunAktif={filter.tahun}
                onDetailClick={(id_periode) => navigate(`/Laporan/Detail?id_periode=${id_periode}`)}
              />
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

export default Laporan