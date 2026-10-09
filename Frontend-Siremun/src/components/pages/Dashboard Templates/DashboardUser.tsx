import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { useAuth } from '../../../contexts/AuthContext'
import Label from '../../ui/atoms/Label';
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB';
import { dashboardService, type DashboardUserData } from '../../../services/Dashboard';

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

  return (
    <div className='mx-7'>
      <Navbar/>
      <ContainerDB classname='space-y-2 w-[500px] h-[200px] border justify-center flex flex-col rounded-xl px-8' icon='bi:person-fill' namaLabel='Informasi Pegawai' icon2='healthicons:ui-user-profile-outline'>
        <Label namaLabel={`Nama : ${user?.nama || '-'}`}/>
        <Label namaLabel={`NIP : ${user?.nip || '-'}`}/>
        <Label namaLabel={`No. HP : ${user?.nomor_whatsapp || '-'}`}/>
        <Label namaLabel={`Gmail : ${user?.email || '-'}`}/>
        <Label namaLabel={`Profesi : ${user?.profesi || '-'}`}/>
      </ContainerDB>
      <div className='grid grid-cols-1 md:grid-cols-2 gap-5 mt-5 w-full'>
        <ContainerDB icon='akar-icons:calendar' namaLabel='Detail Tindakan'>
          <div className='mt-5'>
            <Label namaLabel='Capaian Tindakan'/>
            <h2>Ini nanti ada bar (coming soon)</h2>
          </div>
          <div className='border flex justify-between px-3 mt-8 w-85'>
            <div className='space-y-1'>
              <Label namaLabel='Status' classname='font-bold text-[12px]'/>
              <Label namaLabel='Terverifikasi'/>
              <Label namaLabel='Menunggu Verifikasi'/>
              <Label namaLabel='Perlu Perbaikan'/>
            </div>
            <div className='space-y-1'>
              <Label namaLabel='Jumlah' classname='font-bold text-[12px]'/>
              <Label namaLabel={data?.detail_tindakan.status_tindakan.terverifikasi}/>
              <Label namaLabel={data?.detail_tindakan.status_tindakan.menunggu_verifikasi}/>
              <Label namaLabel={data?.detail_tindakan.status_tindakan.perlu_perbaikan}/>
            </div>
          </div>
        </ContainerDB>
        <ContainerDB icon='selfhst:personal-management-system-dark' namaLabel='Rincian Remunerasi'>
          <div className='mt-5'>
            <Label namaLabel='Total Remunerasi' classname='text-[12px]'/>
            <Label namaLabel={data?.rincian_remunerasi.total_remunerasi_format} classname='font-bold text-[16px]'/>
            <Label namaLabel={`Periode ${data?.rincian_remunerasi.periode}`} classname='text-[12px]'/>
            <Label namaLabel='Rincian Remunerasi' classname='my-2 text-[12px]'/>
            <Label namaLabel={`Tunjangan Kinerja Rp.${data?.rincian_remunerasi.komponen.tunjangan_kinerja}`} classname='text-[12px]'/>
            <Label namaLabel={`Tunjangan Kehadiran Rp.${data?.rincian_remunerasi.komponen.tunjangan_kehadiran}`} classname='text-[12px]'/>
            <Label namaLabel={`Tunjangan Jabatan Rp.${data?.rincian_remunerasi.komponen.tunjangan_jabatan}`} classname='text-[12px]'/>
            <Label namaLabel={`Tunjangan Lainnya Rp.${data?.rincian_remunerasi.komponen.tunjangan_lainnya}`} classname='text-[12px]'/>
          </div>
        </ContainerDB>
      </div>
      <div>
        <ContainerDB icon='bi:graph-up' namaLabel='Grafik Kinerja'>
          <h1>sabar</h1>
        </ContainerDB>
      </div>
    </div>
  )
}

export default DashboardUser