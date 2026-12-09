import React from 'react'
import { useNavigate } from 'react-router-dom'
import { Icon } from '@iconify/react'
import bgkalisat from '../../../assets/bgkalisat.png'
import CardLogin from '../../ui/organisms/cardLogin/CardLogin'

const HalFormLogin = () => {
  const navigate = useNavigate()

  return (
    <div
      className='min-h-dvh w-full bg-cover bg-center flex items-center justify-center px-3.5 sm:px-4 py-6 sm:py-8 font-inter relative overflow-y-auto'
      style={{ backgroundImage: `url(${bgkalisat})` }}
    >
      <div className='w-full max-w-[420px] flex flex-col items-center gap-3.5 sm:gap-4 my-auto'>
        <div className='bg-white w-full flex flex-col items-center justify-center p-4 sm:p-6 rounded-2xl shadow-lg border border-white/60'>
          <CardLogin />
        </div>

        <button
          type='button'
          onClick={() => navigate('/home')}
          className='w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-white/90 hover:bg-white text-[#0F172A] hover:text-[#007F75] text-[12px] sm:text-[13px] font-medium shadow-sm border border-[#E2E8F0] transition-colors cursor-pointer'
        >
          <Icon icon='akar-icons:arrow-left' className='w-4 h-4 shrink-0' />
          <span>Kembali ke Landing Page</span>
        </button>
      </div>
    </div>
  )
}

export default HalFormLogin