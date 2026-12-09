import { Icon } from '@iconify/react'
import React, { useEffect, useState } from 'react'
import Label from '../../atoms/Label'
import { useNavigate, useParams } from 'react-router-dom';
import { AkunService, type AkunItem } from '../../../../services/AkunService';
import Button from '../../atoms/Button';
import DeleteAkunPopUp from '../Popup/DeleteAkunPopUp';

const CardDetailAkun = () => {
  const { id_akun } = useParams();
  const navigate = useNavigate();

  const [akun, setAkun] = useState<AkunItem | null>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')
  
  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false)
  const [isDeleting, setIsDeleting] = useState(false)

  useEffect(() => {
    const fetchDetail = async () => {
      if (!id_akun) return;
      
      setIsLoading(true)
      setErrorMsg('')
      
      try {
        const response = await AkunService.getAkunById(id_akun)
        setAkun(response.data)
      } catch (error: any) {
        console.error("Gagal mengambil detail akun:", error)
        setErrorMsg(error.response?.data?.message || "Gagal memuat data akun.")
      } finally {
        setIsLoading(false)
      }
    }

    fetchDetail()
  }, [id_akun])

  const handleDelete = async () => {
    if (!id_akun) return;

    setIsDeleting(true)
    try {
      await AkunService.deleteAkun(id_akun)
      setIsDeleteModalOpen(false)
      navigate('/Manajemen-Akun')
    } catch (error: any) {
      console.error("Gagal menghapus akun:", error)
      alert(error.response?.data?.message || "Gagal menghapus akun.")
    } finally {
      setIsDeleting(false)
    }
  }

  return (
    <div className='bg-white p-4 sm:p-6 md:p-8 border border-[#F1F5F9] rounded-t-xl font-jakarta'>
        <div>
            <div className='gap-3 border-b pb-4 md:pb-5 border-[#E2E8F0] flex items-center justify-between'>
                <div className='flex items-center gap-3 min-w-0'>
                    <div className='bg-[#F0FDF9] flex items-center justify-center w-10 h-10 shrink-0 border border-[#99F6E4] rounded-lg'>
                        <Icon icon={'basil:user-plus-solid'}/>
                    </div>
                    <div className='min-w-0'>
                        <Label namaLabel='Informasi Akun' classname='font-bold text-[16px] text-[#1E293B]'/>
                        <Label namaLabel='Detail Data Pegawai' classname='text-[12px] text-[#64748B]'/>
                    </div>
                </div>
                
                <div 
                  className='cursor-pointer p-2 hover:bg-red-50 rounded-lg transition-colors shrink-0'
                  onClick={() => setIsDeleteModalOpen(true)}
                >
                    <Icon icon={'akar-icons:trash-can'} className='w-6 h-6 md:w-7 md:h-7 text-[#DC2626]'/>
                </div>
            </div>

            {isLoading ? (
                <div className='flex justify-center items-center p-10'>
                    <span className='text-[#64748B] text-[14px]'>Memuat data akun...</span>
                </div>
            ) : errorMsg ? (
                <div className='flex justify-center items-center p-10'>
                    <span className='text-red-500 text-[14px]'>{errorMsg}</span>
                </div>
            ) : akun ? (
                <>
                    <div className='mt-5'>
                        <Label namaLabel='Data Pegawai' classname='font-semibold text-[14px] text-[#1E293B]'/>
                        <div className='grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 md:mt-5 border-b pb-5 border-[#E2E8F0]'>
                            <div className='space-y-1'>
                                <Label namaLabel='Nama' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.pegawai?.nama_pegawai || akun?.nama || '-'} classname='font-medium text-[#1E293B] text-[14px] break-words'/>
                            </div>
                            <div className='space-y-1'>
                                <Label namaLabel='NIP' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.pegawai?.nip || '-'} classname='font-medium text-[#1E293B] text-[14px] break-all'/>
                            </div>
                            <div className='space-y-1'>
                                <Label namaLabel='Profesi' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.pegawai?.profesi || '-'} classname='font-medium text-[#1E293B] text-[14px]'/>
                            </div>
                            <div className='space-y-1'>
                                <Label namaLabel='Role Akun' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.role} classname='font-medium text-[#006A62] text-[14px]'/>
                            </div>
                        </div>
                    </div>
                    <div className='mt-5'>
                        <Label namaLabel='Kontak Pegawai' classname='font-semibold text-[14px] text-[#1E293B]'/>
                        <div className='grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4 md:mt-5 border-b pb-5 border-[#E2E8F0]'>
                            <div className='space-y-1'>
                                <Label namaLabel='Email' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.email} classname='font-medium text-[#1E293B] text-[14px] break-all'/>
                            </div>
                            <div className='space-y-1'>
                                <Label namaLabel='Nomor WhatsApp' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel={akun?.no_wa} classname='font-medium text-[#1E293B] text-[14px]'/>
                            </div>
                        </div>
                    </div>
                    <div className='mt-5'>
                        <Label namaLabel='Keamanan Akun' classname='font-semibold text-[14px] text-[#1E293B]'/>
                        <div className='mt-4 md:mt-5 border-b pb-5 border-[#E2E8F0]'>
                            <div className='space-y-1'>
                                <Label namaLabel='Password' classname='text-[12px] text-[#64748B]'/>
                                <Label namaLabel='*****' classname='font-medium text-[#1E293B] text-[14px]'/>
                                <Label namaLabel='Password disamarkan untuk menjaga keamanan akun.' classname='text-[12px] text-[#64748B]'/>
                            </div>
                        </div>
                    </div>
                </>
            ) : (
                <div className='flex justify-center items-center p-10'>
                    <span className='text-[#64748B] text-[14px]'>Data akun tidak ditemukan.</span>
                </div>
            )}

            <div className='mt-5 flex flex-col-reverse sm:flex-row justify-between gap-3 sm:gap-0'>
                <Button namaBtn='Kembali' bg='bg-white' classname='border border-[#E2E8F0] w-full sm:w-auto justify-center' textColor='text-[#64748B]' onClick={() => navigate('/Manajemen-Akun')}/>
                <Button namaBtn='Ubah' bg='bg-[#007A71]' classname='w-full sm:w-auto justify-center' onClick={() => navigate(`/Ubah-akun/${id_akun}`)}/>
            </div>
        </div>

        <DeleteAkunPopUp 
          isOpen={isDeleteModalOpen}
          onClose={() => setIsDeleteModalOpen(false)}
          onConfirm={handleDelete}
          isLoading={isDeleting}
        />
    </div>
  )
}

export default CardDetailAkun