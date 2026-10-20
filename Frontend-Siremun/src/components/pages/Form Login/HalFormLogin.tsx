import React from 'react'
import bgkalisat from '../../../assets/bgkalisat.png'
import CardLogin from '../../ui/organisms/cardLogin/CardLogin'

const HalFormLogin = () => {
  return (
    <div className='font-inter bg-cover bg-center w-screen h-screen items-center flex justify-center' style={{backgroundImage: `url(${bgkalisat})`}}>
      <div className='bg-white w-[400px] flex flex-col items-center justify-center p-4 rounded-2xl'>
        <CardLogin/>
      </div>
    </div>
  )
}

export default HalFormLogin