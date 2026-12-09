import React, { useEffect, useState } from 'react'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import { useAuth } from '../../../../contexts/AuthContext'
import ContainerDB from '../../../ui/molecules/ContainerDB/ContainerDB';
import { dashboardService, type DashboardUserData } from '../../../../services/Dashboard';
import DisplayBox from '../../../ui/molecules/Display Box/DisplayBox';
import WelcomeCardUser from '../../../ui/molecules/Card Welcome/WelcomeCardUser';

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
    <div className='mx-3 sm:mx-7 bg-[#F8FAFC] pb-10 min-w-0'>
      <Navbar />
      <WelcomeCardUser icon='andrsrxn:stethoscope' nama={user?.nama} profesi={user?.profesi} NIK={`${user?.nik}`} />
      <ContainerDB showTautan={false} namaLabel='INFORMASI PEGAWAI'>
        <div className='grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mt-3 sm:mt-[16px]'>
          <DisplayBox namaLabel='NAMA' data={user?.nama} />
          <DisplayBox namaLabel='NIP' data={user?.nip} />
          <DisplayBox namaLabel='NOMOR WHATSAPP' data={user?.nomor_whatsapp} />
          <DisplayBox namaLabel='EMAIL' data={user?.email} />
          <DisplayBox namaLabel='NIK' data={user?.nik} />
          <DisplayBox namaLabel='PROFESI' data={user?.profesi} />
        </div>
      </ContainerDB>
      <div className='grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 mt-5 sm:mt-6'>
        <div className='bg-white rounded-xl shadow-sm border border-gray-100 border-t-[6px] border-t-[#066C41] p-4 sm:p-6 flex flex-col justify-between min-h-[190px] sm:min-h-[220px]'>
          <div>
            <h4 className='font-inter text-[12px] sm:text-[13px] font-bold text-[#1E293B] tracking-wide uppercase'>
              RINCIAN REMUNERASI
            </h4>
            <h5 className='font-inter text-[11px] sm:text-[12px] font-bold text-gray-700 mt-4 sm:mt-6'>
              TOTAL REMUNERASI
            </h5>
            <h2 className='font-jakarta font-extrabold text-[28px] sm:text-[38px] text-[#0F172A] mt-1 leading-tight break-words'>
              {data?.rincian_remunerasi.total_remunerasi_format || 'Rp 0'}
            </h2>
            <p className='font-inter text-[#64748B] text-[13px] sm:text-[14px] mt-1'>
              Periode {data?.rincian_remunerasi.periode || '-'}
            </p>
          </div>
          <div className='flex justify-end mt-5 sm:mt-6'>
            <a href='/rincian-remunerasi' className='text-[#007A53] font-jakarta font-semibold italic text-[13px] sm:text-[14px] hover:underline'>
              Rincian Remunerasi &gt;
            </a>
          </div>
        </div>
        <div className='bg-white rounded-xl shadow-sm border border-gray-100 border-t-[6px] border-t-[#16B5A8] p-4 sm:p-6 flex flex-col justify-between min-h-[190px] sm:min-h-[220px]'>
          <div>
            <h4 className='font-inter text-[12px] sm:text-[13px] font-bold text-[#1E293B] tracking-wide uppercase'>
              DETAIL TINDAKAN
            </h4>
            <h5 className='font-inter text-[11px] sm:text-[12px] font-bold text-gray-700 mt-4 sm:mt-6'>
              TOTAL TINDAKAN
            </h5>
            <h2 className='font-jakarta font-extrabold text-[28px] sm:text-[38px] text-[#0F172A] mt-1 leading-tight break-words'>
              {data?.detail_tindakan.total_tindakan || 0} <span className='text-[18px] sm:text-[24px]'>Tindakan</span>
            </h2>
            <p className='font-inter text-[#64748B] text-[13px] sm:text-[14px] mt-1'>
              Periode {data?.rincian_remunerasi.periode || '-'}
            </p>
          </div>
          <div className='flex justify-end mt-5 sm:mt-6'>
            <a href='/detail-tindakan' className='text-[#007A53] font-jakarta font-semibold italic text-[13px] sm:text-[14px] hover:underline'>
              Rincian Tindakan &gt;
            </a>
          </div>
        </div>
      </div>
    </div>
  )
}

export default DashboardUser