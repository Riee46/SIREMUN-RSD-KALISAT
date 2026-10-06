import React, { useEffect, useState } from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label'
import { useAuth } from '../../../../contexts/AuthContext'
import ProfileBox2 from '../../atoms/ProfileBox/ProfileBox2'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'

const ContainerUbahProfile = () => {
    const { user } = useAuth();

    const [email, setEmail] = useState('');
    const [nomorWhatsapp, setNomorWhatsapp] = useState('');
    const [passwordLama, setPasswordLama] = useState('');
    const [passwordBaru, setPasswordBaru] = useState('');
    const [konfirmasiPassword, setKonfirmasiPassword] = useState('');

    useEffect(() => {
        if (user) {
            setEmail(user.email || '');
            setNomorWhatsapp(user.nomor_whatsapp || '');
        }
    }, [user]);

  return (
    <div>
        <div className='my-5'>
          <h1 className='font-bold text-[26px]'>Ubah Profil</h1>
          <h4 className='text-[11px] text-[#5D6665]'>Perbarui informasi kontak dan password akun Anda.</h4>
        </div>

        {/* Kotak Utama */}
        <div className='bg-[#EE9BD9] rounded-2xl p-6'>
            <div className='flex flex-col lg:flex-row gap-8'>
                <div className='w-full lg:w-1/2 pr-0 lg:pr-8 lg:border-r border-[#d482bf]'>
                    <div className='flex gap-3 items-center'>
                        <Icon icon={"bi:lock"} className='w-5 h-5'/>
                        <Label namaLabel="Informasi Read-only" classname='font-semibold text-base'/>
                    </div>
                    <Label namaLabel="Data kepegawaian berikut tidak dapat diubah pada halaman ini." classname='text-[11px] text-[#5D6665] mt-1 mb-4'/>
                    
                    <div className='space-y-3'>
                        <ProfileBox2 namaLabel='Nama' dataLabel={user?.nama}/>
                        <ProfileBox2 namaLabel='NIP' dataLabel={user?.nip}/>
                        <ProfileBox2 namaLabel='Jabatan / Profesi' dataLabel={user?.jabatan}/>
                        <ProfileBox2 namaLabel='Role Akun' dataLabel={user?.role}/>
                    </div>
                </div>
                <div className='w-full lg:w-1/2 flex flex-col justify-between'>
                    <div>
                        <div className='flex gap-3 items-center mb-4'>
                            <Icon icon={"keyline-icons:square-pen-fill"} className='w-5 h-5'/>
                            <Label namaLabel="Informasi yang Dapat Diubah" classname='font-semibold text-base'/>
                        </div>
                        <div className='grid grid-cols-1 md:grid-cols-2 gap-4'>
                            <Formfield 
                                namaLabel='Email' 
                                value={email} 
                                onChange={(e) => setEmail(e.target.value)} 
                            />
                            <Formfield 
                                namaLabel='Password Baru' 
                                type='password' 
                                value={passwordBaru} 
                                onChange={(e) => setPasswordBaru(e.target.value)} 
                            />
                            <Formfield 
                                namaLabel='Nomor WhatsApp' 
                                value={nomorWhatsapp} 
                                onChange={(e) => setNomorWhatsapp(e.target.value)} 
                            />
                            <Formfield 
                                namaLabel='Konfirmasi Password' 
                                type='password' 
                                value={konfirmasiPassword} 
                                onChange={(e) => setKonfirmasiPassword(e.target.value)} 
                            />
                        </div>
                        <div className='mt-4'>
                            <Formfield 
                                namaLabel='Password Lama' 
                                type='password' 
                                value={passwordLama} 
                                onChange={(e) => setPasswordLama(e.target.value)} 
                            />
                        </div>
                    </div>
                    <div className='flex justify-end gap-3 mt-8'>
                        <Button namaBtn='Batal' bg='bg-white' textColor='text-black' />
                        <Button namaBtn='Simpan' icon='boxicons:save' bg='bg-[#16B5A8]' textColor='text-black' />
                    </div>
                </div>

            </div>
        </div>
    </div>
  )
}

export default ContainerUbahProfile