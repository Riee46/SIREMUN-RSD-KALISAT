import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { useAuth } from '../../../contexts/AuthContext'
import Label from '../../ui/atoms/Label';
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB';
import { dashboardService, type DashboardUserData } from '../../../services/Dashboard';
import { Icon } from '@iconify/react';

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
    <div className='mx-7'>
      <Navbar />
      <ContainerDB
        classname='w-[850px] rounded-2xl border border-gray-200 shadow-sm mt-5'
        icon='bi:person-fill'
        namaLabel='Informasi Pegawai'
        icon2='healthicons:ui-user-profile-outline'
      >
        <div className='flex items-center gap-8'>
          <div className='flex-1 bg-gray-50 rounded-2xl px-6 py-5 border border-gray-200'>
            <div className='flex flex-col gap-3 text-[13px]'>
              <div className='flex items-center gap-3'>
                <span className='w-[80px] text-gray-500 font-medium flex-shrink-0'>Nama</span>
                <span className='text-gray-300'>:</span>
                <span className='text-gray-800 font-semibold flex-1 truncate'>
                  {user?.nama || '-'}
                </span>
              </div>

              <div className='flex items-center gap-3'>
                <span className='w-[80px] text-gray-500 font-medium flex-shrink-0'>NIP</span>
                <span className='text-gray-300'>:</span>
                <span className='text-gray-800 font-semibold flex-1 truncate'>
                  {user?.nip || '-'}
                </span>
              </div>

              <div className='flex items-center gap-3'>
                <span className='w-[80px] text-gray-500 font-medium flex-shrink-0'>No. HP</span>
                <span className='text-gray-300'>:</span>
                <span className='text-gray-800 font-semibold flex-1 truncate'>
                  {user?.nomor_whatsapp || '-'}
                </span>
              </div>

              <div className='flex items-center gap-3'>
                <span className='w-[80px] text-gray-500 font-medium flex-shrink-0'>Gmail</span>
                <span className='text-gray-300'>:</span>
                <span className='text-gray-800 font-semibold flex-1 truncate'>
                  {user?.email || '-'}
                </span>
              </div>

              <div className='flex items-center gap-3'>
                <span className='w-[80px] text-gray-500 font-medium flex-shrink-0'>Profesi</span>
                <span className='text-gray-300'>:</span>
                <span className='text-gray-800 font-semibold flex-1 truncate'>
                  {user?.profesi || '-'}
                </span>
              </div>
            </div>
          </div>
        </div>
      </ContainerDB>

      <div className='grid grid-cols-1 md:grid-cols-2 gap-5 mt-5 w-full'>
        <ContainerDB icon='akar-icons:calendar' namaLabel='Detail Tindakan'>
          <div className='mt-5'>
            <div className='flex items-center justify-between'>
              <Label namaLabel='Capaian Tindakan' classname='text-[13px] font-semibold' />
              <Label
                namaLabel={`${data?.detail_tindakan.persentase_capaian ?? 0}%`}
                classname='text-[13px] font-bold text-[#16B5A8]'
              />
            </div>

            <div className='w-full bg-gray-200 rounded-full h-3 mt-2 overflow-hidden'>
              <div
                className='h-3 rounded-full bg-gradient-to-r from-[#16B5A8] to-[#0D5C4D] transition-all duration-500'
                style={{ width: `${data?.detail_tindakan.persentase_capaian ?? 0}%`}}
              />
            </div>

            <div className='mt-6 border rounded-xl overflow-hidden'>
              <div className='grid grid-cols-2 bg-[#16B5A8] text-white text-[12px] font-semibold'>
                <div className='px-4 py-2'>Status</div>
                <div className='px-4 py-2 text-center'>Jumlah</div>
              </div>

              <div className='grid grid-cols-2 text-[13px] border-b'>
                <div className='px-4 py-2'>Terverifikasi</div>
                <div className='px-4 py-2 text-center font-semibold'>
                  {data?.detail_tindakan.status_tindakan.terverifikasi ?? 0}
                </div>
              </div>

              <div className='grid grid-cols-2 text-[13px] border-b'>
                <div className='px-4 py-2'>Menunggu Verifikasi</div>
                <div className='px-4 py-2 text-center font-semibold'>
                  {data?.detail_tindakan.status_tindakan.menunggu_verifikasi ?? 0}
                </div>
              </div>

              <div className='grid grid-cols-2 text-[13px]'>
                <div className='px-4 py-2'>Perlu Perbaikan</div>
                <div className='px-4 py-2 text-center font-semibold'>
                  {data?.detail_tindakan.status_tindakan.perlu_perbaikan ?? 0}
                </div>
              </div>
            </div>
            <div className='pt-3'>
               <Label namaLabel={`Total tindakan periode ${data?.rincian_remunerasi.periode} : ${totalTindakan}`}/>
            </div>
          </div>
        </ContainerDB>

        <ContainerDB icon='selfhst:personal-management-system-dark' namaLabel='Rincian Remunerasi'>
          <div className='mt-5'>

            <div className='bg-gradient-to-br from-[#16B5A8]/10 to-[#0D5C4D]/10
                            border border-[#16B5A8]/30 rounded-xl px-4 py-3'>
              <Label namaLabel='Total Remunerasi' classname='text-[11px] uppercase tracking-wide text-gray-500' />
              <Label
                namaLabel={data?.rincian_remunerasi.total_remunerasi_format ?? 'Rp. 0'}
                classname='font-bold text-[20px] text-[#0D5C4D] mt-1'
              />
              <Label
                namaLabel={`Periode ${data?.rincian_remunerasi.periode ?? '-'}`}
                classname='text-[11px] text-gray-500 mt-1'
              />
            </div>

            <Label
              namaLabel='Rincian Remunerasi'
              classname='my-3 text-[12px] font-semibold text-gray-700'
            />

            <div className='flex flex-col gap-2 text-[12px]'>

              <div className='flex items-end'>
                <span className='flex-shrink-0 text-gray-600'>Tunjangan Kinerja</span>
                <span className='flex-1 border-b border-dotted border-gray-400 mx-1 mb-1' />
                <span className='flex-shrink-0 font-semibold text-gray-800'>
                  Rp.{data?.rincian_remunerasi.komponen.tunjangan_kinerja ?? 0}
                </span>
              </div>

              <div className='flex items-end'>
                <span className='flex-shrink-0 text-gray-600'>Tunjangan Kehadiran</span>
                <span className='flex-1 border-b border-dotted border-gray-400 mx-1 mb-1' />
                <span className='flex-shrink-0 font-semibold text-gray-800'>
                  Rp.{data?.rincian_remunerasi.komponen.tunjangan_kehadiran ?? 0}
                </span>
              </div>

              <div className='flex items-end'>
                <span className='flex-shrink-0 text-gray-600'>Tunjangan Jabatan</span>
                <span className='flex-1 border-b border-dotted border-gray-400 mx-1 mb-1' />
                <span className='flex-shrink-0 font-semibold text-gray-800'>
                  Rp.{data?.rincian_remunerasi.komponen.tunjangan_jabatan ?? 0}
                </span>
              </div>

              <div className='flex items-end'>
                <span className='flex-shrink-0 text-gray-600'>Tunjangan Lainnya</span>
                <span className='flex-1 border-b border-dotted border-gray-400 mx-1 mb-1' />
                <span className='flex-shrink-0 font-semibold text-gray-800'>
                  Rp.{data?.rincian_remunerasi.komponen.tunjangan_lainnya ?? 0}
                </span>
              </div>

            </div>

          </div>
        </ContainerDB>

      </div>
    </div>
  )
}

export default DashboardUser