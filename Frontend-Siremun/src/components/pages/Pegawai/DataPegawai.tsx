import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import { Icon } from '@iconify/react'
import Button from '../../ui/atoms/Button'
import Formfield from '../../ui/molecules/FormField/Formfield'
import { pegawaiService, type PegawaiItem } from '../../../services/PegawaiService'

interface DataPegawaiProps {
  onDetailClick: (pegawai: PegawaiItem) => void;
  onRiwayatClick: (pegawai: PegawaiItem) => void;
}

const DataPegawai = ({ onDetailClick, onRiwayatClick }: DataPegawaiProps) => {
  const [pegawaiList, setPegawaiList] = useState<PegawaiItem[]>([])
  const [isLoading, setIsLoading] = useState(true)
  const [search, setSearch] = useState('')
  const [searchQuery, setSearchQuery] = useState('')
  
  const [profesi, setProfesi] = useState('')
  const [profesiQuery, setProfesiQuery] = useState('')
  const [profesiOptions, setProfesiOptions] = useState<string[]>([])

  const [page, setPage] = useState(1)
  const [totalPages, setTotalPages] = useState(1)
  const [totalData, setTotalData] = useState(0)

  useEffect(() => {
    const fetchProfesi = async () => {
      try {
        const list = await pegawaiService.getProfesiList()
        setProfesiOptions(list)
      } catch (error) {
        console.error("Gagal mengambil daftar profesi", error)
      }
    }
    fetchProfesi()
  }, [])

  useEffect(() => {
    const fetchData = async () => {
      setIsLoading(true)
      try {
        const result = await pegawaiService.getPegawaiList({ 
          search: searchQuery,
          profesi: profesiQuery,
          page: page 
        })
        setPegawaiList(result.data)
        setTotalPages(result.last_page)
        setTotalData(result.total)
      } catch (error) {
        console.error("Gagal mengambil data pegawai", error)
      } finally {
        setIsLoading(false)
      }
    }

    fetchData()
  }, [searchQuery, profesiQuery, page])

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
    setPage(1) 
    setSearchQuery(search)
    setProfesiQuery(profesi)
  }

  return (
    <div className='mx-7'>
      <Navbar />
      <div className='my-5'>
        <Label namaLabel='Data Pegawai' classname='font-jakarta font-bold text-[24px] text-[#0F172A]' />
        <Label namaLabel='Informasi data pegawai Sistem Informasi Remunerasi RSD Kalisat.' classname='font-inter text-[14px] text-[#64748B]' />
      </div>
      
      <div className='bg-white rounded-xl'>
        <div className='mx-5 py-5'>
          <div className='flex gap-4 border-b border-[#F1F5F9] pb-5'>
            <div className='bg-[#99F6E480] w-10 h-10 items-center flex justify-center rounded-xl text-[#0F766E]'>
              <Icon icon={'bx:group'} className='w-5 h-5' />
            </div>
            <div>
              <Label namaLabel='Daftar Pegawai' classname='text-[#1E293B] font-jakarta font-bold text-[16px]' />
              <Label namaLabel='Informasi data pegawai RSD Kalisat Jember' classname='font-inter text-[12px] text-[#64748B]' />
            </div>
          </div>

          <form onSubmit={handleSearch} className='flex flex-col md:flex-row gap-3 pt-4'>
            <div className='flex-1'>
              <Formfield 
                classname='border-[#E2E8F0] w-full' 
                placeholder='Cari berdasarkan nama atau NIK...' 
                icon='akar-icons:search' 
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>
            <div className='w-full md:w-[250px]'>
              <select
                value={profesi}
                onChange={(e) => setProfesi(e.target.value)}
                className='w-full border border-[#E2E8F0] rounded-[10px] p-4 bg-white text-sm font-inter leading-none focus:outline-none text-[#64748B]'
              >
                <option value="">Semua Profesi</option>
                {profesiOptions.map((item, index) => (
                  <option key={index} value={item}>{item}</option>
                ))}
              </select>
            </div>
            <Button 
              type='submit' 
              namaBtn='Cari' 
              classname='!w-auto px-6 rounded-lg' 
              bg='bg-[#14B8A6]' 
            />
          </form>

          <div className='w-full bg-[#F8FAFC] rounded-t-xl border border-gray-200 px-6 py-4 mt-5'>
            <div className='grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-4 items-center'>
              <span className='font-jakarta font-bold text-[14px] text-[#475569]'>No.</span>
              <span className='font-jakarta font-bold text-[14px] text-[#475569]'>Nama Lengkap</span>
              <span className='font-jakarta font-bold text-[14px] text-[#475569]'>NIK</span>
              <span className='font-jakarta font-bold text-[14px] text-[#475569]'>Profesi</span>
              <span className='font-jakarta font-bold text-[14px] text-[#475569] text-center'>Aksi</span>
            </div>
          </div>
          
          <div className='rounded-b-xl border-gray-200 overflow-hidden'>
            {isLoading ? (
              <div className='flex justify-center items-center h-[100px]'>
                <p className='text-gray-500 text-sm'>Memuat data...</p>
              </div>
            ) : pegawaiList.length > 0 ? (
              pegawaiList.map((item, index) => (
                <div key={item.id_pegawai} className=''>
                  <div className='border-x border-b border-gray-200 grid grid-cols-[50px_2fr_1.5fr_1.5fr_1.5fr] gap-4 items-center px-6 py-3 last hover:bg-gray-50'>
                    <span className='font-inter text-[13px] text-[#64748B]'>
                      {(page - 1) * 10 + index + 1}
                    </span>
                    <span className='font-inter text-[#1E293B] font-semibold text-[13px]'>{item.nama_pegawai}</span>
                    <span className='font-inter font-medium text-[#1E293B] text-[13px]'>{item.nik}</span>
                    <span className='font-inter text-[#475569] text-[13px]'>{item.profesi}</span>
                    <div className='flex justify-center gap-2'>
                      <Button type="button" onClick={() => onDetailClick(item)} namaBtn='Detail' classname='!w-auto px-3 !h-7 !py-0 text-[11px]' bg='bg-[#5C8E9C]'/>
                      <Button type="button" onClick={() => onRiwayatClick(item)} namaBtn='Riwayat Remunerasi' classname='!w-auto px-3 !h-7 !py-0 text-[11px]' bg='bg-[#B96791]'/>
                    </div>
                  </div>
                </div>
              ))
            ) : (
              <div className='flex flex-col justify-center items-center h-[100px] text-gray-400 border-x border-b border-gray-200'>
                <p className='text-sm'>Data pegawai tidak ditemukan.</p>
              </div>
            )}
          </div>

          {!isLoading && pegawaiList.length > 0 && (
            <div className='flex items-center justify-between mt-5 pt-4 border-t border-[#F1F5F9]'>
              <span className='text-[13px] font-inter text-[#64748B]'>
                Menampilkan <strong className='text-[#0F172A]'>{pegawaiList.length}</strong> dari <strong className='text-[#0F172A]'>{totalData}</strong> data
              </span>
              
              <div className='flex items-center gap-2'>
                <Button
                  type='button'
                  namaBtn='Sebelumnya'
                  onClick={() => setPage((prev) => Math.max(prev - 1, 1))}
                  disabled={page === 1}
                  bg='bg-white'
                  textColor='text-[#475569]'
                  classname='!w-auto px-4 !h-8 !py-0 text-[12px] border border-[#E2E8F0] disabled:opacity-50'
                />
                <div className='flex items-center justify-center px-3'>
                  <span className='text-[13px] font-medium text-[#0F172A]'>
                    {page} / {totalPages}
                  </span>
                </div>
                <Button
                  type='button'
                  namaBtn='Selanjutnya'
                  onClick={() => setPage((prev) => Math.min(prev + 1, totalPages))}
                  disabled={page === totalPages}
                  bg='bg-white'
                  textColor='text-[#475569]'
                  classname='!w-auto px-4 !h-8 !py-0 text-[12px] border border-[#E2E8F0] disabled:opacity-50'
                />
              </div>
            </div>
          )}

        </div>
      </div>
    </div>
  )
}

export default DataPegawai