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
  return (
    <div className='bg-white py-4 font-jakarta mt-5 rounded-xl border border-[#E2E8F0]'>
        <div className='mx-5'>
            <Label namaLabel='INFORMASI TENAGA MEDIS' classname='font-semibold text-[12px] text-[#3C4947]'/>
            <div className='flex grid grid-cols-3 grid-rows-1 gap-4 mt-5'>
                <div className='bg-[#F8FAFC] p-2 rounded-lg'>
                    <Label namaLabel='Nama' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={data?.nama} classname='font-semibold text-[14px] text-[#111C2D]'/>
                </div>
                <div className='bg-[#F8FAFC] p-2 rounded-lg'>
                    <Label namaLabel='NIK' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={data?.nik} classname='font-semibold text-[14px] text-[#111C2D]'/>
                </div>
                <div className='bg-[#F8FAFC] p-2 rounded-lg'>
                    <Label namaLabel='Profesi' classname='text-[11px] text-[#3C4947] font-medium'/>
                    <Label namaLabel={data?.profesi} classname='font-semibold text-[14px] text-[#111C2D]'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardInformasiTenagaMedis