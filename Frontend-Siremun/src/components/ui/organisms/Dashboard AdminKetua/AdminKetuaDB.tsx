import React, { useEffect, useRef, useState } from 'react'
import { dashboardService, type DashboardAdminData } from '../../../../services/Dashboard';
import Navbar from '../../molecules/Navbar/Navbar';
import Label from '../../atoms/Label';
import ContainerDB from '../../molecules/ContainerDB/ContainerDB';
import ContainerPelayanan from '../../molecules/ContainerDB/Ketua Remunerasi/ContainerPelayanan';
import PeriodeFilter from '../../molecules/Periode Filter/PeriodeFilter';
import GrafikPelayanan from '../../molecules/Grafik/GrafikPelayanan';

type Role = 'admin' | 'ketua';

interface AdminKetuaDBProps {
  role?: Role;
}

const AdminKetuaDB = ({ role = 'admin' }: AdminKetuaDBProps) => {
  const [dashboardData, setDashboardData] = useState<DashboardAdminData | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [isFetching, setIsFetching] = useState<boolean>(false);

  const requestIdRef = useRef(0);
  const debounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const dataPelayananTertinggi = dashboardData?.statistik_pelayanan_tertinggi ?? [];
  const dataPelayananTerendah = dashboardData?.statistik_pelayanan_terendah ?? [];
  const periode = dashboardData?.periode?.nama_periode ?? 'September 2026';

  const totalPelayanan = dataPelayananTertinggi.reduce(
    (sum, item) => sum + Number(item.total_pelayanan || 0),
    0
  );
  const bulan = dashboardData?.periode?.nama_periode ?? '-';

  const fetchData = async (idPeriode?: number) => {
    const currentId = ++requestIdRef.current;
    setIsFetching(true);
    try {
      const data = role === 'admin'
        ? await dashboardService.getAdminDashboard({ id_periode: idPeriode })
        : await dashboardService.getKetuaDashboard({ id_periode: idPeriode });

      if (currentId === requestIdRef.current) setDashboardData(data);
    } catch (error) {
      console.error(`Gagal memuat dashboard ${role}:`, error);
    } finally {
      if (currentId === requestIdRef.current) {
        setIsFetching(false);
        setIsLoading(false);
      }
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  const handlePeriodeChange = (idPeriode: number) => {
    if (debounceRef.current) clearTimeout(debounceRef.current);
    debounceRef.current = setTimeout(() => {
      fetchData(idPeriode);
    }, 400);
  };

  if (isLoading) {
    return <div className="p-6 text-center">Memuat data dashboard...</div>;
  }

  return (
    <div className='mx-7'>
      <Navbar />
      <div>
        <ContainerDB icon='at-icons:bar-graph' namaLabel='Statistik Jumlah Pelayanan' classname='mt-5'>
          <div className='flex items-center gap-5'>
            <PeriodeFilter namaPeriode={periode} onChange={handlePeriodeChange} disabled={isFetching} />
          </div>
          <div className='border rounded-lg mx-5 my-3 py-5 px-20 flex flex-col md:flex-row gap-50'>
            <div className='flex-1 border border-black rounded p-4 py-8 px-10 bg-[#16B5A8]'>
              <ContainerPelayanan namaLabel='PELAYANAN TERTINGGI'>
                <div className='py-3'>
                  {dataPelayananTertinggi.length > 0 ? (
                    dataPelayananTertinggi.map((item, index) => (
                      <div key={index} className='flex items-end text-[13px] text-black'>
                        <span className='flex-shrink-0'>{index + 1}. {item.jenis_pelayanan}</span>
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
            <div className='flex-1 border border-black rounded p-4 py-8 px-10 bg-[#16B5A8]'>
              <ContainerPelayanan namaLabel='PELAYANAN TERENDAH'>
                <div className='py-3'>
                  {dataPelayananTerendah.length > 0 ? (
                    dataPelayananTerendah.map((item, index) => (
                      <div key={index} className='flex items-end text-[13px] text-black'>
                        <span className='flex-shrink-0'>{index + 1}. {item.jenis_pelayanan}</span>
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

        <ContainerDB namaLabel='Grafik Jumlah Pelayanan' icon='bi:graph-up' classname='w-full'>
          <div className='py-4 w-full'>
            {dataPelayananTertinggi.length > 0 ? (
              <GrafikPelayanan data={dataPelayananTertinggi} periode={periode}/>
            ) : (
              <p className='text-center text-gray-500 py-10'>Belum ada data pelayanan.</p>
            )}
          </div>
        </ContainerDB>
      </div>
    </div>
  )
}

export default AdminKetuaDB