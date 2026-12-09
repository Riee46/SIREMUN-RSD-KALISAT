import React from 'react'
import logorsdkalisat from '../../../../../../assets/logorsdkalisat.png'

const SiremunCardLogo = () => {
  return (
    <div className=''>
        <div className='flex items-center gap-2.5 sm:gap-3 mt-3 sm:mt-5 font-medium'>
            <img src={logorsdkalisat} alt="logo kalisat" className='w-[48px] sm:w-[59px] shrink-0'/>
            <div className='min-w-0'>
                <h1 className='font-jakarta text-[15px] sm:text-[16px] font-semibold'>SIREMUN</h1>
                <h1 className='font-inter text-[13px] sm:text-[14px] text-[#3C4947] truncate'>RSD Kalisat Jember</h1>
            </div>
        </div>
    </div>
  )
}

export default SiremunCardLogo