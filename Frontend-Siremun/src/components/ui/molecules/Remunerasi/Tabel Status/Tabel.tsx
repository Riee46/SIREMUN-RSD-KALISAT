import React, { useState, useEffect } from 'react'
import { Icon } from '@iconify/react'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button'
import Formfield from '../../FormField/Formfield'

interface TablePerubahanProps { 
  data: any[]; 
  isLoading: boolean; 
  onDetail?: (item: any) => void; 
  defaultFilter?: string; 
  userRole?: string;
}

const TabelDataRemun = ({ data, isLoading, onDetail, defaultFilter = 'Semua', userRole }: TablePerubahanProps) => {
  const [search, setSearch] = useState('')
  const [filterStatus, setFilterStatus] = useState(defaultFilter)

  useEffect(() => {
    setFilterStatus(defaultFilter)
  }, [defaultFilter])

  const filteredData = (data || []).filter((item: any) => {
    const keyword = search.toLowerCase()
    const matchSearch = item.nama_pegawai?.toLowerCase().includes(keyword) || item.nip?.toLowerCase().includes(keyword)
    const status = item.status_verifikasi || 'belum_diajukan'
    const matchStatus = filterStatus === 'Semua' ? true : status.toLowerCase() === filterStatus.toLowerCase()
    return matchSearch && matchStatus
  })

  return (
    <div className='font-jakarta min-w-0'>
      <div className='flex flex-col sm:flex-row sm:justify-between gap-3 mx-4 sm:mx-5 mb-4 sm:mb-5 sm:items-center min-w-0'>
        <div className='w-full sm:w-[400px] min-w-0'>
          <Formfield placeholder='Cari nama dokter atau NIK' value={search} onChange={(e) => setSearch(e.target.value)} icon='akar-icons:search' classname='text-[#6C7A77] border-[#E2E8F0] w-full' bg='bg-[#F0F3FF]' />
        </div>
        <div className='w-full sm:w-auto min-w-0'>
          <select value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)} className='w-full sm:w-auto border border-[#E2E8F0] text-[#475569] text-[12px] sm:text-[13px] rounded-lg px-3.5 sm:px-4 py-2 outline-none cursor-pointer bg-white'>
            <option value="Semua">Riwayat Perubahan ({data.length})</option>
            <option value="belum_diajukan">Belum Diajukan</option>
            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
            <option value="terverifikasi">Terverifikasi</option>
          </select>
        </div>
      </div>

      <div className='w-full overflow-x-auto'>
        <div className='min-w-[780px]'>
          <div className='bg-[#F0F3FF] grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr_1fr] items-center px-4 sm:px-6 py-3.5 sm:py-4 text-center font-semibold text-[11px] text-[#3C4947]'>
            <span>NO</span><span>NAMA TENAGA MEDIS</span><span>NIK / NIP</span><span>PROFESI</span><span>STATUS</span><span>AKSI</span>
          </div>
          {isLoading ? (
            <div className='flex flex-col justify-center items-center py-16 sm:py-20 gap-3 sm:gap-4'>
              <Icon icon={'svg-spinners:ring-resolver'} className='text-[#16B5A8] w-9 h-9 sm:w-10 sm:h-10' />
              <Label namaLabel='Memuat Data Remunerasi...' classname='text-[#64748B] text-[13px] sm:text-[14px] font-medium animate-pulse' />
            </div>
          ) : filteredData.length > 0 ? (
            filteredData.map((item, index) => {
              const status = item.status_verifikasi || 'belum_diajukan';
              let badgeClass = 'bg-gray-100 text-gray-500 border border-gray-200';
              if (status === 'terverifikasi') {
                badgeClass = 'bg-[#16B5A8] text-white border border-[#16B5A8]';
              } else if (status === 'menunggu_verifikasi') {
                badgeClass = 'bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]';
              } else if (status === 'belum_diajukan') {
                badgeClass = 'bg-[#FEF3C7] text-[#D97706] border border-[#FDE68A]';
              }

              return (
                <div key={item.id_pegawai || index} className='grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr_1fr] items-center px-4 sm:px-6 py-3.5 sm:py-4 border-b border-[#E2E8F0] hover:bg-gray-50'>
                  <div className='flex justify-center whitespace-nowrap'>
                    <Label namaLabel={String(index + 1)} classname='text-[12px] text-[#6C7A77] font-medium' />
                  </div>
                  <div className='flex justify-center min-w-0'>
                    <Label namaLabel={item.nama_pegawai || '-'} classname='font-semibold text-[12px] text-[#111C2D] break-words text-center' />
                  </div>
                  <div className='flex justify-center whitespace-nowrap'>
                    <Label namaLabel={item.nip || '-'} classname='text-[13px] sm:text-[14px] text-[#111C2D]' />
                  </div>
                  <div className='flex justify-center min-w-0'>
                    <Label namaLabel={item.profesi || '-'} classname='break-words text-center' />
                  </div>
                  <div className='flex justify-center whitespace-nowrap'>
                    {item.status_verifikasi ? (
                      <span className={`px-2.5 py-1 rounded-md text-[10px] sm:text-[11px] font-bold capitalize whitespace-nowrap ${badgeClass}`}>
                        {status.replace(/_/g, ' ')}
                      </span>
                    ) : (
                      <span className='px-2.5 py-1 rounded-md text-[10px] sm:text-[11px] font-bold bg-gray-100 text-gray-500 whitespace-nowrap'>Tidak Ada Data</span>
                    )}
                  </div>
                  <div className='flex justify-center shrink-0'>
                    <Button namaBtn='Detail' icon='akar-icons:eye' onClick={() => onDetail && onDetail(item)} bg='bg-[#16B5A8]' classname='!w-auto px-3 sm:px-4 !h-8 !py-0 text-[11px] rounded-lg whitespace-nowrap' />
                  </div>
                </div>
              )
            })
          ) : (
            <div className='flex flex-col justify-center items-center py-16 sm:py-20 gap-2.5 sm:gap-3 px-4 text-center'>
              <Icon icon={'ph:folder-open-duotone'} className='text-[#94A3B8] w-14 h-14 sm:w-16 sm:h-16' />
              <Label namaLabel='Data tidak ditemukan' classname='text-[#0F172A] text-[15px] sm:text-[16px] font-semibold' />
              <Label namaLabel='Coba sesuaikan kata kunci pencarian atau filter Anda.' classname='text-[#64748B] text-[12px] sm:text-[13px]' />
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
export default TabelDataRemun