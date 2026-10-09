import React from 'react'
import { Icon } from '@iconify/react'
import ProfileBox from '../../molecules/ProfileBox/ProfileBox'
import { useAuth } from '../../../../contexts/AuthContext'
import Button from '../../atoms/Button'

interface ProfileProps {
        ubahHalamanClick?: () => void;
    }

const ContainerProfile = ({ubahHalamanClick}: ProfileProps) => {

    const { user } = useAuth();

  return (
    <form onSubmit={(e) => { e.preventDefault(); if(ubahHalamanClick) ubahHalamanClick(); }}>
        <div className='my-5'>
          <h1 className='font-bold text-[26px]'>Profil</h1>
          <h4 className='text-[11px] text-[#5D6665]'>Informasi akun Sistem Informasi Remunerasi RSD Kalisat.</h4>
        </div>
        <div className='bg-[#EE9BD9] w-min-screen rounded-xl pb-15 border'>
            <div className='flex items-center gap-3 pt-6 px-2 text-[18px] font-semibold justify-between mx-7'>
                <div className='flex gap-3'>
                    <Icon icon={"bi:person"} className='w-7 h-7'/>
                    <h1>Informasi Profil</h1>
                </div>
                <div>
                    <Button type='submit' namaBtn='Ubah Profile' bg='bg-[#16B5A8]' textColor='text-black' icon='boxicons:pencil' />
                </div>
            </div>
            <div className='grid grid-cols-2 grid-rows-3 gap-4 mx-10 mt-8'>
                <ProfileBox namaLabel='Nama' dataLabel={user?.nama}/>
                <ProfileBox namaLabel='NIP' dataLabel={user?.nip}/>
                <ProfileBox namaLabel='Jabatan / Profesi' dataLabel={user?.jabatan}/>
                <ProfileBox namaLabel='Role Akun' dataLabel={user?.role}/>
                <ProfileBox namaLabel='Email' dataLabel={user?.email}/>
                <ProfileBox namaLabel='Nomor WhatsApp' dataLabel={user?.nomor_whatsapp}/>
            </div>
        </div>
    </form>
  )
}

export default ContainerProfile