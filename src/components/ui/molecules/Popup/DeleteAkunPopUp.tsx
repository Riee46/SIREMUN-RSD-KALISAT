import React from 'react'
import { createPortal } from 'react-dom'
import { Icon } from '@iconify/react'
import Button from '../../atoms/Button'

interface DeleteAkunPopUpProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  isLoading?: boolean;
}

const DeleteAkunPopUp = ({ isOpen, onClose, onConfirm, isLoading }: DeleteAkunPopUpProps) => {
  if (!isOpen) return null;

  return createPortal(
    <div 
      className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center p-3 sm:p-4'
      onClick={isLoading ? undefined : onClose}
    >
      <div 
        className='bg-white rounded-2xl p-5 sm:p-8 shadow-2xl max-w-[340px] sm:max-w-md w-full font-jakarta flex flex-col items-center text-center min-w-0'
        onClick={(e) => e.stopPropagation()}
      >
        <div className='w-12 h-12 sm:w-16 sm:h-16 rounded-full border border-red-200 flex items-center justify-center mb-3.5 sm:mb-5 shrink-0'>
          <Icon icon={'akar-icons:trash-can'} className='w-6 h-6 sm:w-8 sm:h-8 text-[#DC2626]' />
        </div>

        <h2 className='text-[16px] sm:text-[20px] font-extrabold text-[#0F172A] mb-3 sm:mb-4 uppercase leading-tight break-words'>
          Apakah Anda yakin ingin menghapus akun ini?
        </h2>

        <div className='bg-[#FEF2F2] border border-red-100 rounded-xl p-3 sm:p-4 mb-5 sm:mb-8 w-full'>
          <p className='text-[11px] sm:text-[13px] text-[#DC2626] leading-relaxed break-words'>
            <span className='font-bold'>Tindakan ini permanen.</span> Akun yang dihapus tidak dapat dipulihkan dan akses login pegawai akan segera dinonaktifkan.
          </p>
        </div>

        <div className='flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-4 w-full'>
          <Button
            namaBtn={isLoading ? 'Menghapus...' : 'YA'}
            bg='bg-[#DC2626]'
            textColor='text-white'
            classname='w-full sm:flex-1 !py-2.5 sm:!py-3 rounded-xl font-bold text-[13px] sm:text-[14px]'
            onClick={onConfirm}
            disabled={isLoading}
          />
          <Button
            namaBtn='BATAL'
            bg='bg-[#14B8A6]'
            textColor='text-white'
            classname='w-full sm:flex-1 !py-2.5 sm:!py-3 rounded-xl font-bold text-[13px] sm:text-[14px]'
            onClick={onClose}
            disabled={isLoading}
          />
        </div>
      </div>
    </div>,
    document.body
  )
}

export default DeleteAkunPopUp