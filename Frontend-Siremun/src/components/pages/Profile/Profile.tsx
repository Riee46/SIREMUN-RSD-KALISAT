import React, { useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { Icon } from '@iconify/react'
import ContainerProfile from '../../ui/organisms/Profile Container/ContainerProfile'
import CardOtp from '../../ui/organisms/cardResetPass/CardOtp'
import ContainerUbahProfile from '../../ui/organisms/Profile Container/ContainerUbahProfile'

const Profile = () => {
  const [step, setStep] = useState<'profil' | 'ubah-profil'>('profil');

  const handleProfile = () => {
    setStep('ubah-profil');
  };

  return (
    <div className='mx-7'>
        <Navbar/>
        <div>
          {
            step === 'profil' ? (
              <ContainerProfile ubahHalamanClick={handleProfile}/>
            ) : (
              <ContainerUbahProfile/>
            )
          }
        </div>
    </div>
  )
}

export default Profile