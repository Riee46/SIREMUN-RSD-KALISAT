import React from 'react'
import Label from '../../../atoms/Label'
import { Icon } from '@iconify/react'
import Tautan from '../../../atoms/Tautan'

interface CardLaporanPerPeriodeProps {
  dataLaporan: any[];
  tahunAktif?: string;
  onDetailClick: (id_periode: number) => void;
}

const CardLaporanPerPeriode = ({ dataLaporan = [], tahunAktif = '2026', onDetailClick }: CardLaporanPerPeriodeProps) => {
  if (dataLaporan.length === 0) {
    return (
      <div className='font-jakarta bg-white rounded-xl mt-5 border border-[#E2E8F0] p-10 text-center'>
        <Label namaLabel='Tidak ada data laporan untuk periode ini.' classname='text-[#64748B]'/>
      </div>
    )
  }

  return (
    <div className='font-jakarta bg-white rounded-xl mt-5 border border-[#E2E8F0]'>
        <div className='mx-5 py-5'>
            <div className='flex justify-between items-center'>
                <div>
                    <Label namaLabel='Laporan per periode' classname='font-bold text-[16px] text-[#0F172A]'/>
                    <Label namaLabel={`Tahun ${tahunAktif} · ${dataLaporan.length} periode tersedia`} classname='text-[12px] text-[#64748B]'/>
                </div>
                <div className='text-[#007F75] flex items-center gap-2 bg-[#E7F7F5] px-4 py-2 rounded-lg border border-[#99F6E4]'>
                    <Icon icon={'clarity:date-line'} className='text-lg'/>
                    <Label namaLabel={tahunAktif} classname='font-semibold text-[13px]'/>
                </div>
            </div>
        </div>

        <div className='w-full overflow-x-auto'>
            <table className='w-full text-left border-collapse'>
                <thead>
                    <tr className='bg-[#F8FAFC] border-y border-[#E2E8F0] text-[11px] font-bold text-[#475569] uppercase'>
                        <th className='px-6 py-4 w-16'>No</th>
                        <th className='px-6 py-4'>Bulan</th>
                        <th className='px-6 py-4'>Tahun</th>
                        <th className='px-6 py-4'>Tenaga Medis</th>
                        <th className='px-6 py-4'>Total Remunerasi</th>
                        <th className='px-6 py-4 text-center'>Aksi</th>
                    </tr>
                </thead>
                <tbody className='text-[13px] text-[#1E293B]'>
                    {dataLaporan.map((item, index) => (
                        <tr key={index} className='border-b border-[#E2E8F0] hover:bg-[#F8FAFC] transition-colors'>
                            <td className='px-6 py-4 text-[#64748B]'>{index + 1}</td>
                            <td className='px-6 py-4 font-semibold'>{item.nama_periode || item.bulan}</td>
                            <td className='px-6 py-4 text-[#64748B]'>{tahunAktif}</td>
                            <td className='px-6 py-4'>{item.tenaga_medis || '-'}</td>
                            <td className='px-6 py-4 font-semibold text-[#0F766E]'>{item.total_remunerasi_format || 'Rp 0'}</td>
                            <td className='px-6 py-4 text-center'>
                                <Tautan 
                                  namaTautan='Lihat Detail >' 
                                  classname='font-semibold text-[12px] text-[#007F75] cursor-pointer' 
                                  onClick={() => onDetailClick(item.id_periode)} 
                                />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    </div>
  )
}

export default CardLaporanPerPeriode