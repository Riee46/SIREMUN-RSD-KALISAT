import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { useAuth } from '../../../contexts/AuthContext'
import Label from '../../ui/atoms/Label';
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB';
import { dashboardService, type DashboardUserData } from '../../../services/Dashboard';
import { Icon } from '@iconify/react';
import DisplayBox from '../../ui/molecules/Display Box/DisplayBox';
import WelcomeCardUser from '../../ui/molecules/Card Welcome/WelcomeCardUser';

const DashboardUser = () => {
  const [data, setData] = useState<DashboardUserData | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string>('');

  const { user } = useAuth();

  useEffect(() => {
    const fetchDashboard = async () => {
      try {
        setLoading(true);
        const result = await dashboardService.getUserDashboard();
        setData(result);
      } catch (err: any) {
        setError(err.response?.data?.message || 'Gagal memuat data dashboard');
      } finally {
        setLoading(false);
      }
    };
    fetchDashboard();
  }, []);

  if (loading) {
    return <div className="p-8 text-center text-gray-600">Memuat data dashboard...</div>;
  }

  if (error) {
    return <div className="p-8 text-center text-red-600">{error}</div>;
  }

  const totalTindakan =
  data?.detail_tindakan.totalTindakan ??
  ((data?.detail_tindakan.status_tindakan.terverifikasi ?? 0) +
   (data?.detail_tindakan.status_tindakan.menunggu_verifikasi ?? 0) +
   (data?.detail_tindakan.status_tindakan.perlu_perbaikan ?? 0));

  return (
    <div className='mx-7 bg-[#F8FAFC]'>
      <Navbar />
      <WelcomeCardUser icon='andrsrxn:stethoscope' nama={user?.nama} profesi={user?.profesi} NIK={` NIK ${user?.nip}`}/>
      <ContainerDB showTautan={false} namaLabel='INFORMASI PEGAWAI'>
        <div className='grid grid-cols-2 grid-rows-3 gap-4 mt-[16px]'>
          <DisplayBox namaLabel='NAMA' data={user?.nama}/>
          <DisplayBox namaLabel='NIP' data={user?.nip}/>
          <DisplayBox namaLabel='NOMOR WHATSAPP' data={user?.nomor_whatsapp}/>
          <DisplayBox namaLabel='EMAIL' data={user?.email}/>
          <DisplayBox namaLabel='NIK' data='-'/>
          <DisplayBox namaLabel='PROFESI' data={user?.profesi}/>
        </div>
      </ContainerDB>
      <div className='flex justify-between gap-4'>
        <ContainerDB namaLabel='RINCIAN REMUNERASI' namaTautan='Rincian Remunerasi >'>
          <h4 className='font-inter text-[12px] font-bold'>TOTAL REMUNERASI</h4>
          <Label namaLabel={data?.rincian_remunerasi.total_remunerasi_format} classname='font-jakarta font-bold text-[32px] '/>
          <Label namaLabel={`Periode ${data?.rincian_remunerasi.periode}`} classname='font-inter text-[#3C4947] text-[12px]'/>
        </ContainerDB>
        <ContainerDB namaLabel='DETAIL TINDAKAN' namaTautan='Rincian Tindakan >'>
          <h4 className='font-inter text-[12px] font-bold'>TOTAL TINDAKAN</h4>
          <Label namaLabel={`${totalTindakan} Tindakan`} classname='font-jakarta font-bold text-[32px]'/>
          <Label namaLabel={`Periode ${data?.rincian_remunerasi.periode}`} classname='font-inter text-[#3C4947] text-[12px]'/>
        </ContainerDB>
      </div>
      </div>
  )
}

export default DashboardUser