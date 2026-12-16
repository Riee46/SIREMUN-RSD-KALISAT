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

const KATEGORI_PELAYANAN_UTAMA = [
  'Rawat Jalan',
  'Rawat Inap',
  'Operasi',
  'Anestesi',
  'Pelayanan Khusus',
] as const;

const mapKeLimaKategori = (label: string): (typeof KATEGORI_PELAYANAN_UTAMA)[number] => {
  const norm = (label || '').toLowerCase().trim();
  if (norm.includes('rawat jalan') || norm === 'rj umum' || norm === 'rj bpjs') return 'Rawat Jalan';
  if (norm.includes('raber') || norm.includes('lab') || norm.includes('patologi') || norm.includes('rad') || norm.includes('x-ray') || norm.includes('xray') || norm.includes('usg') || norm.includes('echo') || norm.includes('eko') || norm.includes('khusus') || norm.includes('igd')) {
    return 'Pelayanan Khusus';
  }
  if (norm.includes('operasi') || norm === 'ok') return 'Operasi';
  if (norm.includes('anestesi') || norm.includes('eracs')) return 'Anestesi';
  if (norm.includes('rawat inap') || norm === 'ri umum' || norm === 'ri bpjs') return 'Rawat Inap';
  return 'Pelayanan Khusus';
};

const AdminKetuaDB = ({ role = 'admin' }: AdminKetuaDBProps) => {
  const [dashboardData, setDashboardData] = useState<DashboardAdminData | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [isFetching, setIsFetching] = useState<boolean>(false);
  const [isInvalidPeriod, setIsInvalidPeriod] = useState<boolean>(false);

  const requestIdRef = useRef(0);
  const debounceRef = useRef(null as ReturnType<typeof setTimeout> | null);

  const normalized5Kategori = React.useMemo(() => {
    const counts: Record<(typeof KATEGORI_PELAYANAN_UTAMA)[number], number> = {
      'Rawat Jalan': 0,
      'Rawat Inap': 0,
      'Operasi': 0,
      'Anestesi': 0,
      'Pelayanan Khusus': 0,
    };

    const rawSource: Array<{ jenis_tindakan?: string; kategori?: string; total_pelayanan?: number | string; jumlah_tindakan?: number | string }> =
      (dashboardData?.statistik_pelayanan_tertinggi && dashboardData.statistik_pelayanan_tertinggi.length > 0)
        ? dashboardData.statistik_pelayanan_tertinggi
        : ((dashboardData?.grafik?.distribusi_kategori as any[]) ?? []);

    rawSource.forEach((item) => {
      const label = item.jenis_tindakan || item.kategori || '';
      const targetKat = KATEGORI_PELAYANAN_UTAMA.includes(label as any)
        ? (label as (typeof KATEGORI_PELAYANAN_UTAMA)[number])
        : mapKeLimaKategori(label);
      const val = Number(item.total_pelayanan ?? item.jumlah_tindakan ?? 0) || 0;
      counts[targetKat] += val;
    });

    return KATEGORI_PELAYANAN_UTAMA.map((kat) => ({
      jenis_tindakan: kat,
      kategori: kat,
      total_pelayanan: counts[kat],
    }));
  }, [dashboardData]);

  const dataPelayananTertinggi = React.useMemo(
    () => [...normalized5Kategori].sort((a, b) => Number(b.total_pelayanan) - Number(a.total_pelayanan)),
    [normalized5Kategori]
  );

  const dataPelayananTerendah = React.useMemo(
    () => [...normalized5Kategori].sort((a, b) => Number(a.total_pelayanan) - Number(b.total_pelayanan)),
    [normalized5Kategori]
  );

  const topPelayanan = dataPelayananTertinggi[0];
  const periode = dashboardData?.periode_terpilih?.nama_periode ?? 'Desember 2026';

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
    <div className='mx-4 md:mx-7 pb-8 font-jakarta'>
      <Navbar />
      <WelcomeCardUser nama={user?.nama} profesi={user?.profesi} NIK={user?.nik} icon='fluent-mdl2:party-leader'>
        <PeriodeFilter namaPeriode={periode} onChange={handlePeriodeChange} disabled={isFetching} />
      </WelcomeCardUser>

      <div className='flex flex-col lg:flex-row gap-4 lg:gap-6 mt-5 lg:mt-6'>
        
        <div className='flex-1 w-full min-w-0'>
          <ContainerDB namaLabel='REKAPITULASI PELAYANAN' showTautan={false} classname='text-[#94A3B8] h-full'>
            <div className='w-full'>
              <div className='border-b border-[#F1F5F9] pb-4 lg:pb-5'>
                <h3 className='font-jakarta font-extrabold text-[16px] lg:text-[18px]'>Statistik Jumlah Pelayanan</h3>
              </div>
              <div className='mt-4 lg:mt-5 mb-3'>
                <Label namaLabel='Total Pelayanan Tercatat' classname='font-jakarta text-[12px] text-[#94A3B8]' />
                <div className='flex flex-wrap gap-1.5 sm:gap-2 items-baseline'>
                  <Label 
                    namaLabel={isInvalidPeriod ? '-' : dashboardData?.ringkasan.total_pelayanan} 
                    classname='font-jakarta font-extrabold text-[24px] sm:text-[28px] lg:text-[30px]' 
                  />
                  <Label namaLabel='tindakan / pasien' classname='text-[#64748B] font-jakarta text-[12px]' />
                </div>
              </div>
              
              <div className='bg-[#F8FAFCB2] p-3 rounded-[12px] font-jakarta mb-3'>
                <ContainerPelayanan namaLabel='PELAYANAN TERTINGGI'>
                  <div className='py-2.5 lg:py-3 font-jakarta space-y-1.5'>
                    {isInvalidPeriod ? (
                      <p className='text-xs text-gray-500'>Data tidak tersedia.</p>
                    ) : dataPelayananTertinggi.length > 0 ? (
                      dataPelayananTertinggi.map((item, index) => (
                        <div key={index} className='flex items-end gap-1.5 text-[12px] sm:text-[13px] text-black'>
                          <h3 className='min-w-0 truncate'>{index + 1}. {item.jenis_tindakan}</h3>
                          <h3 className='flex-1 border-b border-dotted border-black mx-0.5 sm:mx-1 mb-1 min-w-[12px]' />
                          <h3 className='flex-shrink-0'>{item.total_pelayanan}<span className='text-[#94A3B8] font-jakarta'> Tindakan</span></h3>
                        </div>
                      ))
                    ) : (
                      <p className='text-xs text-gray-700'>Tidak ada data pelayanan.</p>
                    )}
                  </div>
                </ContainerPelayanan>
              </div>

              <div className='bg-[#F8FAFCB2] p-3 rounded-[12px] font-jakarta mb-3'>
                <ContainerPelayanan namaLabel='PELAYANAN TERENDAH'>
                  <div className='py-2.5 lg:py-3 font-jakarta space-y-1.5'>
                    {isInvalidPeriod ? (
                      <p className='text-xs text-gray-500'>Data tidak tersedia.</p>
                    ) : dataPelayananTerendah.length > 0 ? (
                      dataPelayananTerendah.map((item, index) => (
                        <div key={index} className='flex items-end gap-1.5 text-[12px] sm:text-[13px] text-black'>
                          <span className='min-w-0 truncate'>{index + 1}. {item.jenis_tindakan}</span>
                          <span className='flex-1 border-b border-dotted border-black mx-0.5 sm:mx-1 mb-1 min-w-[12px]' />
                          <span className='flex-shrink-0'>{item.total_pelayanan}<span className='text-[#94A3B8] font-jakarta'> Tindakan</span></span>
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
            <div className='border-b border-[#F1F5F9] pb-4 lg:pb-5'>
              <h2 className='font-jakarta font-extrabold text-[16px] lg:text-[18px]'>Grafik Jumlah Pelayanan</h2>
            </div>
            
            <div className='flex flex-col sm:flex-row sm:items-center justify-between gap-2 mt-4'>
              <div>
                <Label namaLabel='Total Pelayanan Tercatat' classname='text-[#94A3B8] font-jakarta text-[12px]' />
                <div className='flex flex-wrap gap-1.5 sm:gap-2 items-baseline'>
                  <Label 
                    namaLabel={isInvalidPeriod ? '-' : dashboardData?.ringkasan.total_pelayanan} 
                    classname='font-jakarta font-extrabold text-[24px] sm:text-[28px] lg:text-[30px]' 
                  />
                  <Label namaLabel='tindakan / pasien' classname='text-[#64748B] font-jakarta text-[12px]' />
                </div>
              </div>
              <div className='sm:text-right'>
                <Label namaLabel='Pelayanan Tertinggi' classname='text-[#94A3B8] font-jakarta font-semibold text-[12px]' />
                <h4 className='font-jakarta text-[#047857] text-[13px] sm:text-[14px] font-bold'>
                  {isInvalidPeriod ? '-' : (topPelayanan?.jenis_tindakan ?? dashboardData?.ringkasan.pelayanan_tertinggi?.jenis_tindakan ?? '-')}
                  {!isInvalidPeriod && topPelayanan && <span> ({topPelayanan.total_pelayanan})</span>}
                </h4>
              </div>
            </div>
            
            <div className='py-4 w-full flex items-center justify-center min-h-[220px] sm:min-h-[250px] overflow-x-auto'>
              {isInvalidPeriod ? (
                <p className='text-center text-gray-500 font-inter text-sm'>
                  Data untuk periode ini tidak tersedia.
                </p>
              ) : dataPelayananTertinggi.length > 0 ? (
                <GrafikPelayanan data={dataPelayananTertinggi} periode={periode} />
              ) : (
                <p className='text-center text-gray-500 py-10'>Belum ada data pelayanan.</p>
              )}
            </div>
          </ContainerDB>
        </div>

      </div>
    </div>
  )
}

export default AdminKetuaDB;