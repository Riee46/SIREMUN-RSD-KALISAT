import React from 'react'
import { Icon } from '@iconify/react'
import ProfileBox from '../../molecules/ProfileBox/ProfileBox'
import { useAuth } from '../../../../contexts/AuthContext'
import Button from '../../atoms/Button'

interface ProfileProps {
  ubahHalamanClick?: () => void;
}

const ContainerProfile = ({ ubahHalamanClick }: ProfileProps) => {
  const { user } = useAuth();

  return (
    <form onSubmit={(e) => { e.preventDefault(); if (ubahHalamanClick) ubahHalamanClick(); }}>
      <div className='my-4 md:my-5'>
        <h1 className='font-jakarta font-bold text-[20px] md:text-[24px]'>Profil</h1>
        <h4 className='text-[13px] md:text-[14px] text-[#64748B] font-inter'>Informasi akun Sistem Informasi Remunerasi RSD Kalisat.</h4>
      </div>
      <div className='bg-[#FFFFFF] w-full rounded-xl pb-8 md:pb-12 border border-[#F1F5F9]'>
        <div className='flex flex-col sm:flex-row items-start sm:items-center gap-3 pt-5 md:pt-6 justify-between mx-4 md:mx-7 border-b border-[#F1F5F9] pb-4'>
          <div className='flex gap-3 items-center'>
            <div className='bg-[#99F6E480] p-2 rounded-lg text-[#0F766E] shrink-0'>
              <Icon icon={'energy-icons:id-card-20'} className='w-5 h-5' />
            </div>
            <div>
              <h1 className='font-jakarta font-bold text-[15px] md:text-[16px]'>Informasi Profil</h1>
              <h4 className='font-inter text-[#64748B] text-[12px]'>Kredensial dan data kepegawaian resmi RSD Kalisat Jember</h4>
            </div>
          </div>
          <div className='w-full sm:w-auto'>
            <Button type='submit' namaBtn='Ubah Profile' bg='bg-[#14B8A6]' textColor='text-white' classname='rounded-xl w-full sm:w-auto justify-center' icon='boxicons:pencil' />
          </div>
        </div>
        <div className='grid grid-cols-1 sm:grid-cols-2 gap-4 mx-4 sm:mx-6 md:mx-10 mt-6 md:mt-8'>
          <ProfileBox namaLabel='Nama' dataLabel={user?.nama} icon='bx:id-card' />
          <ProfileBox namaLabel='Email' dataLabel={user?.email} icon='ant-design:mail-outlined' />
          <ProfileBox namaLabel='NIP' dataLabel={user?.nip} icon='basil:lock-outline' />
          <ProfileBox namaLabel='Nomor WhatsApp' dataLabel={user?.nomor_whatsapp} icon='bi:chat-left-dots' />
          <ProfileBox namaLabel='NIK' dataLabel={user?.nik} />
          <ProfileBox namaLabel='Profesi' dataLabel={user?.profesi} icon='map:doctor' />
          <ProfileBox namaLabel='Role Akun' dataLabel={user?.role} />
        </div>
      </div>
    </form>
  )
}

export default ContainerProfile