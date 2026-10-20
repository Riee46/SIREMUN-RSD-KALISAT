import React, { useEffect, useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import { authService } from '../../../../services/AuthService';

interface CardOtpProps {
  nomorWhatsapp: string;
  onVerified: (resetToken: string) => void;
  onBack?: () => void;
}

const CardOtp = ({nomorWhatsapp, onVerified, onBack}: CardOtpProps) => {
  const [otp, setOtp] = useState('');
  const [errorMessage, setErrorMessage] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!otp.trim()) {
      setErrorMessage('Kode OTP wajib diisi!');
      return;
    }

    setErrorMessage('');
    setIsSubmitting(true);

    try {
      const result = await authService.verifyOtp({
        nomor_whatsapp: nomorWhatsapp,
        otp_code: otp,
      });
      onVerified(result.reset_token);
    } catch (err: any) {
      setErrorMessage(
        err.response?.data?.message || 'Kode OTP salah atau kadaluarsa.'
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  useEffect(() => {
  if (errorMessage) {
    const timer = setTimeout(() => setErrorMessage(''), 3000);
    return () => clearTimeout(timer);
  }
}, [errorMessage]);

  return (
    <form onSubmit={handleSubmit} className='bg-white p-15 rounded-2xl font-inter'>
        <div className='text-center'>
            <h1 className='text-[28px] font-semibold text-[#17633E]'>Kode OTP</h1>
            <h4 className='font-light text-[9px]'>Masukkan Kode OTP Yang Telah Terkirim</h4>
        </div>
        <hr className='mb-6'/>
        {errorMessage && (
            <div className='bg-red-50 border border-red-200 text-red-600 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
            {errorMessage}
            </div>
        )}
        <div className='pt-6'>
            <Formfield classname='mb-5' placeholder='Masukkan Kode OTP' namaLabel='Kode OTP' value={otp} onChange={(e: React.ChangeEvent<HTMLInputElement>) => setOtp(e.target.value)} />
            <Button namaBtn='Verifikasi' loading={isSubmitting} loadingText='Verifikasi...' type='submit' classname='w-full'/>
            {onBack && (
                <button type='button' onClick={onBack} className='text-[11px] text-[#5D6665] underline mt-3 w-full'>Ganti nomor WhatsApp</button>
            )}
        </div>
        <hr className='mt-8'/>
        <div className='text-center text-[12px] mt-5'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi ADmin'/>
        </div>
    </form>
  )
}

export default CardOtp