import React, { useState } from 'react'
import CardReset from '../../ui/organisms/cardResetPass/CardReset'
import bgkalisat from '../../../assets/bgkalisat.png'
import CardOtp from '../../ui/organisms/cardResetPass/CardOtp';
import CardSucces from '../../ui/organisms/cardResetPass/CardSucces';
import CardNewPassword from '../../ui/organisms/cardResetPass/CardNewPass';

type Step = 'input-wa' | 'input-otp' | 'input-password' | 'success';

const ResetPass = () => {
  const [step, setStep] = useState<Step>('input-wa');
  const [userPhone, setUserPhone] = useState('');
  const [resetToken, setResetToken] = useState('');
  const [otpTesting, setOtpTesting] = useState<string | undefined>('')

  const handlePhoneSubmit = (phone: string, otpTest?: string) => {
    setUserPhone(phone);
    setOtpTesting(otpTest);
    setStep('input-otp');
  };

  const handleOtpVerified = (token: string) => {
    setResetToken(token);
    setStep('input-password');
  };

  const handlePasswordReset = () => {
    setStep('success');
  };

  return (
    <div className='bg-cover bg-center w-full min-h-screen px-4 py-6 md:p-0 items-center flex justify-center overflow-y-auto' style={{backgroundImage: `url(${bgkalisat})`}}>
        <div className='w-full max-w-md md:max-w-none md:w-auto flex flex-col items-center justify-center rounded-2xl'>
          {
            step === 'input-wa' && (
              <CardReset onSubmitPhone={handlePhoneSubmit}/>
            )
          }

          {
          step === 'input-otp' && (
            <CardOtp nomorWhatsapp={userPhone} onVerified={handleOtpVerified} onBack={() => setStep('input-wa')} otpTesting={otpTesting}/>
          )
          }

          {
            step === 'input-password' && (
              <CardNewPassword resetToken={resetToken} onSuccess={handlePasswordReset} />
            )
          }

          {
            step === 'success' && (
              <CardSucces/>
            )
          }
        </div>
    </div>
  )
}

export default ResetPass