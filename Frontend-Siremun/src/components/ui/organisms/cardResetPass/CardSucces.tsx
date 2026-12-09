import React, { useEffect } from 'react'
import { Icon } from '@iconify/react'
import Tautan from '../../atoms/Tautan'
import { useNavigate } from 'react-router-dom';

const CardSuccess = () => {
    const navigate = useNavigate();

  useEffect(() => {
    const t = setTimeout(() => {
      navigate('/login', { replace: true });
    }, 3000);

    return () => clearTimeout(t); 
  }, [navigate]);

  return (
    <div className='bg-white rounded-2xl shadow-lg w-full max-w-[400px] overflow-hidden font-inter'>

      {/* Header */}
      <div className='text-center pt-6 sm:pt-8 pb-4 sm:pb-5 px-4 border-b border-gray-200'>
        <h1 className='text-[22px] sm:text-[28px] font-bold text-[#17633E]'>
          Password Baru
        </h1>
        <p className='text-[11px] text-gray-500 mt-1'>
          Password Baru telah disimpan
        </p>
      </div>

      {/* Body: icon centang besar */}
      <div className='flex flex-col items-center justify-center py-10 sm:py-14 px-6 sm:px-8'>
        <div className='w-[100px] h-[100px] sm:w-[130px] sm:h-[130px] rounded-full bg-[#16B5A8]
                        flex items-center justify-center shadow-md'>
          <Icon
            icon='bi:check-lg'
            className='text-white text-[56px] sm:text-[80px] font-bold'
          />
        </div>

        <p className='mt-6 sm:mt-7 text-[14px] sm:text-[15px] font-semibold text-[#17633E] text-center'>
          Reset Password Berhasil
        </p>
      </div>

      {/* Footer */}
      <div className='text-center pb-5 sm:pb-6 border-t border-gray-200 pt-4 px-4'>
        <Tautan
          namaTautan='Butuh bantuan? Hubungi Admin'
          textSize='text-[11px]'
        />
      </div>

    </div>
  )
}

export default CardSuccess