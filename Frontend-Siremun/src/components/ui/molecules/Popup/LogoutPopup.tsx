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
    <div onClick={onClose} className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center text-center p-4 overflow-y-auto'>
        <div onClick={(e) => e.stopPropagation()} className='bg-white rounded-xl sm:rounded-lg p-6 sm:p-8 shadow-xl max-w-md w-full my-auto flex flex-col items-center'>
            <div className='bg-[#E7EEFF] w-[52px] h-[52px] sm:w-[56px] sm:h-[56px] items-center flex justify-center rounded-xl mb-3'>
                <Icon icon={'akar-icons:sign-out'} className='text-[#006A62] text-[22px] sm:text-[24px]'/>
            </div>
            <Label namaLabel="APAKAH ANDA YAKIN INGIN LOGOUT?" classname='font-jakarta font-bold text-[18px] sm:text-[24px] leading-snug'/>
            <p className='font-inter text-[11px] sm:text-[12px] text-[#3C4947] text-center mt-1.5'>Sesi login SIREMUN akan diakhiri secara aman. Data kinerja tersimpan di server.</p>
            <div className='flex gap-3 sm:gap-5 pt-5 w-full justify-center'>
                <Button namaBtn='IYA' bg='bg-[#16B5A8]' classname='flex-1 sm:flex-initial' onClick={onConfirm}/>
                <Button namaBtn='TIDAK' bg='bg-[#C62828]' classname='flex-1 sm:flex-initial' onClick={onClose}/>
            </div>
            <div className='font-inter text-[9px] sm:text-[8px] mt-4 text-[#3C4947CC]'>
                <p>Tekan tombol <span className='font-bold text-black'>Tidak</span> untuk kembali ke website</p>
            </div>
        </div>
    </div>,
    document.body
  )
}

export default LogoutPopup