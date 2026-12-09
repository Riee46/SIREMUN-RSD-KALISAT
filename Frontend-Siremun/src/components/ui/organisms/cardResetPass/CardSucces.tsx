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
    <div className='bg-white rounded-2xl shadow-lg w-[400px] overflow-hidden'>

      {/* Header */}
      <div className='text-center pt-8 pb-5 border-b border-gray-200'>
        <h1 className='text-[28px] font-bold text-[#17633E]'>
          Password Baru
        </h1>
        <p className='text-[11px] text-gray-500 mt-1'>
          Password Baru telah disimpan
        </p>
      </div>

      {/* Body: icon centang besar */}
      <div className='flex flex-col items-center justify-center py-14 px-8'>
        <div className='w-[130px] h-[130px] rounded-full bg-[#16B5A8]
                        flex items-center justify-center shadow-md'>
          <Icon
            icon='bi:check-lg'
            className='text-white text-[80px] font-bold'
          />
        </div>

        <p className='mt-7 text-[15px] font-semibold text-[#17633E]'>
          Reset Password Berhasil
        </p>
      </div>

      {/* Footer */}
      <div className='text-center pb-6 border-t border-gray-200 pt-4'>
        <Tautan
          namaTautan='Butuh bantuan? Hubungi Admin'
          textSize='text-[11px]'
        />
      </div>

    </div>
  )
}

export default CardSuccess