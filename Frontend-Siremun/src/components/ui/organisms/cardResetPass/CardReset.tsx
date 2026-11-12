import React, { useEffect, useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import { authService } from '../../../../services/AuthService';

// Tambahkan otpTesting ke parameter onSubmitPhone
interface CardResetProps {
    onSubmitPhone: (phone: string, otpTesting?: string) => void; 
}

const CardReset = ({ onSubmitPhone }: CardResetProps) => {
  const [phone, setPhone] = useState('');
  const [errorMessage, setErrorMessage] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!phone.trim()) {
      setErrorMessage('Nomor WA wajib diisi!');
      return;
    }

    setErrorMessage('');
    setIsSubmitting(true);

    try {
      const result = await authService.forgotPassword({ nomor_whatsapp: phone });
      
      // Kirim nomor WA dan OTP testing (jika ada)
      onSubmitPhone(phone, result.otp_testing);
    } catch (err: any) {
      setErrorMessage(
        err.response?.data?.message || 'Gagal mengirim OTP. Coba lagi.'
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
        {/* ... (bagian UI form lainnya tetap sama) ... */}
        <div className='text-center'>
            <h1 className='text-[28px] font-semibold text-[#17633E]'>Lupa Password?</h1>
            <h4 className='font-light text-[9px]'>Masukkan No. WhatsApp yang telah terdaftar</h4>
        </div>
        <hr className='mb-20'/>
        
        {errorMessage && (
            <div className='bg-red-50 border border-red-200 text-red-600 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
                {errorMessage}
            </div>
        )}
        
        <div>
            <Formfield 
              placeholder='Masukkan No. WhatsApp (Ex: 08xxxxxxxx)' 
              namaLabel='No. WhatsApp' 
              value={phone} 
              onChange={(e: React.ChangeEvent<HTMLInputElement>) => setPhone(e.target.value)} 
              classname='mb-3'
            />
            <Button 
              namaBtn='Kirim Kode OTP' 
              type='submit' 
              loading={isSubmitting} 
              loadingText='Mengirim OTP...' 
              classname='w-full'
            />
        </div>
        
        <hr className='mt-20'/>
        <div className='text-center text-[12px] mt-5'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi Admin'/>
        </div>
    </form>
  )
}

export default CardReset