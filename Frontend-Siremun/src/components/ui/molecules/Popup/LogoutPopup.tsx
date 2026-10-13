import React from 'react'
import Label from '../../atoms/Label';
import Button from '../../atoms/Button';
import { createPortal } from 'react-dom';

interface LogoutProps {
    isOpen: boolean;
    onClose: () => void;
    onConfirm: () => void;
}

const LogoutPopup = ({isOpen, onClose, onConfirm}: LogoutProps) => {
    if(!isOpen) return null;
  return createPortal(
    <div onClick={onClose} className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center text-center'>
        <div onClick={(e) => e.stopPropagation()} className='bg-white rounded-lg p-5 w-[300px] shadow-xl border'>
            <Label namaLabel="APAKAH ANDA YAKIN INGIN LOGOUT?"/>
            <div className='flex gap-5 pt-5'>
                <Button namaBtn='IYA' bg='bg-[#16B5A8]' onClick={onConfirm}/>
                <Button namaBtn='TIDAK' bg='bg-[#C62828]' onClick={onClose}/>
            </div>
        </div>
    </div>,
    document.body
  )
}

export default LogoutPopup