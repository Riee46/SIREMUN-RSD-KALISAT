import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import { Icon } from '@iconify/react'
import CardDaftarPegawai from '../../ui/molecules/Manajemen Akun/CardDaftarPegawai'
import { AkunService, type AkunItem } from '../../../services/AkunService'
import { useNavigate } from 'react-router-dom'

const ManajemenAkun = () => {
    const [akunList, setAkunList] = useState<AkunItem[]>([])
  const [isLoading, setIsLoading] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')
  const navigate= useNavigate();

  const fetchAkun = async () => {
    setIsLoading(true)
    try {
      const response = await AkunService.getAllAkun()
      setAkunList(response.data)
    } catch (error) {
      console.error("Gagal mengambil data akun:", error)
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchAkun()
  }, [])

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
  }

  return (
    <div className='mx-7 font-jakarta'>
        <Navbar/>
        <div className='flex items-center justify-between mt-5'>
            <div>
                <Label namaLabel='Manajemen Akun' classname='font-bold text-[24px] text-[#0F172A]'/>
                <Label namaLabel='Lihat informasi dan kelola hak akses akun pegawai yang terdaftar.' classname='text-[14px] text-[#64748B]'/>
            </div>
            <div>
                <Button namaBtn = 'Tambah Akun' icon='akar-icons:plus' bg='bg-[#007A71]' onClick={() => navigate('/Tambah-akun')}/>
            </div>
        </div>
        <div className='mt-5'>
            <CardDaftarPegawai data={akunList} isLoading={isLoading} searchQuery={searchQuery} setSearchQuery={setSearchQuery} onSearch={handleSearch}/>
        </div>
    </div>
  )
}

export default ManajemenAkun