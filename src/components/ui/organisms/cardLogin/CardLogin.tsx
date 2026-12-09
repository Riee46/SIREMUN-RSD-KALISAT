import React, { useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import logoKalisat from '../../../../assets/logorsdkalisat.png'
import ResetPass from '../../../pages/Reset Password/FormResetPassword'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../../../contexts/AuthContext'

const CardLogin = () => {
    const navigate = useNavigate()
    const [rememberMe, setRememberMe] = useState(false)
    const [tampilanReset, setTampilanReset] = useState(false)

    const [nik, setNik] = useState('')
    const [password, setPassword] = useState('')

    const [loading, setLoading] = useState(false)
    const [errorMessage, setErrorMessage] = useState('')

    const { login } = useAuth()

    const handleLogin = async (e: React.FormEvent) => {
        e.preventDefault()
        setLoading(true)
        setErrorMessage('')

        try {
            await login({ nik, password })
            navigate('/')
        } catch (err: any) {
            const message = err.response?.data?.message || err.message || 'Terjadi kesalahan saat login'
            setErrorMessage(message)
        } finally {
            setLoading(false)
        }
    }

    if (tampilanReset) {
        return <ResetPass />
    }

    return (
        <form onSubmit={handleLogin} className='w-full max-w-[340px] flex flex-col font-inter'>
            <div className='justify-center items-center flex flex-col w-full mx-auto px-2 sm:px-4 pt-2 pb-4 sm:py-6'>
                <img src={logoKalisat} alt="logo kalisat" className='w-[84px] sm:w-[116px] h-auto object-contain' />
                <h2 className='text-[#17633E] font-bold text-[22px] sm:text-[25px] mt-1.5'>SIREMUN</h2>
                <h4 className='font-light text-[#4E7F6A] text-[12px] sm:text-[13px] text-center'>
                    Sistem Informasi Remunerasi RSD Kalisat
                </h4>
            </div>
            {errorMessage && (
                <div className='bg-red-100 border border-red-400 text-red-700 px-3 py-2 rounded-lg text-[11px] sm:text-[12px] mb-2 text-center w-full leading-snug'>
                    {errorMessage}
                </div>
            )}
            <Formfield
                namaLabel='NIK (Nomor Induk Keluarga)'
                placeholder='Masukkan NIK'
                value={nik}
                onChange={(e: React.ChangeEvent<HTMLInputElement>) => setNik(e.target.value)}
            />
            <Formfield
                namaLabel='Password'
                placeholder='Masukkan Password'
                type='password'
                value={password}
                onChange={(e: React.ChangeEvent<HTMLInputElement>) => setPassword(e.target.value)}
            />
            <div className='flex items-center gap-2 py-2.5'>
                <input
                    type="checkbox"
                    id='remember'
                    checked={rememberMe}
                    onChange={(e) => setRememberMe(e.target.checked)}
                    className='w-4 h-4 accent-[#17633E] cursor-pointer'
                />
                <label htmlFor='remember' className='text-[#17633E] font-medium text-[12px] cursor-pointer'>
                    Ingat saya
                </label>
            </div>
            <div className='flex flex-col items-end gap-3 mt-1'>
                <Button
                    namaBtn='Login'
                    loadingText='Proses...'
                    type='submit'
                    loading={loading}
                    classname='w-full !h-[42px] sm:!h-[44px]'
                />
                <Tautan namaTautan='Reset Password?' weightFont='semibold' textSize='text-[12px]' linkTautan='/reset-pass' />
            </div>
            <hr className='w-full border-t my-3.5 sm:my-4' />
            <div className='flex justify-center'>
                <Tautan namaTautan='Butuh Bantuan? Hubungi Admin' textSize='text-[12px]' />
            </div>
        </form>
    )
}

export default CardLogin