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
    <div className='font-jakarta'>
      <div className='flex flex-col md:flex-row justify-between mx-4 md:mx-5 mb-5 items-stretch md:items-center gap-3 md:gap-0'>
        <div className='w-full md:w-[400px]'>
          <Formfield placeholder='Cari nama dokter atau NIK' value={search} onChange={(e) => setSearch(e.target.value)} icon='akar-icons:search' classname='text-[#6C7A77] border-[#E2E8F0]' bg='bg-[#F0F3FF]' />
        </div>
        <div className='w-full md:w-auto'>
          <select value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)} className='w-full md:w-auto border border-[#E2E8F0] text-[#475569] text-[13px] rounded-lg px-4 py-2 outline-none cursor-pointer bg-white'>
            <option value="Semua">Riwayat Perubahan ({data.length})</option>
            <option value="belum_diajukan">Belum Diajukan</option>
            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
            <option value="terverifikasi">Terverifikasi</option>
          </select>
        </div>
      </div>

      {/* Header Tabel: Desktop/Tablet */}
      <div className='hidden md:grid bg-[#F0F3FF] md:grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr_1fr] items-center px-6 py-4 text-center font-semibold text-[11px] text-[#3C4947]'>
        <span>NO</span>
        <span>NAMA TENAGA MEDIS</span>
        <span>NIK / NIP</span>
        <span>PROFESI</span>
        <span>STATUS</span>
        <span>AKSI</span>
      </div>

      {isLoading ? (
        <div className='flex flex-col justify-center items-center py-20 gap-4'>
          <Icon icon={'svg-spinners:ring-resolver'} className='text-[#16B5A8] w-10 h-10' />
          <Label namaLabel='Memuat Data Remunerasi...' classname='text-[#64748B] text-[14px] font-medium animate-pulse' />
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

          const statusBadge = item.status_verifikasi ? (
            <span className={`px-2.5 py-1 rounded-md text-[11px] font-bold capitalize ${badgeClass}`}>
              {status.replace(/_/g, ' ')}
            </span>
          ) : (
            <span className='px-2.5 py-1 rounded-md text-[11px] font-bold bg-gray-100 text-gray-500'>Tidak Ada Data</span>
          );

          return (
            <div 
              key={item.id_pegawai || index} 
              className='flex flex-col md:grid md:grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr_1fr] gap-3 md:gap-0 items-start md:items-center mx-4 md:mx-0 mb-3 md:mb-0 px-4 md:px-6 py-4 rounded-xl md:rounded-none border md:border-x-0 md:border-t-0 border-[#E2E8F0] hover:bg-gray-50 bg-white'
            >
              {/* Tampilan Mobile (Card) */}
              <div className='flex md:hidden w-full items-start justify-between gap-2'>
                <div>
                  <span className='text-[11px] font-semibold text-[#64748B]'>#{index + 1} • {item.nip || '-'}</span>
                  <h4 className='font-bold text-[14px] text-[#111C2D] mt-0.5'>{item.nama_pegawai || '-'}</h4>
                  <p className='text-[12px] text-[#475569] mt-0.5'>{item.profesi || '-'}</p>
                </div>
                {statusBadge}
              </div>

              <div className='flex md:hidden w-full justify-end pt-2 border-t border-[#F1F5F9]'>
                <Button namaBtn='Detail' icon='akar-icons:eye' onClick={() => onDetail && onDetail(item)} bg='bg-[#16B5A8]' classname='!w-auto px-4 !h-8 !py-0 text-[11px] rounded-lg' />
              </div>

              {/* Tampilan Desktop (Grid Row) */}
              <div className='hidden md:flex justify-center'>
                <Label namaLabel={String(index + 1)} classname='text-[12px] text-[#6C7A77] font-medium' />
              </div>
              <div className='hidden md:flex justify-center'>
                <Label namaLabel={item.nama_pegawai || '-'} classname='font-semibold text-[12px] text-[#111C2D]' />
              </div>
              <div className='hidden md:flex justify-center'>
                <Label namaLabel={item.nip || '-'} classname='text-[14px] text-[#111C2D]' />
              </div>
              <div className='hidden md:flex justify-center'>
                <Label namaLabel={item.profesi || '-'} />
              </div>
              <div className='hidden md:flex justify-center'>
                {statusBadge}
              </div>
              <div className='hidden md:flex justify-center'>
                <Button namaBtn='Detail' icon='akar-icons:eye' onClick={() => onDetail && onDetail(item)} bg='bg-[#16B5A8]' classname='!w-auto px-4 !h-8 !py-0 text-[11px] rounded-lg' />
              </div>
            </div>
          )
        })
      ) : (
        <div className='flex flex-col justify-center items-center py-20 gap-3'>
          <Icon icon={'ph:folder-open-duotone'} className='text-[#94A3B8] w-16 h-16' />
          <Label namaLabel='Data tidak ditemukan' classname='text-[#0F172A] text-[16px] font-semibold' />
          <Label namaLabel='Coba sesuaikan kata kunci pencarian atau filter Anda.' classname='text-[#64748B] text-[13px]' />
        </div>
      )}
    </div>
  )
}
export default TabelDataRemun