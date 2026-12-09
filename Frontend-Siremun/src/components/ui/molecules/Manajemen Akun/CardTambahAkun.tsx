import { Icon } from '@iconify/react'
import React, { useState } from 'react'
import Label from '../../atoms/Label'
import Input from '../../atoms/Input'
import Button from '../../atoms/Button'
import { useNavigate } from 'react-router-dom'
import { AkunService, type CreateAkunPayload } from '../../../../services/AkunService'

const CardTambahAkun = () => {
  const navigate = useNavigate();

  const [isSaving, setIsSaving] = useState(false)
  const [successMsg, setSuccessMsg] = useState('')
  const [errorMsg, setErrorMsg] = useState('')

  const [formData, setFormData] = useState({
    nama: '',
    nik: '',
    nip:'',
    profesi: '',
    email: '',
    no_wa: '',
    role: '',
    password: '',
    konfirmasi_password: ''
  })

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target
    setFormData(prev => ({ ...prev, [name]: value }))
    setErrorMsg('')
    setSuccessMsg('')
  }

  const handleSimpan = async () => {
    if (!formData.nama || !formData.nik || !formData.email || !formData.role || !formData.password) {
      setErrorMsg("Mohon lengkapi semua kolom yang bertanda *.")
      return
    }

    if (formData.password !== formData.konfirmasi_password) {
      setErrorMsg("Password dan Konfirmasi Password tidak cocok.")
      return
    }

    if (formData.password.length < 8) {
      setErrorMsg("Password minimal 8 karakter.")
      return
    }

    setIsSaving(true)
    setErrorMsg('')
    setSuccessMsg('')

    try {
      const payload: CreateAkunPayload = {
        nama: formData.nama,
        nik: formData.nik,
        email: formData.email,
        profesi: formData.profesi,
        role: formData.role,
        no_wa: formData.no_wa,
        password: formData.password,
        id_pegawai: '',
        nip: formData.nip,
      }

      await AkunService.createAkun(payload)
      
      setSuccessMsg("Akun berhasil ditambahkan!")
      
      setTimeout(() => {
        navigate('/Manajemen-Akun')
      }, 1500)
      
    } catch (error: any) {
      console.error("Gagal menambah akun", error)
      setErrorMsg(error.response?.data?.message || "Gagal menambahkan akun. Silakan coba lagi.")
    } finally {
      setIsSaving(false)
    }
  }

  return (
    <div className='font-jakarta bg-white py-5 rounded-xl border border-[#E2E8F0]'>
        <div className='flex items-center gap-3 mx-4 md:mx-5 border-b border-[#E2E8F0] pb-5'>
            <div className='bg-[#F0FDF9] w-10 h-10 shrink-0 flex items-center justify-center border border-[#99F6E4] rounded-lg'>
                <Icon icon={'coolicons:user-plus-corner'}/>
            </div>
            <div>
                <Label namaLabel='Form Tambah Akun' classname='font-bold text-[16px] text-[#1E293B]'/>
                <Label namaLabel='Lengkapi informasi berikut. Kolom bertanda * wajib diisi.' classname='text-[12px] text-[#64748B]'/>
            </div>
        </div>
        
        {successMsg && (
            <div className='mx-4 md:mx-5 mt-4 flex items-center gap-2 w-auto bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] px-4 py-3 rounded-lg'>
                <Icon icon="codicon:pass-filled" className='w-5 h-5 flex-shrink-0' />
                <span className='text-[13px] font-medium'>{successMsg}</span>
            </div>
        )}
        
        {errorMsg && (
            <div className='mx-4 md:mx-5 mt-4 flex items-center gap-2 w-auto bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg'>
                <Icon icon="mdi:alert-circle-outline" className='w-5 h-5 flex-shrink-0' />
                <span className='text-[13px] font-medium'>{errorMsg}</span>
            </div>
        )}

        <div className='mx-4 md:mx-5 mt-5 border-b pb-5 border-[#E2E8F0]'>
            <Label namaLabel='Data Pegawai' classname='font-semibold text-[14px]'/>
            <div className='grid grid-cols-1 md:grid-cols-2 gap-4 mt-2'>
                <div className='space-y-2'>
                    <Label namaLabel='Nama *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      name="nama" 
                      value={formData.nama} 
                      onChange={handleChange} 
                      classname='border-[#E2E8F0]' 
                      placeholder='Masukkan nama lengkap'
                    />
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='NIK *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      name="nik" 
                      value={formData.nik} 
                      onChange={handleChange} 
                      classname='border-[#E2E8F0]' 
                      placeholder='Masukkan NIK pegawai'
                    />
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='NIP' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      name="nip" 
                      value={formData.nip} 
                      onChange={handleChange} 
                      classname='border-[#E2E8F0]' 
                      placeholder='Masukkan NIP pegawai'
                    />
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='Profesi *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <select 
                      name="profesi" 
                      value={formData.profesi} 
                      onChange={handleChange} 
                      className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#64748B]'
                    >
                        <option value="" disabled>Pilih Profesi</option>
                        <option value="Dokter Umum">Dokter Umum</option>
                        <option value="Dokter Spesialis">Dokter Spesialis</option>
                        <option value="Perawat">Perawat</option>
                        <option value="Bidan">Bidan</option>
                        <option value="Apoteker">Apoteker</option>
                        <option value="Pranata Komputer">Pranata Komputer</option>
                    </select>
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='Email *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      name="email" 
                      value={formData.email} 
                      onChange={handleChange} 
                      classname='border-[#E2E8F0]' 
                      placeholder='contoh@rsudkali.go.id'
                    />
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='Nomor WhatsApp *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      name="no_wa" 
                      value={formData.no_wa} 
                      onChange={handleChange} 
                      classname='border-[#E2E8F0]' 
                      placeholder='Contoh: 089522680771'
                    />
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='Role Akun *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <select 
                      name="role" 
                      value={formData.role} 
                      onChange={handleChange} 
                      className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#64748B]'
                    >
                        <option value="" disabled>Pilih Role Akun</option>
                        <option value="user">Tenaga Medis (User)</option>
                        <option value="ketua_remunerasi">Ketua Remunerasi</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
            </div>
        </div>
        <div className='mx-4 md:mx-5 mt-5 border-b pb-5 border-[#E2E8F0]'>
            <Label namaLabel='Keamanan Akun' classname='font-semibold text-[14px] text-[#1E293B]'/>
            <Label namaLabel='Buat password awal untuk digunakan pegawai saat login.' classname='text-[#64748B] text-[12px]'/>
            <div className='grid grid-cols-1 md:grid-cols-2 gap-4 mt-2'>
                <div className='space-y-2'>
                    <Label namaLabel='Password *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      type="password"
                      name="password"
                      value={formData.password}
                      onChange={handleChange}
                      placeholder='Masukkan Password' 
                      classname='border-[#E2E8F0]' 
                      icon='akar-icons:eye-open'
                    />
                    <Label namaLabel='Gunakan 8 karakter.' classname='text-[11px] text-[#64748B]'/>
                </div>
                <div className='space-y-2'>
                    <Label namaLabel='Konfirmasi Password *' classname='font-medium text-[13px] text-[#1E293B]'/>
                    <Input 
                      type="password"
                      name="konfirmasi_password"
                      value={formData.konfirmasi_password}
                      onChange={handleChange}
                      placeholder='Ulangi Password' 
                      classname='border-[#E2E8F0]' 
                      icon='akar-icons:eye-open'
                    />
                    <Label namaLabel='Harus sama dengan password di sebelah kiri.' classname='text-[11px] text-[#64748B]'/>
                </div>
            </div>
        </div>
        <div className='mx-4 md:mx-5 mt-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 md:gap-0'>
            <Label namaLabel='Pastikan data akun sudah sesuai sebelum disimpan.' classname='text-[#64748B] text-[12px]'/>
            <div className='flex flex-col-reverse sm:flex-row gap-3'>
                <Button namaBtn='Batal' bg='bg-white' classname='border-[#E2E8F0] border w-full sm:w-auto justify-center' textColor='text-[#64748B]' onClick={() => navigate('/Manajemen-Akun')}/>
                <Button 
                  namaBtn={isSaving ? 'Menyimpan...' : 'Simpan Akun'} 
                  icon='ant-design:save-outlined' 
                  bg='bg-[#007A71]' 
                  classname='w-full sm:w-auto justify-center'
                  onClick={handleSimpan}
                  disabled={isSaving}
                />
            </div>
        </div>
    </div>
  )
}

export default CardTambahAkun