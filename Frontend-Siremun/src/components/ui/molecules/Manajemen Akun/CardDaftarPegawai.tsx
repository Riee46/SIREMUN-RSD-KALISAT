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
  onResetSearch?: () => void;
  currentPage?: number;
  totalPages?: number;
  totalData?: number;
  pageSize?: number;
  onPageChange?: (page: number) => void;
}

const CardDaftarPegawai = ({
  data,
  isLoading,
  searchQuery,
  setSearchQuery,
  onSearch,
  onResetSearch,
  currentPage = 1,
  totalPages = 1,
  totalData,
  pageSize = 10,
  onPageChange,
}: CardDaftarPegawaiProps) => {
  const navigate = useNavigate()
  const totalItems = totalData ?? data.length

  const formatRole = (role?: string) => {
    if (role === 'super_admin') return 'Super Admin'
    if (role === 'ketua_remunerasi') return 'Ketua Remunerasi'
    return 'Tenaga Medis'
  }

  const handleClear = () => {
    setSearchQuery('')
    if (onResetSearch) {
      onResetSearch()
    }
  }

  return (
    <div className='font-jakarta'>
      <div className='bg-white py-4 rounded-xl border border-[#E2E8F0]'>
        <div className='flex items-center mx-4 md:mx-5 gap-3 border-b pb-4 border-[#E2E8F0]'>
          <div className='bg-[#F0FDFA] w-10 h-10 shrink-0 items-center flex justify-center border border-[#99F6E4] rounded-lg'>
            <Icon icon={'hugeicons:user-group'} className='text-[#0F766E] text-xl' />
          </div>
          <div>
            <Label
              namaLabel='Daftar Akun Pegawai'
              classname='font-bold text-[16px] text-[#1E293B]'
            />
            <Label
              namaLabel='Daftar akun pegawai yang terdaftar di sistem'
              classname='text-[12px] text-[#64748B]'
            />
          </div>
        </div>

        <form
          onSubmit={onSearch}
          className='mx-4 md:mx-5 flex flex-col sm:flex-row gap-2.5 sm:gap-3 mt-4'
        >
          <div className='relative flex-1'>
            <Input
              placeholder='Cari berdasarkan nama atau NIK...'
              classname='text-[13px] text-[#1E293B] placeholder:text-[#94A3B8] h-[42px] pr-9'
              icon='ci:search-magnifying-glass'
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
            />
            {searchQuery && (
              <button
                type='button'
                onClick={handleClear}
                aria-label='Hapus pencarian'
                className='absolute right-3 top-1/2 -translate-y-1/2 text-[#94A3B8] hover:text-[#475569]'
              >
                <Icon icon='mdi:close-circle' className='text-base' />
              </button>
            )}
          </div>
          <Button
            type='submit'
            namaBtn='Cari'
            bg='bg-[#14B8A6]'
            classname='!h-[42px] px-6 w-full sm:w-auto justify-center'
          />
        </form>

        <div className='hidden md:block mx-5 mt-6 bg-[#F8FAFC] rounded-t-xl border border-gray-200 px-6 py-4'>
          <div className='grid md:grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-4 items-center'>
            <span className='font-jakarta font-bold text-[14px] text-[#475569]'>
              No.
            </span>
            <span className='font-jakarta font-bold text-[14px] text-[#475569]'>
              Nama Lengkap
            </span>
            <span className='font-jakarta font-bold text-[14px] text-[#475569]'>
              NIK
            </span>
            <span className='font-jakarta font-bold text-[14px] text-[#475569]'>
              Role
            </span>
            <span className='font-jakarta font-bold text-[14px] text-[#475569] text-center'>
              Aksi
            </span>
          </div>
        </div>

        <div className='mx-4 md:mx-5 mt-4 md:mt-0 rounded-b-xl border-gray-200 overflow-hidden mb-4'>
          {isLoading ? (
            <div className='flex justify-center items-center p-10 border md:border-x-0 md:border-t-0 border-gray-200 rounded-xl md:rounded-none'>
              <span className='text-[#64748B]'>Memuat data akun...</span>
            </div>
          ) : data.length > 0 ? (
            data.map((item, index) => {
              const rowNumber = (currentPage - 1) * pageSize + index + 1
              const namaPegawai = item.pegawai?.nama_pegawai || item.nama || '-'
              const roleLabel = formatRole(item.role)

              return (
                <div
                  key={item.id_akun}
                  className='border md:border-x md:border-t-0 border-gray-200 rounded-xl md:rounded-none mb-3 md:mb-0 flex flex-col md:grid md:grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-2.5 md:gap-4 items-start md:items-center px-4 md:px-6 py-3.5 md:py-3 hover:bg-gray-50 bg-white'
                >
                  <div className='flex md:hidden w-full items-start justify-between gap-2'>
                    <div>
                      <span className='text-[11px] font-semibold text-[#64748B]'>
                        #{rowNumber} • NIK: {item.nik}
                      </span>
                      <h4 className='font-inter text-[#1E293B] font-semibold text-[14px] mt-0.5'>
                        {namaPegawai}
                      </h4>
                      <p className='font-inter text-[#475569] text-[12px] mt-0.5 capitalize'>
                        {roleLabel}
                      </p>
                    </div>
                    <Button
                      type='button'
                      namaBtn='Detail'
                      classname='!w-auto px-3 !h-7 !py-0 text-[11px] shrink-0'
                      bg='bg-[#5C8E9C]'
                      onClick={() => navigate(`/Manajemen-Akun/detail/${item.id_akun}`)}
                    />
                  </div>

                  <span className='hidden md:inline font-inter text-[13px] text-[#64748B]'>
                    {rowNumber}
                  </span>
                  <span className='hidden md:inline font-inter text-[#1E293B] font-semibold text-[13px]'>
                    {namaPegawai}
                  </span>
                  <span className='hidden md:inline font-inter font-medium text-[#1E293B] text-[13px]'>
                    {item.nik}
                  </span>
                  <span className='hidden md:inline font-inter text-[#475569] text-[13px] capitalize'>
                    {roleLabel}
                  </span>
                  <div className='hidden md:flex justify-center gap-2'>
                    <Button
                      type='button'
                      namaBtn='Detail'
                      classname='!w-auto px-3 !h-7 !py-0 text-[11px]'
                      bg='bg-[#5C8E9C]'
                      onClick={() => navigate(`/Manajemen-Akun/detail/${item.id_akun}`)}
                    />
                  </div>
                </div>
              )
            })
          ) : (
            <div className='flex justify-center items-center p-10 border md:border-x-0 md:border-t-0 border-gray-200 rounded-xl md:rounded-none'>
              <span className='text-[#64748B]'>Tidak ada data akun ditemukan.</span>
            </div>
          )}
        </div>

        {!isLoading && totalItems > 0 && (
          <div className='mx-4 md:mx-5 flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[#F1F5F9]'>
            <span className='text-[13px] font-inter text-[#64748B]'>
              Menampilkan <strong className='text-[#0F172A]'>{data.length}</strong> dari <strong className='text-[#0F172A]'>{totalItems}</strong> data
            </span>

            <div className='flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end'>
              <Button
                type='button'
                namaBtn='Sebelumnya'
                onClick={() => onPageChange?.(Math.max(currentPage - 1, 1))}
                disabled={currentPage <= 1}
                bg='bg-white'
                textColor='text-[#475569]'
                classname='!w-auto px-3 md:px-4 !h-8 !py-0 text-[12px] border border-[#E2E8F0] disabled:opacity-50'
              />
              <div className='flex items-center justify-center px-2 md:px-3'>
                <span className='text-[13px] font-medium text-[#0F172A]'>
                  {currentPage} / {totalPages}
                </span>
              </div>
              <Button
                type='button'
                namaBtn='Selanjutnya'
                onClick={() => onPageChange?.(Math.min(currentPage + 1, totalPages))}
                disabled={currentPage >= totalPages}
                bg='bg-white'
                textColor='text-[#475569]'
                classname='!w-auto px-3 md:px-4 !h-8 !py-0 text-[12px] border border-[#E2E8F0] disabled:opacity-50'
              />
            </div>
          </div>
        )}
      </div>
    </div>
  )
}

export default CardDaftarPegawai