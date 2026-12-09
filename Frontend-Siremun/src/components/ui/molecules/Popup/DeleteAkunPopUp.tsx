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
      className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center p-4 overflow-y-auto'
      onClick={isLoading ? undefined : onClose} // Mencegah tutup saat loading
    >
      <div 
        className='bg-white rounded-2xl p-5 sm:p-8 shadow-2xl max-w-md w-full my-auto font-jakarta flex flex-col items-center text-center'
        onClick={(e) => e.stopPropagation()}
      >
        <div className='w-14 h-14 sm:w-16 sm:h-16 rounded-full border border-red-200 flex items-center justify-center mb-4 sm:mb-5'>
          <Icon icon={'akar-icons:trash-can'} className='w-7 h-7 sm:w-8 sm:h-8 text-[#DC2626]' />
        </div>

        <h2 className='text-[17px] sm:text-[20px] font-extrabold text-[#0F172A] mb-3 sm:mb-4 uppercase leading-tight'>
          Apakah Anda yakin ingin menghapus akun ini?
        </h2>

        <div className='bg-[#FEF2F2] border border-red-100 rounded-xl p-3.5 sm:p-4 mb-6 sm:mb-8 w-full'>
          <p className='text-[12px] sm:text-[13px] text-[#DC2626] leading-relaxed'>
            <span className='font-bold'>Tindakan ini permanen.</span> Akun yang dihapus tidak dapat dipulihkan dan akses login pegawai akan segera dinonaktifkan.
          </p>
        </div>

        <div className='flex gap-3 sm:gap-4 w-full'>
          <Button
            namaBtn={isLoading ? 'Menghapus...' : 'YA'}
            bg='bg-[#DC2626]'
            textColor='text-white'
            classname='flex-1 !py-3 rounded-xl font-bold text-[13px] sm:text-[14px]'
            onClick={onConfirm}
            disabled={isLoading}
          />
          <Button
            namaBtn='BATAL'
            bg='bg-[#14B8A6]'
            textColor='text-white'
            classname='flex-1 !py-3 rounded-xl font-bold text-[13px] sm:text-[14px]'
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