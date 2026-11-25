import React from 'react'
import Label from '../../atoms/Label'
import Button from '../../atoms/Button'
import { Icon } from '@iconify/react'
import Input from '../../atoms/Input'
import type { AkunItem } from '../../../../services/AkunService'
import { useNavigate } from 'react-router-dom'

interface CardDaftarPegawaiProps {
  data: AkunItem[];
  isLoading: boolean;
  searchQuery: string;
  setSearchQuery: (val: string) => void;
  onSearch: (e: React.FormEvent) => void;
}

const CardDaftarPegawai = ({ data, isLoading, searchQuery, setSearchQuery, onSearch }: CardDaftarPegawaiProps) => {
    const navigate = useNavigate();
  return (
    <div className='font-jakarta'>
        <div className='bg-white py-4 rounded-xl border border-[#E2E8F0]'>
            <div className='flex items-center mx-5 gap-3 border-b pb-4 border-[#E2E8F0]'>
                <div className='bg-[#F0FDFA] w-10 h-10 items-center flex justify-center border border-[#99F6E4] rounded-lg'>
                    <Icon icon={'hugeicons:user-group'} className='text-[#0F766E] text-xl' />
                </div>
                <div>
                    <Label namaLabel='Daftar Akun Pegawai' classname='font-bold text-[16px] text-[#1E293B]'/>
                    <Label namaLabel='Daftar akun pegawai yang terdaftar di sistem' classname='text-[12px] text-[#64748B]'/>
                </div>
            </div>

            <form onSubmit={onSearch} className='mx-5 flex gap-3 mt-4'>
                <div className='flex-1'>
                    <Input 
                      placeholder='Cari berdasarkan nama atau NIK...' 
                      classname='text-[13px] text-[#94A3B8] h-[42px]' 
                      icon='ci:search-magnifying-glass'
                      value={searchQuery}
                      onChange={(e) => setSearchQuery(e.target.value)}
                    />
                </div>
                <Button type="submit" namaBtn='Cari' bg='bg-[#14B8A6]' classname='!h-[42px] px-6'/>
            </form>

            <div className='mx-5 mt-6 bg-[#F8FAFC] rounded-t-xl border border-gray-200 px-6 py-4'>
                <div className='grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-4 items-center'>
                    <span className='font-jakarta font-bold text-[14px] text-[#475569]'>No.</span>
                    <span className='font-jakarta font-bold text-[14px] text-[#475569]'>Nama Lengkap</span>
                    <span className='font-jakarta font-bold text-[14px] text-[#475569]'>NIK</span>
                    <span className='font-jakarta font-bold text-[14px] text-[#475569]'>Role</span>
                    <span className='font-jakarta font-bold text-[14px] text-[#475569] text-center'>Aksi</span>
                </div>
            </div>

            <div className='mx-5 rounded-b-xl border-gray-200 overflow-hidden mb-4'>
                {isLoading ? (
                    <div className='flex justify-center items-center p-10 border-x border-b border-gray-200'>
                        <span className='text-[#64748B]'>Memuat data akun...</span>
                    </div>
                ) : data.length > 0 ? (
                    data.map((item, index) => (
                        <div key={item.id_akun} className='border-x border-b border-gray-200 grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-4 items-center px-6 py-3 hover:bg-gray-50'>
                            <span className='font-inter text-[13px] text-[#64748B]'>{index + 1}</span>
                            
                            {/* PERBAIKAN: Gunakan optional chaining (?) */}
                            <span className='font-inter text-[#1E293B] font-semibold text-[13px]'>
                                {item.pegawai?.nama_pegawai || item.nama || '-'}
                            </span>
                            
                            <span className='font-inter font-medium text-[#1E293B] text-[13px]'>{item.nik}</span>
                            <span className='font-inter text-[#475569] text-[13px] capitalize'>
                                {item.role === 'super_admin' ? 'Super Admin' : item.role === 'ketua_remunerasi' ? 'Ketua Remunerasi' : 'Tenaga Medis'}
                            </span>
                            <div className='flex justify-center gap-2'>
                                <Button type="button" namaBtn='Detail' classname='!w-auto px-3 !h-7 !py-0 text-[11px]' bg='bg-[#5C8E9C]' onClick={() => navigate(`/Manajemen-Akun/detail/${item.id_akun}`)}/>
                            </div>
                        </div>
                    ))
                ) : (
                    <div className='flex justify-center items-center p-10 border-x border-b border-gray-200'>
                        <span className='text-[#64748B]'>Tidak ada data akun ditemukan.</span>
                    </div>
                )}
            </div>
        </div>
    </div>
  )
}

export default CardDaftarPegawai