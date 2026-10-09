import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB'
import Label from '../../ui/atoms/Label'
import ContainerPelayanan from '../../ui/molecules/ContainerDB/Ketua Remunerasi/ContainerPelayanan'
import { dashboardService } from '../../../services/Dashboard'
import type { DashboardKetuaData } from '../../../services/Dashboard';

const DashboardKetua = () => {
  const [dashboardData, setDashboardData] = useState<DashboardKetuaData | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const dataPelayananTertinggi = dashboardData?.statistik_pelayanan_tertinggi ?? [];
  const dataPelayananTerendah = dashboardData?.statistik_pelayanan_terendah ?? [];

  useEffect(() => {
        const fetchKetuaData = async () => {
            try {
                const data = await dashboardService.getKetuaDashboard();
                setDashboardData(data);
            } catch (error) {
                console.error("Gagal memuat dashboard ketua:", error);
            } finally {
                setIsLoading(false);
            }
        };

        fetchKetuaData();
    }, []);

    if (isLoading) {
        return <div className="p-6 text-center">Memuat data dashboard...</div>;
    }

  return (
    <div className='mx-7'>
      <Navbar/>
      <div>
        <ContainerDB icon='at-icons:bar-graph' namaLabel='Statistik Jumlah Pelayanan' classname='mt-5'>
          <div className='flex items-center gap-5'>
            <Label namaLabel="Periode : " classname='font-bold text-[14px]'/>
            <Label namaLabel="sabar yah"/>
          </div>
          <div className='border rounded-lg mx-5 my-3 py-2 px-8 flex flex-col md:flex-row gap-50'>
            <div className='flex-1 border border-black rounded p-4 px-10 bg-[#16B5A8]'>
              <ContainerPelayanan namaLabel='PELAYANAN TERTINGGI'>
                <div className='py-3'>
                  {dataPelayananTertinggi && dataPelayananTertinggi.length > 0 ? (
                    dataPelayananTertinggi.map((item, index) => (
                      <div key={index} className='flex items-end text-[13px] text-black'>
                        <span className='flex-shrink-0'>{index + 1}. {item.jenis_tindakan}</span>
                        <span className='flex-1 border-b border-dotted border-black mx-1 mb-1' />
                        <span className='flex-shrink-0'>{item.total_pelayanan}</span>
                      </div>
                    ))
                  ) : (
                    <p className='text-xs text-gray-700'>Tidak ada data pelayanan.</p>
                  )}
                </div>
              </ContainerPelayanan>
            </div>
            <div className='flex-1 border border-black rounded p-4 px-10 bg-[#16B5A8]'>
              <ContainerPelayanan namaLabel='PELAYANAN TERENDAH'>
                <div className='py-3'>
                  {dataPelayananTerendah && dataPelayananTerendah.length > 0 ? (
                    dataPelayananTerendah.map((item, index) => (
                      <div key={index} className='flex items-end text-[13px] text-black'>
                        <span className='flex-shrink-0'>{index + 1}. {item.jenis_tindakan}</span>
                        <span className='flex-1 border-b border-dotted border-black mx-1 mb-1' />
                        <span className='flex-shrink-0'>{item.total_pelayanan}</span>
                      </div>
                    ))
                  ) : (
                    <p className='text-xs text-gray-700'>Tidak ada data pelayanan.</p>
                  )}
                </div>
              </ContainerPelayanan>
            </div>

          </div>
        </ContainerDB>
        <ContainerDB namaLabel='Grafik Jumlah Pelayanan' icon='bi:graph-up'></ContainerDB>
      </div>
    </div>
  )
}

export default DashboardKetua