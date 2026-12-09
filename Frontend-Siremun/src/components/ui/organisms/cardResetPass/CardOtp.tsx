import React, { useEffect, useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import { authService } from '../../../../services/AuthService';

interface CardOtpProps {
  nomorWhatsapp: string;
  otpTesting?: string;
  onVerified: (resetToken: string) => void;
  onBack?: () => void;
  expired_in?: string;
}

const CardOtp = ({ nomorWhatsapp, otpTesting, onVerified, onBack, expired_in }: CardOtpProps) => {
  const [otp, setOtp] = useState(otpTesting || '');
  const [timeLeft, setTimeLeft] = useState<number>(0);
  const [errorMessage, setErrorMessage] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const defaultMinutes = 5;
    const minutes = expired_in ? parseInt(expired_in) : defaultMinutes;
    
    if (!isNaN(minutes)) {
      setTimeLeft(minutes * 60);
    }
  }, [expired_in]);

  useEffect(() => {
    if (timeLeft <= 0) return;
    const timerId = setInterval(() => {
      setTimeLeft((prev) => prev - 1);
    }, 1000);
    return () => clearInterval(timerId);
  }, [timeLeft]);

  const formatTime = (seconds: number) => {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (timeLeft <= 0) {
      setErrorMessage('Waktu OTP sudah habis. Silakan minta kode baru.');
      return;
    }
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

  return (
    <form onSubmit={handleSubmit} className='bg-white w-full max-w-[400px] sm:max-w-none sm:w-auto p-5 sm:p-10 md:p-15 rounded-2xl font-inter'>
      <div className='text-center'>
        <h1 className='text-[22px] sm:text-[28px] font-semibold text-[#17633E]'>Kode OTP</h1>
        <h4 className='font-light text-[10px] sm:text-[9px] text-[#5D6665] mt-1'>Masukkan Kode OTP Yang Telah Terkirim</h4>
      </div>
      <hr className='my-5 sm:mt-4 sm:mb-6' />
      {otpTesting && (
        <div className='bg-yellow-50 border border-yellow-200 text-yellow-700 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
          Mode Development: Kode OTP kamu adalah <strong>{otpTesting}</strong>
        </div>
      )}
      <div className='flex justify-center mb-4'>
        {timeLeft > 0 ? (
          <p className='text-[12px] sm:text-[13px] text-gray-600 bg-gray-100 px-4 py-2 rounded-lg inline-block'>
            Sisa waktu: <span className='font-bold text-[#17633E]'>{formatTime(timeLeft)}</span>
          </p>
        ) : (
          <p className='text-[12px] sm:text-[13px] font-bold text-red-500 bg-red-50 px-4 py-2 rounded-lg inline-block'>
            Waktu habis
          </p>
        )}
      </div>
      {errorMessage && (
        <div className='bg-red-50 border border-red-200 text-red-600 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
          {errorMessage}
        </div>
      )}
      <div className='pt-2 sm:pt-6'>
        <Formfield
          classname='mb-5'
          placeholder='Masukkan Kode OTP'
          namaLabel='Kode OTP'
          value={otp}
          onChange={(e: React.ChangeEvent<HTMLInputElement>) => setOtp(e.target.value)}
        />
        <Button
          namaBtn='Verifikasi'
          loading={isSubmitting}
          loadingText='Verifikasi...'
          type='submit'
          classname='w-full'
          disabled={timeLeft <= 0}
        />
        {onBack && (
          <button type='button' onClick={onBack} className='text-[11px] text-[#5D6665] underline mt-3 w-full py-1'>
            Ganti nomor WhatsApp
          </button>
        )}
      </div>
      <hr className='mt-6 sm:mt-8' />
      <div className='text-center text-[11px] sm:text-[12px] mt-4 sm:mt-5'>
        <Tautan namaTautan='Butuh Bantuan? Hubungi Admin' />
      </div>
    </form>
  )
}

export default CardOtp