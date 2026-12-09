import React, { useEffect, useRef, useState } from 'react'
import { dashboardService, type DashboardAdminData } from '../../../../services/Dashboard';
import Navbar from '../../molecules/Navbar/Navbar';
import Label from '../../atoms/Label';
import ContainerDB from '../../molecules/ContainerDB/ContainerDB';
import ContainerPelayanan from '../../molecules/ContainerDB/Ketua Remunerasi/ContainerPelayanan';
import PeriodeFilter from '../../molecules/Periode Filter/PeriodeFilter';
import GrafikPelayanan from '../../molecules/Grafik/GrafikPelayanan';
import WelcomeCardUser from '../../molecules/Card Welcome/WelcomeCardUser';
import { useAuth } from '../../../../contexts/AuthContext';

type Role = 'admin' | 'ketua';

interface AdminKetuaDBProps {
  role?: Role;
}

const AdminKetuaDB = ({ role = 'admin' }: AdminKetuaDBProps) => {
  const [dashboardData, setDashboardData] = useState<DashboardAdminData | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [isFetching, setIsFetching] = useState<boolean>(false);
  const [isInvalidPeriod, setIsInvalidPeriod] = useState<boolean>(false);

  const requestIdRef = useRef(0);
  const debounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const dataPelayananTertinggi = dashboardData?.statistik_pelayanan_tertinggi ?? [];
  const dataPelayananTerendah = dashboardData?.statistik_pelayanan_terendah ?? [];
  const periode = dashboardData?.periode_terpilih?.nama_periode ?? 'September 2026';

  const { user } = useAuth();

  const fetchData = async (idPeriode?: number) => {
    const currentId = ++requestIdRef.current;
    setIsFetching(true);
    try {
      const params = idPeriode !== undefined ? { id_periode: idPeriode } : undefined;
      const data = role === 'admin'
        ? await dashboardService.getAdminDashboard(params)
        : await dashboardService.getKetuaDashboard(params);

      if (currentId === requestIdRef.current) {
        setDashboardData(data);
        setIsInvalidPeriod(false);
      }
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
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [role]);

  const handlePeriodeChange = (idPeriode: number | undefined) => {
    if (debounceRef.current) clearTimeout(debounceRef.current);
    
    if (idPeriode === undefined) {
      setIsInvalidPeriod(true);
      return;
    }

    setIsInvalidPeriod(false);
    debounceRef.current = setTimeout(() => {
      fetchData(idPeriode);
    }, 400);
  };

  if (isLoading) {
    return <div className="p-6 text-center">Memuat data dashboard...</div>;
  }

  return (
    <div className='mx-3 sm:mx-7 pb-8 sm:pb-0 min-w-0'>
      <Navbar />
      <WelcomeCardUser nama={user?.nama} profesi={user?.profesi} NIK={user?.nik} icon='fluent-mdl2:party-leader'>
        <PeriodeFilter namaPeriode={periode} onChange={handlePeriodeChange} disabled={isFetching} />
      </WelcomeCardUser>

      <div className='flex flex-col lg:flex-row gap-4 sm:gap-6 mt-4 sm:mt-6 min-w-0'>
        
        <div className='flex-1 w-full min-w-0'>
          <ContainerDB namaLabel='REKAPITULASI PELAYANAN' showTautan={false} classname='text-[#94A3B8] h-full'>
            <div className='w-full min-w-0'>
              <div className='border-b border-[#F1F5F9] pb-4 sm:pb-5'>
                <h3 className='font-jakarta font-extrabold text-[16px] sm:text-[18px]'>Statistik Jumlah Pelayanan</h3>
              </div>
              <div className='mt-4 sm:mt-5 mb-3'>
                <Label namaLabel='Total Pelayanan Tercatat' classname='font-jakarta text-[11px] sm:text-[12px] text-[#94A3B8]' />
                <div className='flex flex-wrap gap-2 items-baseline'>
                  <Label 
                    namaLabel={isInvalidPeriod ? '-' : dashboardData?.ringkasan.total_pelayanan} 
                    classname='font-jakarta font-extrabold text-[24px] sm:text-[30px]' 
                  />
                  <Label namaLabel='tindakan / pasien' classname='text-[#64748B] font-jakarta text-[11px] sm:text-[12px]' />
                </div>
              </div>
              
              <div className='bg-[#F8FAFCB2] p-2.5 sm:p-3 rounded-[12px] font-jakarta mb-3 min-w-0'>
                <ContainerPelayanan namaLabel='PELAYANAN TERTINGGI'>
                  <div className='py-2.5 sm:py-3 font-jakarta space-y-1.5'>
                    {isInvalidPeriod ? (
                      <p className='text-xs text-gray-500'>Data tidak tersedia.</p>
                    ) : dataPelayananTertinggi.length > 0 ? (
                      dataPelayananTertinggi.map((item, index) => (
                        <div key={index} className='flex items-end text-[12px] sm:text-[13px] text-black gap-1 min-w-0'>
                          <h3 className='min-w-0 truncate'>{index + 1}. {item.jenis_tindakan}</h3>
                          <h3 className='flex-1 border-b border-dotted border-black mx-1 mb-1 min-w-[12px]' />
                          <h3 className='shrink-0 whitespace-nowrap'>{item.total_pelayanan}<span className='text-[#94A3B8] font-jakarta'> Tindakan</span></h3>
                        </div>
                      ))
                    ) : (
                      <p className='text-xs text-gray-700'>Tidak ada data pelayanan.</p>
                    )}
                  </div>
                </ContainerPelayanan>
              </div>

              <div className='bg-[#F8FAFCB2] p-2.5 sm:p-3 rounded-[12px] font-jakarta mb-3 min-w-0'>
                <ContainerPelayanan namaLabel='PELAYANAN TERENDAH'>
                  <div className='py-2.5 sm:py-3 font-jakarta space-y-1.5'>
                    {isInvalidPeriod ? (
                      <p className='text-xs text-gray-500'>Data tidak tersedia.</p>
                    ) : dataPelayananTerendah.length > 0 ? (
                      dataPelayananTerendah.map((item, index) => (
                        <div key={index} className='flex items-end text-[12px] sm:text-[13px] text-black gap-1 min-w-0'>
                          <span className='min-w-0 truncate'>{index + 1}. {item.jenis_tindakan}</span>
                          <span className='flex-1 border-b border-dotted border-black mx-1 mb-1 min-w-[12px]' />
                          <span className='shrink-0 whitespace-nowrap'>{item.total_pelayanan}<span className='text-[#94A3B8] font-jakarta'> Tindakan</span></span>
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
        </div>

        <div className='flex-1 w-full min-w-0'>
          <ContainerDB namaLabel='KOMPARASI UNIT' showTautan={false} classname='text-[#94A3B8] h-full'>
            <div className='border-b border-[#F1F5F9] pb-4 sm:pb-5'>
              <h2 className='font-jakarta font-extrabold text-[16px] sm:text-[18px]'>Grafik Jumlah Pelayanan</h2>
            </div>
            
            <div className='flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3 min-w-0'>
              <div className='mt-3 sm:mt-4 min-w-0'>
                <Label namaLabel='Total Pelayanan Tercatat' classname='text-[#94A3B8] font-jakarta text-[11px] sm:text-[12px]' />
                <div className='flex flex-wrap gap-2 items-baseline'>
                  <Label 
                    namaLabel={isInvalidPeriod ? '-' : dashboardData?.ringkasan.total_pelayanan} 
                    classname='font-jakarta font-extrabold text-[24px] sm:text-[30px]' 
                  />
                  <Label namaLabel='tindakan / pasien' classname='text-[#64748B] font-jakarta text-[11px] sm:text-[12px]' />
                </div>
              </div>
              <div className='sm:text-right min-w-0'>
                <Label namaLabel='Pelayanan Tertinggi' classname='text-[#94A3B8] font-jakarta font-semibold text-[11px] sm:text-[12px]' />
                <h4 className='font-jakarta text-[#047857] text-[13px] sm:text-[14px] font-bold break-words'>
                  {isInvalidPeriod ? '-' : dashboardData?.ringkasan.pelayanan_tertinggi?.jenis_tindakan}
                  {!isInvalidPeriod && <span> ({dashboardData?.ringkasan.pelayanan_tertinggi?.total})</span>}
                </h4>
              </div>
            </div>
            
            <div className='py-3 sm:py-4 w-full flex items-center justify-center min-h-[220px] sm:min-h-[250px] overflow-x-auto'>
              {isInvalidPeriod ? (
                <p className='text-center text-gray-500 font-inter text-xs sm:text-sm'>
                  Data untuk periode ini tidak tersedia.
                </p>
              ) : dataPelayananTertinggi.length > 0 ? (
                <GrafikPelayanan data={dataPelayananTertinggi} periode={periode} />
              ) : (
                <p className='text-center text-gray-500 py-10 text-xs sm:text-sm'>Belum ada data pelayanan.</p>
              )}
            </div>
          </ContainerDB>
        </div>

      </div>
    </div>
  )
}

export default AdminKetuaDB;