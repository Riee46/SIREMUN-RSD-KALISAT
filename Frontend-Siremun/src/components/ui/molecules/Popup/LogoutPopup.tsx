import React from 'react'
import Label from '../../atoms/Label';
import Button from '../../atoms/Button';
import { createPortal } from 'react-dom';
import { Icon } from '@iconify/react';

interface LogoutProps {
    isOpen: boolean;
    onClose: () => void;
    onConfirm: () => void;
}

const LogoutPopup = ({isOpen, onClose, onConfirm}: LogoutProps) => {
    if(!isOpen) return null;
  return createPortal(
    <div onClick={onClose} className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center text-center p-4 sm:p-0'>
        <div onClick={(e) => e.stopPropagation()} className='bg-white rounded-lg p-5 sm:p-8 shadow-xl justify-items-center w-full max-w-[340px] sm:max-w-none sm:w-auto min-w-0'>
            <div className='bg-[#E7EEFF] justify-items-center w-[48px] h-[48px] sm:w-[56px] sm:h-[56px] items-center flex justify-center rounded-xl shrink-0'>
                <Icon icon={'akar-icons:sign-out'} className='text-[#006A62] text-[20px] sm:text-[24px]'/>
            </div>
            <Label namaLabel="APAKAH ANDA YAKIN INGIN LOGOUT?" classname='font-jakarta font-bold text-[18px] sm:text-[24px] leading-snug mt-3 sm:mt-0 break-words'/>
            <p className='font-inter text-[11px] text-[#3C4947] text-center mt-1 sm:mt-0'>Sesi login SIREMUN akan diakhiri secara aman. Data kinerja tersimpan di server.</p>
            <div className='flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-5 pt-4 sm:pt-5 w-full sm:w-auto'>
                <Button namaBtn='IYA' bg='bg-[#16B5A8]' classname='w-full sm:w-auto' onClick={onConfirm}/>
                <Button namaBtn='TIDAK' bg='bg-[#C62828]' classname='w-full sm:w-auto' onClick={onClose}/>
            </div>
            <div className='font-inter text-[9px] sm:text-[8px] mt-3 text-[#3C4947CC]'>
                <p>Tekan tombol <span className='font-bold text-black'>Tidak</span> untuk kembali ke website</p>
            </div>
        </div>
    </div>,
    document.body
  )
}

export default LogoutPopup