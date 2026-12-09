import React, { useState, useEffect } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import ContainerProfile from '../../ui/organisms/Profile Container/ContainerProfile'
import ContainerUbahProfile from '../../ui/organisms/Profile Container/ContainerUbahProfile'
import { Icon } from '@iconify/react'

const Profile = () => {
  const [step, setStep] = useState<'profil' | 'ubah-profil'>('profil');
  const [notif, setNotif] = useState<string>('');

  const handleProfile = () => setStep('ubah-profil');
  const handleBack = () => setStep('profil');

  const handleSuccess = () => {
    setNotif('Profil Berhasil Diubah');
    setStep('profil');
  };

  useEffect(() => {
    if (notif) {
      const t = setTimeout(() => setNotif(''), 3000);
      return () => clearTimeout(t);
    }
  }, [notif]);

  return (
    <div className='mx-3 sm:mx-7 pb-8 sm:pb-0 min-w-0'>
      <Navbar />
      {notif && (
        <div className='mt-4 sm:mt-5 flex items-center gap-3 bg-[#E6F7EE] border border-[#8FD9B0]
                        text-[#0D5C4D] rounded-lg px-3.5 sm:px-4 py-2.5 sm:py-3'>
          <div className='w-6 h-6 rounded-full bg-[#16B5A8] flex items-center justify-center shrink-0'>
            <Icon icon='bi:check' className='text-white text-sm' />
          </div>
          <span className='text-[12px] sm:text-[13px] font-semibold min-w-0 break-words'>{notif}</span>
        </div>
      )}

      <div className='min-w-0'>
        {step === 'profil' ? (
          <ContainerProfile ubahHalamanClick={handleProfile} />
        ) : (
          <ContainerUbahProfile
            onSuccess={handleSuccess}
            onCancel={handleBack}
          />
        )}
      </div>
    </div>
  )
}

export default Profile