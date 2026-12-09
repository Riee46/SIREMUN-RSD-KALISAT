import React from 'react'
import { createPortal } from 'react-dom'
import { Icon } from '@iconify/react'
import Button from '../../atoms/Button'

interface KonfirmasiVerifikasiProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  role: string;
  isLoading?: boolean;
}

const KonfirmasiVerifikasiRemun = ({ isOpen, onClose, onConfirm, role, isLoading }: KonfirmasiVerifikasiProps) => {
  if (!isOpen) return null;

  const isKetua = role === 'ketua_remunerasi';

  return createPortal(
    <div onClick={isLoading ? undefined : onClose} className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center p-4 overflow-y-auto'>
      <div onClick={(e) => e.stopPropagation()} className='bg-white rounded-xl p-5 sm:p-6 shadow-2xl max-w-md w-full my-auto font-jakarta'>
        <div className='flex items-start sm:items-center gap-3 mb-4'>
          <div className={`w-10 h-10 rounded-xl flex items-center justify-center shrink-0 ${isKetua ? 'bg-teal-100 text-teal-600' : 'bg-blue-100 text-blue-600'}`}>
            <Icon icon={isKetua ? 'akar-icons:check' : 'akar-icons:send'} className='text-2xl'/>
          </div>
          <div>
            <h3 className='font-bold text-[16px] sm:text-[17px] text-gray-900'>
              {isKetua ? 'Verifikasi Remunerasi' : 'Ajukan Verifikasi'}
            </h3>
            <p className='text-[12px] text-gray-500 mt-0.5'>
              {isKetua 
                ? 'Apakah Anda yakin ingin menyetujui dan memverifikasi remunerasi tenaga medis ini?' 
                : 'Apakah Anda yakin ingin mengajukan remunerasi tenaga medis ini ke Ketua Remunerasi?'}
            </p>
          </div>
        </div>
        
        <div className='flex flex-col-reverse sm:flex-row justify-end gap-2.5 sm:gap-3 mt-6'>
          <Button 
            namaBtn='Batal' 
            bg='bg-white border border-gray-300' 
            textColor='text-gray-700' 
            classname='w-full sm:w-auto justify-center'
            onClick={onClose} 
            disabled={isLoading} 
          />
          <Button 
            namaBtn={isKetua ? 'Verifikasi' : 'Ajukan'} 
            bg={isKetua ? 'bg-[#16B5A8]' : 'bg-[#0F766E]'} 
            textColor='text-white' 
            classname='w-full sm:w-auto justify-center'
            onClick={onConfirm} 
            loading={isLoading}
            loadingText='Memproses...'
          />
        </div>
      </div>
    </div>,
    document.body
  )
}

export default KonfirmasiVerifikasiRemun