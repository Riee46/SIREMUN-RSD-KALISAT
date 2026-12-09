import React, { useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import { authService } from '../../../../services/AuthService'

interface CardNewPasswordProps {
  resetToken: string;
  onSuccess: () => void;
}

const CardNewPassword = ({ resetToken, onSuccess }: CardNewPasswordProps) => {
  const [password, setPassword] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [errorMessage, setErrorMessage] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!password.trim()) {
      setErrorMessage('Password baru wajib diisi!');
      return;
    }
    if (password !== konfirmasi) {
      setErrorMessage('Password dan konfirmasi tidak sama.');
      return;
    }

    setErrorMessage('');
    setIsSubmitting(true);

    try {
      await authService.resetPassword({
        reset_token: resetToken,
        password,
        password_confirmation: konfirmasi,
      });
      onSuccess();
    } catch (err: any) {
      setErrorMessage(
        err.response?.data?.message || 'Gagal memperbarui password.'
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className='bg-white w-full max-w-[400px] sm:max-w-none sm:w-auto p-5 sm:p-10 md:p-15 rounded-2xl font-inter'>
      <div className='text-center'>
        <h1 className='text-[22px] sm:text-[28px] font-semibold text-[#17633E]'>Password Baru</h1>
        <h4 className='font-light text-[10px] sm:text-[9px] text-[#5D6665] mt-1'>Buat password baru untuk akun Anda</h4>
      </div>
      <hr className='my-5 sm:mt-4 sm:mb-6' />

      {errorMessage && (
        <div className='bg-red-50 border border-red-200 text-red-600 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
          {errorMessage}
        </div>
      )}

      <div className='pt-2 sm:pt-6'>
        <Formfield
          namaLabel='Password Baru'
          type='password'
          placeholder='Masukkan password baru'
          value={password}
          onChange={(e: React.ChangeEvent<HTMLInputElement>) => setPassword(e.target.value)}
          classname='mb-3'
        />
        <Formfield
          namaLabel='Konfirmasi Password'
          type='password'
          placeholder='Ulangi password baru'
          value={konfirmasi}
          onChange={(e: React.ChangeEvent<HTMLInputElement>) => setKonfirmasi(e.target.value)}
          classname='mb-3'
        />

        <Button
          namaBtn='Simpan Password'
          type='submit'
          loading={isSubmitting}
          loadingText='Menyimpan...'
          classname='w-full'
        />
      </div>

      <hr className='mt-6 sm:mt-8' />
      <div className='text-center text-[11px] sm:text-[12px] mt-4 sm:mt-5'>
        <Tautan namaTautan='Butuh Bantuan? Hubungi Admin' />
      </div>
    </form>
  )
}

export default CardNewPassword