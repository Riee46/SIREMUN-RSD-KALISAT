import React, { useEffect, useState } from 'react'
import Label from '../../atoms/Label'
import { Icon } from '@iconify/react'
import { useNavigate, useParams } from 'react-router-dom'
import { AkunService } from '../../../../services/AkunService'
import { pegawaiService } from '../../../../services/PegawaiService'
import Input from '../../atoms/Input'
import Button from '../../atoms/Button'

const CardUbahAkun = () => {
  const { id_akun } = useParams()
  const navigate = useNavigate();
  
  const [isLoading, setIsLoading] = useState(false)
  const [isSaving, setIsSaving] = useState(false)
  const [profesiOptions, setProfesiOptions] = useState<string[]>([])
  
  const [formData, setFormData] = useState({
    nama: '',
    nip: '',
    nik: '',
    profesi: '', 
    role: '',
    email: '',
    no_wa: '',
    pw_lama: '',
    pw_baru: '',
    pw_konfirmasi: ''
  })

  const [errors, setErrors] = useState({
    pw_lama: '',
    pw_baru: '',
    pw_konfirmasi: '',
    global: ''
  })

  const [successMsg, setSuccessMsg] = useState('')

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
    const fetchDetail = async () => {
      if (!id_akun) return;
      setIsLoading(true)
      try {
        const response = await AkunService.getAkunById(id_akun)
        const data = response.data
        setFormData(prev => ({
          ...prev,
          nama: data.nama || '',
          email: data.email || '',
          nip: data.pegawai?.nip || '',
          nik: data.nik || '',
          profesi: data.pegawai?.profesi || '',
          role: data.role || '',
          no_wa: data.no_wa || '',
        }))
      } catch (error) {
        console.error("Gagal mengambil data akun", error)
      } finally {
        setIsLoading(false)
      }
    }
    fetchDetail()
  }, [id_akun])

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target
    setFormData(prev => ({ ...prev, [name]: value }))
    setErrors(prev => ({ ...prev, [name]: '', global: '' }))
    setSuccessMsg('')
  }

  const handleSimpan = async () => {
    if (!id_akun) return;

    let hasError = false;
    let newErrors = { pw_lama: '', pw_baru: '', pw_konfirmasi: '', global: '' };

    if (!formData.pw_lama) {
      newErrors.pw_lama = "Masukkan password lama.";
      hasError = true;
    }

    if (formData.pw_baru || formData.pw_konfirmasi) {
      if (formData.pw_baru !== formData.pw_konfirmasi) {
        newErrors.pw_konfirmasi = "Periksa kembali password anda.";
        newErrors.global = "Password dan konfirmasi password tidak sama";
        hasError = true;
      }

      if (formData.pw_baru && formData.pw_baru.length < 8) {
        newErrors.pw_baru = "Gunakan minimal 8 karakter.";
        hasError = true;
      }
    }

    if (hasError) {
      setErrors(newErrors);
      setSuccessMsg('')
      return;
    }

    setIsSaving(true)
    setErrors({ pw_lama: '', pw_baru: '', pw_konfirmasi: '', global: '' })
    setSuccessMsg('')

    try {
      const payload: any = {
        nama: formData.nama,
        email: formData.email,
        nik: formData.nik,
        role: formData.role,
        no_wa: formData.no_wa,
        profesi: formData.profesi,
        password_lama: formData.pw_lama,
      }

      if (formData.pw_baru) {
        payload.password_baru = formData.pw_baru;
        payload.konfirmasi_password = formData.pw_konfirmasi;
      }

      await AkunService.updateAkun(id_akun, payload)
      
      setSuccessMsg("Akun berhasil diperbarui!")
      setTimeout(() => {
        navigate(`/Manajemen-Akun/detail/${id_akun}`)
      }, 1500)
      
    } catch (error: any) {
      console.error("Gagal menyimpan akun", error)
      
      const backendMessage = error.response?.data?.message || "Gagal menyimpan perubahan akun.";
      if (backendMessage.toLowerCase().includes('password lama') || backendMessage.toLowerCase().includes('kata sandi')) {
        setErrors(prev => ({ ...prev, pw_lama: "Periksa kembali password lama.", global: "Password lama yang Anda masukkan tidak sesuai dengan kata sandi saat ini" }));
      } else {
        setErrors(prev => ({ ...prev, global: backendMessage }));
      }
    } finally {
      setIsSaving(false)
    }
  }

  return (
    <div className='font-jakarta'>
        <div className='bg-white py-5 rounded-xl border border-[#E2E8F0] mt-5'>
            <div className='flex items-center mx-4 md:mx-5 gap-3 border-b pb-5 border-[#E2E8F0]'>
                <div className='w-10 h-10 shrink-0 items-center flex justify-center bg-[#F0FDF9] rounded-lg'>
                    <Icon icon={'coolicons:user-plus-corner'} className='text-[#006A62]'/>
                </div>
                <div className='min-w-0'>
                    <Label namaLabel='Form Ubah Akun' classname='font-bold text-[16px] text-[#1E293B]'/>
                    <Label namaLabel={`Akun: ${formData.nama || 'Memuat...'}`} classname='text-[#64748B] text-[12px] truncate block'/>
                </div>
            </div>
            
            {successMsg && (
                <div className='mx-4 md:mx-5 mt-4 flex items-center gap-2 w-auto bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] px-4 py-3 rounded-lg'>
                    <Icon icon="codicon:pass-filled" className='w-5 h-5 flex-shrink-0' />
                    <span className='text-[13px] font-medium'>{successMsg}</span>
                </div>
            )}

            {errors.global && (
                <div className='mx-4 md:mx-5 mt-4 flex items-center gap-2 w-auto bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg'>
                    <Icon icon="mdi:alert-circle-outline" className='w-5 h-5 flex-shrink-0' />
                    <span className='text-[13px] font-medium'>{errors.global}</span>
                </div>
            )}

            <div className='mx-4 md:mx-5 mt-5 border-b pb-5 border-[#E2E8F0]'>
                <Label namaLabel='Data Pegawai' classname='font-semibold text-[14px]'/>
                <div className='mt-3 grid grid-cols-1 md:grid-cols-2 gap-4'>
                    <div>
                        <Label namaLabel='Nama *' classname='font-medium text-[13px]'/>
                        <Input name="nama" value={formData.nama} onChange={handleChange} classname='border-[#E2E8F0] mt-2 text-[13px]' />
                    </div>
                    <div>
                        <Label namaLabel='NIP *' classname='font-medium text-[13px]'/>
                        <Input name="nip" value={formData.nip} onChange={handleChange} classname='border-[#E2E8F0] mt-2 text-[13px]' />
                    </div>
                    <div>
                        <Label namaLabel='Profesi *' classname='font-medium text-[13px]'/>
                        <select name="profesi" value={formData.profesi} onChange={handleChange} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 mt-2 text-[13px] outline-none focus:border-[#0F766E] bg-white'>
                            <option value="" disabled>Pilih Profesi</option>
                            {profesiOptions.map((item, index) => (
                                <option key={index} value={item}>{item}</option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label namaLabel='Email *' classname='font-medium text-[13px]'/>
                        <Input name="email" value={formData.email} onChange={handleChange} classname='border-[#E2E8F0] mt-2 text-[13px]' />
                    </div>
                    <div>
                        <Label namaLabel='Nomor WhatsApp *' classname='font-medium text-[13px]'/>
                        <Input name="no_wa" value={formData.no_wa} onChange={handleChange} classname='border-[#E2E8F0] mt-2 text-[13px]' />
                    </div>
                    <div>
                        <Label namaLabel='Role Akun *' classname='font-medium text-[13px]'/>
                        <select name="role" value={formData.role} onChange={handleChange} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 mt-2 text-[13px] outline-none focus:border-[#0F766E] bg-white'>
                            <option value="" disabled>Pilih Role</option>
                            <option value="user">Tenaga Medis (User)</option>
                            <option value="ketua_remunerasi">Ketua Remunerasi</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                </div>
            </div>

            <div className='mx-4 md:mx-5 mt-5 border-b pb-5 border-[#E2E8F0]'>
                <Label namaLabel='Keamanan Akun' classname='font-semibold text-[14px] text-[#1E293B]'/>
                <Label namaLabel='Masukkan password lama untuk mengonfirmasi perubahan data akun.' classname='text-[#64748B] text-[12px]'/>
                <div className='grid grid-cols-1 md:grid-cols-3 gap-4 mt-3'>
                    
                    <div className='space-y-2 md:space-y-3'>
                        <Label namaLabel='Password lama *' classname='text-[13px] font-medium text-[#1E293B]'/>
                        <Input 
                            type="password" 
                            icon='ant-design:eye-outlined' 
                            classname={`${errors.pw_lama ? 'border-red-500' : 'border-[#E2E8F0]'}`} 
                            onChange={handleChange} 
                            name='pw_lama' 
                            value={formData.pw_lama}
                        />
                        {errors.pw_lama ? (
                            <Label namaLabel={errors.pw_lama} classname='text-[11px] text-red-500'/>
                        ) : (
                            <Label namaLabel='Wajib diisi untuk konfirmasi.' classname='text-[11px] text-[#64748B]'/>
                        )}
                    </div>

                    <div className='space-y-2 md:space-y-3'>
                        <Label namaLabel='Password baru *' classname='text-[13px] font-medium text-[#1E293B]'/>
                        <Input 
                            type="password" 
                            icon='ant-design:eye-outlined' 
                            classname={`${errors.pw_baru ? 'border-red-500' : 'border-[#E2E8F0]'}`} 
                            onChange={handleChange} 
                            name='pw_baru' 
                            value={formData.pw_baru}
                        />
                        {errors.pw_baru ? (
                            <Label namaLabel={errors.pw_baru} classname='text-[11px] text-red-500'/>
                        ) : (
                            <Label namaLabel='Gunakan 8 karakter.' classname='text-[11px] text-[#64748B]'/>
                        )}
                    </div>

                    <div className='space-y-2 md:space-y-3'>
                        <Label namaLabel='Konfirmasi password *' classname='text-[13px] font-medium text-[#1E293B]'/>
                        <Input 
                            type="password" 
                            icon='ant-design:eye-outlined' 
                            classname={`${errors.pw_konfirmasi ? 'border-red-500' : 'border-[#E2E8F0]'}`} 
                            onChange={handleChange} 
                            name='pw_konfirmasi' 
                            value={formData.pw_konfirmasi}
                        />
                        {errors.pw_konfirmasi ? (
                            <Label namaLabel={errors.pw_konfirmasi} classname='text-[11px] text-red-500'/>
                        ) : (
                            <Label namaLabel='Harus sama dengan password baru.' classname='text-[11px] text-[#64748B]'/>
                        )}
                    </div>

                </div>
            </div>

            <div className='mx-4 md:mx-5 mt-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 md:gap-0'>
                <div>
                    <Label namaLabel='Pastikan data akun sudah sesuai sebelum disimpan.' classname='text-[12px] text-[#64748B]'/>
                </div>
                <div className='flex flex-col-reverse sm:flex-row gap-3'>
                    <Button namaBtn='Batal' bg='bg-white' classname='border-[#E2E8F0] border w-full sm:w-auto justify-center' textColor='text-[#64748B]' onClick={() => navigate(`/Manajemen-Akun/detail/${id_akun}`)}/>
                    <Button 
                      namaBtn={isSaving ? 'Menyimpan...' : 'Simpan'} 
                      icon='ant-design:save-outlined' 
                      bg='bg-[#007A71]' 
                      classname='w-full sm:w-auto justify-center'
                      onClick={handleSimpan} 
                      disabled={isSaving}
                    />
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardUbahAkun