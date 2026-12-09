import React from 'react'
import Label from '../../../atoms/Label'

interface TenagaMedisData {
  id?: number | string;
  id_pegawai?: number | string;
  nama?: string;
  nama_dokter?: string;
  nama_pegawai?: string;
  nik?: string;
  profesi?: string;
  [key: string]: any;
}

interface TenagaMedisProps {
  data?: TenagaMedisData | null;
}

const CardInformasiTenagaMedis = ({data}:TenagaMedisProps) => {
  const namaTampil = data?.nama || data?.nama_dokter || data?.nama_pegawai || '-';

  return (
    <div className='bg-white py-4 font-jakarta mt-5 rounded-xl border border-[#E2E8F0]'>
        <div className='mx-4 sm:mx-5'>
            <Label namaLabel='INFORMASI TENAGA MEDIS' classname='font-semibold text-[11px] sm:text-[12px] text-[#3C4947]'/>
            <div className='grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mt-4 sm:mt-5'>
                <div className='bg-[#F8FAFC] p-3 sm:p-2 rounded-lg min-w-0'>
                    <Label namaLabel='Nama' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={namaTampil} classname='font-semibold text-[13px] sm:text-[14px] text-[#111C2D] break-words'/>
                </div>
                <div className='bg-[#F8FAFC] p-3 sm:p-2 rounded-lg min-w-0'>
                    <Label namaLabel='NIK' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={data?.nik || '-'} classname='font-semibold text-[13px] sm:text-[14px] text-[#111C2D] break-words'/>
                </div>
                <div className='bg-[#F8FAFC] p-3 sm:p-2 rounded-lg min-w-0'>
                    <Label namaLabel='Profesi' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={data?.profesi || '-'} classname='font-semibold text-[13px] sm:text-[14px] text-[#111C2D] break-words'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardInformasiTenagaMedis