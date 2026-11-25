import React from 'react'
import Label from '../../../atoms/Label'

interface ProfileProps {
    data?: any;
}

const CardProfilDokter = ({data}:ProfileProps) => {
  if (!data) return null;

  const periode = data?.header?.periode || '-'
  const nama = data?.header?.tenaga_medis || data?.identitas_dokter?.nama_dokter || '-'
  const profesi = data?.header?.profesi || data?.identitas_dokter?.profesi || '-'
  const totalDiterima = data?.hasil_akhir?.total_diterima_format || data?.header?.total_diterima_format || '-'

  return (
    <div className='bg-white p-5 rounded-xl border border-[#E2E8F0] font-jakarta'>
        <div className='flex mx-5 justify-between'>
            <div>
                <Label namaLabel='Periode' classname='font-inter text-[12px] text-[#64748B]'/>
                <Label namaLabel={periode} classname='font-bold text-[16px]'/>
            </div>
            <div>
                <Label namaLabel='Tenaga Medis' classname='font-inter text-[12px] text-[#64748B]'/>
                <Label namaLabel={nama} classname='font-bold text-[16px]'/>
            </div>
            <div>
                <Label namaLabel='Profesi' classname='font-inter text-[12px] text-[#64748B]'/>
                <Label namaLabel={profesi} classname='font-bold text-[16px]'/>
            </div>
            <div>
                <Label namaLabel='Total Diterima' classname='font-inter text-[12px] text-[#64748B]'/>
                <Label namaLabel={totalDiterima} classname='font-bold text-[#0F766E]'/>
            </div>
        </div>
    </div>
  )
}

export default CardProfilDokter