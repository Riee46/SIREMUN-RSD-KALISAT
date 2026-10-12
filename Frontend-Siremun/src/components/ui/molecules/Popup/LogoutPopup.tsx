import React from 'react'
import Label from '../../atoms/Label';
import Button from '../../atoms/Button';

interface LogoutProps {
    isOpen: boolean;
    onClose: () => void;
    onConfirm: () => void;
}

const LogoutPopup = ({isOpen, onClose, onConfirm}: LogoutProps) => {
    if(!isOpen) return null;
  return (
    <div onClick={onClose} className='items-center p-10 fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 bg-white rounded-lg p-5 w-[300px] shadow-xl border'>
        <div onClick={(e) => e.stopPropagation()}>
            <Label namaLabel="APAKAH ANDA YAKIN INGIN LOGOUT?"/>
            <div className='flex gap-5 pt-5'>
                <Button namaBtn='IYA' bg='bg-[#16B5A8]' onClick={onConfirm}/>
                <Button namaBtn='TIDAK' bg='bg-[#C62828]' onClick={onClose}/>
            </div>
        </div>
    </div>
  )
}

export default LogoutPopup