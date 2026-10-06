import React, { useState } from 'react'
import CardReset from '../../ui/organisms/cardResetPass/CardReset'
import bgkalisat from '../../../assets/bgkalisat.png'
import CardOtp from '../../ui/organisms/cardResetPass/CardOtp';

const ResetPass = () => {
  const [step, setStep] = useState<'input-wa' | 'input-otp'>('input-wa');
  const [userPhone, setUserPhone] = useState('');

  const handlePhoneSubmit = (phone: string) => {
    setUserPhone(phone);
    
    setStep('input-otp');
  };

  return (
    <div className='bg-cover bg-center w-screen h-screen items-center flex justify-center' style={{backgroundImage: `url(${bgkalisat})`}}>
        <div className='bg-white w-[400px] flex flex-col items-center justify-center p-4 rounded-2xl'>
            {
              step == 'input-wa' ? (
                <CardReset onSubmitPhone={handlePhoneSubmit}/>
              ) : (
                <CardOtp/>
              )
            }
        </div>
    </div>
  )
}

export default ResetPass