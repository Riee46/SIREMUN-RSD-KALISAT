import React, { useEffect, useMemo, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import CardDaftarPegawai from '../../ui/molecules/Manajemen Akun/CardDaftarPegawai'
import { AkunService, type AkunItem } from '../../../services/AkunService'
import { useNavigate } from 'react-router-dom'

const ITEMS_PER_PAGE = 10

const ManajemenAkun = () => {
  const [akunList, setAkunList] = useState<AkunItem[]>([])
  const [isLoading, setIsLoading] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')
  const [appliedQuery, setAppliedQuery] = useState('')
  const [currentPage, setCurrentPage] = useState(1)
  const navigate = useNavigate()

  const fetchAkun = async () => {
    setIsLoading(true)
    try {
      const response = await AkunService.getAllAkun()
      setAkunList(Array.isArray(response?.data) ? response.data : [])
    } catch (error) {
      console.error('Gagal mengambil data akun:', error)
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchAkun()
  }, [])

  const handleSearchChange = (val: string) => {
    setSearchQuery(val)
    if (val.trim() === '') {
      setAppliedQuery('')
      setCurrentPage(1)
    }
  }

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
    setAppliedQuery(searchQuery.trim())
    setCurrentPage(1)
  }

  const handleResetSearch = () => {
    setSearchQuery('')
    setAppliedQuery('')
    setCurrentPage(1)
  }

  const filteredAkun = useMemo(() => {
    const keyword = appliedQuery.toLowerCase()
    if (!keyword) return akunList

    return akunList.filter((item: any) => {
      const nama = String(
        item?.pegawai?.nama_pegawai || item?.nama || ''
      ).toLowerCase()
      const nik = String(item?.nik || item?.pegawai?.nik || '').toLowerCase()
      return nama.includes(keyword) || nik.includes(keyword)
    })
  }, [akunList, appliedQuery])

  const totalPages = Math.max(1, Math.ceil(filteredAkun.length / ITEMS_PER_PAGE))
  const safePage = Math.min(currentPage, totalPages)

  const paginatedAkun = useMemo(() => {
    const startIndex = (safePage - 1) * ITEMS_PER_PAGE
    return filteredAkun.slice(startIndex, startIndex + ITEMS_PER_PAGE)
  }, [filteredAkun, safePage])

  return (
    <div className='mx-4 md:mx-7 pb-8 font-jakarta'>
      <Navbar />
      <div className='flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mt-4 md:mt-5'>
        <div>
          <Label
            namaLabel='Manajemen Akun'
            classname='font-bold text-[20px] md:text-[24px] text-[#0F172A]'
          />
          <Label
            namaLabel='Lihat informasi dan kelola hak akses akun pegawai yang terdaftar.'
            classname='text-[13px] md:text-[14px] text-[#64748B]'
          />
        </div>
        <div className='w-full sm:w-auto'>
          <Button
            namaBtn='Tambah Akun'
            icon='akar-icons:plus'
            bg='bg-[#007A71]'
            classname='w-full sm:w-auto justify-center'
            onClick={() => navigate('/Tambah-akun')}
          />
        </div>
      </div>
      <div className='mt-5'>
        <CardDaftarPegawai
          data={paginatedAkun}
          isLoading={isLoading}
          searchQuery={searchQuery}
          setSearchQuery={handleSearchChange}
          onSearch={handleSearch}
          onResetSearch={handleResetSearch}
          currentPage={safePage}
          totalPages={totalPages}
          totalData={filteredAkun.length}
          pageSize={ITEMS_PER_PAGE}
          onPageChange={setCurrentPage}
        />
      </div>
    </div>
  )
}

export default ManajemenAkun