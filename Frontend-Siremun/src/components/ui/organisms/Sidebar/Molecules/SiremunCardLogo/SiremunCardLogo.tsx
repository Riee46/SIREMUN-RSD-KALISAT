import React from 'react'
import logorsdkalisat from '../../../../../../assets/logorsdkalisat.png'
import teksrsdkalisat from '../../../../../../assets/teksRSDKalisat.png'

const SiremunCardLogo = () => {
  return (
    <div className='bg-[#89C5C0] flex flex-col justify-items-center items-center w-[300px] rounded-[30px] mt-[30px]'>
        <div className='flex justify-items-center items-center gap-5'>
            <img src={logorsdkalisat} alt="logo kalisat" className='w-[59px]'/>
            <div className='text-center'>
                <h1 className='font-bold text-[20px]'>SIREMUN</h1>
                <img src={teksrsdkalisat} alt="teks kalisat" className='w-[120px]'/>
            </div>
        </div>
    </div>
  )
}

export default SiremunCardLogo