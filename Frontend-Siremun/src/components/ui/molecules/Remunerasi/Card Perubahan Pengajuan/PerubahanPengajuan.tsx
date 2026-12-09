import React, { useEffect, useState } from 'react'
import { DataRemunerasi, type ResponseStatusRemunerasi } from '../../../../../services/RemunerasiService'
import TabelDataRemun from '../Tabel Status/Tabel';
import { useAuth } from '../../../../../contexts/AuthContext';
import Button from '../../../atoms/Button';
import { Icon } from '@iconify/react';

interface PerubahanPEngajuanProps { 
  onDetail?: (item: any) => void; 
  filterStatus?: string;
  onCancel?: () => void;
  onRefreshParent?: () => void;
}

const PerubahanPengajuan = ({ onDetail, filterStatus, onCancel, onRefreshParent }: PerubahanPEngajuanProps) => {
  const { user } = useAuth()
  const [data, setData] = useState<ResponseStatusRemunerasi | null>(null)
  const [isLoading, setIsLoading] = useState(true)
  const [isVerifyingAll, setIsVerifyingAll] = useState(false)
  const [successMsg, setSuccessMsg] = useState('')
  const [errorMsg, setErrorMsg] = useState('')

  const fetchData = async () => {
    setIsLoading(true)
    try {
        const result = await DataRemunerasi.getAllRemunerasi()
        setData(result)
    } catch (error) {
        console.error('Gagal Mengambil Data')
    } finally {
        setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchData()
  }, [])

  const handleVerifikasiSemua = async () => {
    if (!data?.periode?.id_periode) return;

    const countMenunggu = data?.ringkasan_status?.menunggu_verifikasi ?? 0;
    if (countMenunggu === 0) {
      alert("Tidak ada data yang menunggu verifikasi saat ini.");
      return;
    }

    if (!window.confirm(`Apakah Anda yakin ingin memverifikasi sekaligus seluruh (${countMenunggu}) data remunerasi yang berstatus Menunggu Verifikasi?`)) {
      return;
    }

    setIsVerifyingAll(true);
    setErrorMsg('');
    try {
      const res = await DataRemunerasi.verifikasiSemua({
        id_periode: data.periode.id_periode,
        catatan: 'Diverifikasi sekaligus oleh Ketua Remunerasi'
      });
      setSuccessMsg(res.message || 'Seluruh data remunerasi berhasil diverifikasi!');
      await fetchData();
      if (onRefreshParent) onRefreshParent();
      setTimeout(() => setSuccessMsg(''), 4000);
    } catch (err: any) {
      setErrorMsg(err.response?.data?.message || 'Gagal melakukan verifikasi massal');
    } finally {
      setIsVerifyingAll(false);
    }
  };

  return (
    <div>
      {successMsg && (
        <div className='mb-4 p-4 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center gap-3'>
          <Icon icon={'codicon:pass-filled'} className='text-xl shrink-0'/>
          <span className='font-jakarta font-semibold text-[13px]'>{successMsg}</span>
        </div>
      )}

      {errorMsg && (
        <div className='mb-4 p-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] flex items-center gap-3'>
          <Icon icon={'mdi:alert-circle-outline'} className='text-xl shrink-0'/>
          <span className='font-jakarta text-[13px]'>{errorMsg}</span>
        </div>
      )}

      {user?.role === 'ketua_remunerasi' && (
        <div className='flex justify-end mb-4'>
          <Button 
            namaBtn={isVerifyingAll ? 'Memverifikasi...' : 'Verifikasi Semua Pengajuan'} 
            icon='akar-icons:check-box' 
            bg={isVerifyingAll ? 'bg-gray-400' : 'bg-[#16B5A8]'} 
            classname='w-full sm:!w-auto px-5 justify-center'
            onClick={handleVerifikasiSemua}
            disabled={isVerifyingAll || (data?.ringkasan_status?.menunggu_verifikasi ?? 0) === 0}
          />
        </div>
      )}

      <div className='font-jakarta bg-white py-5 rounded-xl border border-[#E2E8F0]'>
          <TabelDataRemun 
            data={data?.daftar_status || []} 
            isLoading={isLoading} 
            onDetail={onDetail} 
            defaultFilter={filterStatus}
            userRole={user?.role}
          />
      </div>
      {user?.role !== 'ketua_remunerasi' && (
        <div className='mt-4'>
          <Button namaBtn='Kembali' bg='bg-white' classname='border border-[#16B5A8] w-full sm:w-auto justify-center' textColor='text-[#16B5A8]' onClick={onCancel}/>
        </div>
      )}
    </div>
  )
}
export default PerubahanPengajuan