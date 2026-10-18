import React from 'react'
import logorsdkalisat from '../../../../../../assets/logorsdkalisat.png'
import teksrsdkalisat from '../../../../../../assets/teksRSDKalisat.png'

const SiremunCardLogo = () => {
  return (
    <div className=''>
        <div className='flex items-center justify-items-center mt-5 font-medium'>
            <img src={logorsdkalisat} alt="logo kalisat" className='w-[59px]'/>
            <div className=''>
                <h1 className='font-jakarta text-[16px] font-semibold'>SIREMUN</h1>
                <h1 className='font-inter text-[#3C4947]'>RSD Kalisat Jember</h1>
            </div>
        </div>
    </div>
  )
}

export default SiremunCardLogo